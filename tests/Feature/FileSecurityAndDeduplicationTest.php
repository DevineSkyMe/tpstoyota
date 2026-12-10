<?php

namespace Tests\Feature;

use App\Models\ActivityPlan;
use App\Models\ActivityProgress;
use App\Models\Employee;
use App\Models\KaizenSaving;
use App\Models\Plant;
use App\Models\UserAccount;
use App\Support\SecureFileUpload;
use App\Support\XlsxReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

/**
 * Verifies security hardening and duplicate prevention across all incoming file flows:
 * - Excel (.xlsx) import: XXE/DOCTYPE rejection, macro/non-xlsx rejection, unsafe photo URLs,
 *   intra-file & cross-sheet duplicate NIKs, leading-zero NIK matching, case-insensitive reference dedup.
 * - Image & Document uploads: polyglot PHP/script rejection, double-extension rejection,
 *   magic-byte verification, SHA-256 deduplication, old-file cleanup, duplicate progress prevention.
 */
class FileSecurityAndDeduplicationTest extends TestCase
{
    /** @var array<int, string> */
    private array $createdRelativeFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        foreach ($this->createdRelativeFiles as $relative) {
            $full = public_path(ltrim($relative, '/'));
            if (is_file($full)) {
                @unlink($full);
            }
        }
        $this->createdRelativeFiles = [];

        DB::rollBack();
        parent::tearDown();
    }

    public function test_xlsx_reader_rejects_xxe_doctype_payload(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'xxe');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><workbook><sheets><sheet name="S1" sheetId="1" r:id="rId1" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->close();

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('DOCTYPE/ENTITY');
            (new XlsxReader)->sheets($path);
        } finally {
            @unlink($path);
        }
    }

    public function test_import_rejects_macro_enabled_xlsx_and_disguised_files(): void
    {
        $this->actingAs(UserAccount::where('role', UserAccount::ROLE_ADMIN)->orderBy('id')->firstOrFail());

        // 1. Disguised PHP script renamed as .xlsx
        $fakePath = tempnam(sys_get_temp_dir(), 'fake');
        file_put_contents($fakePath, '<?php echo "pwn"; ?>');
        $fakeUpload = new UploadedFile($fakePath, 'employees.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->post(route('employees.import.store'), [
            'file' => $fakeUpload,
            'default_password' => 'Imp0rt!Tps-2026',
        ])->assertSessionHasErrors('file');
        @unlink($fakePath);

        // 2. Real ZIP with vbaProject.bin macro payload
        $macroPath = tempnam(sys_get_temp_dir(), 'macro');
        $zip = new ZipArchive;
        $zip->open($macroPath, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<Types/>');
        $zip->addFromString('xl/workbook.xml', '<workbook/>');
        $zip->addFromString('xl/vbaProject.bin', 'BINARY_MACRO_DATA');
        $zip->close();

        $macroUpload = new UploadedFile($macroPath, 'macro.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
        $this->post(route('employees.import.store'), [
            'file' => $macroUpload,
            'default_password' => 'Imp0rt!Tps-2026',
        ])->assertSessionHasErrors('file');
        @unlink($macroPath);
    }

    public function test_import_deduplicates_intra_file_cross_sheet_leading_zeros_and_references_and_sanitizes_urls(): void
    {
        $this->actingAs(UserAccount::where('role', UserAccount::ROLE_ADMIN)->orderBy('id')->firstOrFail());

        // Existing employee without leading zero + existing plant with mixed case
        $existing = Employee::create([
            'name' => 'Existing Person',
            'username' => '8800123',
            'current_tps_level' => 'KP3',
            'status' => 'active',
        ]);
        $existingPlant = Plant::firstOrCreate(['name' => 'Karawang 1']);
        $plantsCountBefore = Plant::count();

        $file = $this->buildWorkbook([
            'TPS KP' => [
                ['NOREG', 'NAMA', 'FOTO', 'JABATAN', 'PLANT_ID', 'KP_ID'],
                // Leading-zero variant of existing employee 8800123 -> must update, NOT create duplicate
                ['08800123', '=Existing Person Updated', 'javascript:alert(1)', 'SH', 'KARAWANG   1', 'TPS KP 4'],
                // Brand new employee
                ['8800999', 'Unique New User', 'https://example.test/ok.jpg', 'GL', 'karawang 1', 'TPS KP 3'],
                // Exact duplicate inside same sheet
                ['8800999', 'Duplicate Same Sheet', '', 'GL', 'KARAWANG 1', 'TPS KP 3'],
            ],
            'TPS ADVANCE' => [
                ['NOREG', 'NAMA', 'PLANT_ID'],
                // Cross-sheet duplicate with leading zero
                ['08800999', 'Duplicate Cross Sheet', 'KARAWANG 1'],
            ],
        ]);

        $response = $this->post(route('employees.import.store'), [
            'file' => $file,
            'default_password' => 'Imp0rt!Tps-2026',
            'fallback_level' => 'KP1',
            'update_existing' => '1',
        ]);

        $response->assertRedirect(route('employees.import'));
        $response->assertSessionHasNoErrors();

        $summary = session('import_result');
        $this->assertSame(1, $summary['created']);
        $this->assertSame(1, $summary['updated']);
        $this->assertSame(2, $summary['duplicates']);

        // Existing employee updated in place; formula '=' stripped; javascript: photo rejected
        $existing->refresh();
        $this->assertSame('Existing Person Updated', $existing->name);
        $this->assertNull($existing->photo);
        $this->assertSame($existingPlant->id, $existing->plant_id);
        $this->assertSame('KP4', $existing->current_tps_level);

        // No duplicate employee row for 08800123 or 08800999
        $this->assertDatabaseMissing('employees', ['username' => '08800123']);
        $this->assertDatabaseMissing('employees', ['username' => '08800999']);
        $this->assertSame(1, Employee::where('username', '8800999')->count());

        // No duplicate Plant created for "KARAWANG   1" / "karawang 1"
        $this->assertSame($plantsCountBefore, Plant::count());
    }

    public function test_secure_file_upload_rejects_php_polyglot_double_extension_and_deduplicates_identical_uploads(): void
    {
        // 1. Double-extension filename must be rejected
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $doublePath = tempnam(sys_get_temp_dir(), 'dbl');
        file_put_contents($doublePath, $pngBytes);
        $doubleFile = new UploadedFile($doublePath, 'shell.php.png', 'image/png', null, true);

        try {
            SecureFileUpload::storeImage($doubleFile, 'test-sec', 't', 'image');
            $this->fail('Expected double-extension upload to fail validation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('image', $e->errors());
        } finally {
            @unlink($doublePath);
        }

        // 2. Polyglot PNG containing embedded PHP code must be rejected
        $polyPath = tempnam(sys_get_temp_dir(), 'poly');
        file_put_contents($polyPath, $pngBytes.'<?php system($_GET["c"]); ?>');
        $polyFile = new UploadedFile($polyPath, 'photo.png', 'image/png', null, true);

        try {
            SecureFileUpload::storeImage($polyFile, 'test-sec', 't', 'image');
            $this->fail('Expected PHP polyglot image upload to fail validation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('image', $e->errors());
        } finally {
            @unlink($polyPath);
        }

        // 3. Valid PNG uploads cleanly and identical re-upload reuses existing file (no duplicate on disk)
        $ok1Path = tempnam(sys_get_temp_dir(), 'ok1');
        file_put_contents($ok1Path, $pngBytes);
        $ok1 = new UploadedFile($ok1Path, 'clean.png', 'image/png', null, true);
        $first = SecureFileUpload::storeImage($ok1, 'activity-progress', 'test', 'image');
        $this->createdRelativeFiles[] = $first['path'];
        $this->assertFalse($first['reused']);
        $this->assertTrue(is_file(public_path($first['path'])));

        $ok2Path = tempnam(sys_get_temp_dir(), 'ok2');
        file_put_contents($ok2Path, $pngBytes);
        $ok2 = new UploadedFile($ok2Path, 'clean-copy.png', 'image/png', null, true);
        $second = SecureFileUpload::storeImage($ok2, 'activity-progress', 'test', 'image', $first['path']);
        $this->assertTrue($second['reused']);
        $this->assertSame($first['path'], $second['path']);
        @unlink($ok2Path);
    }

    public function test_activity_progress_prevents_duplicate_pending_submission(): void
    {
        $admin = UserAccount::where('role', UserAccount::ROLE_ADMIN)->orderBy('id')->firstOrFail();
        $this->actingAs($admin);

        $activity = ActivityPlan::firstOrFail();

        $payload = [
            'status_update' => 'Update Uji Duplikat Unik',
            'description' => 'Deskripsi uji pencegahan duplikat',
            'progress_pct' => 45,
        ];

        $beforeCount = ActivityProgress::where('activity_plan_id', $activity->id)
            ->where('status_update', $payload['status_update'])
            ->count();

        $this->post(route('activity.progress.store', $activity->id), $payload)
            ->assertSessionHas('success');

        $this->post(route('activity.progress.store', $activity->id), $payload)
            ->assertSessionHas('warning');

        $afterCount = ActivityProgress::where('activity_plan_id', $activity->id)
            ->where('status_update', $payload['status_update'])
            ->count();

        $this->assertSame($beforeCount + 1, $afterCount);
    }

    /**
     * @param  array<string, array<int, array<int, string>>>  $sheets
     */
    private function buildWorkbook(array $sheets): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        $contentTypes = [
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">',
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>',
            '<Default Extension="xml" ContentType="application/xml"/>',
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
        ];
        $workbookSheets = [];
        $workbookRels = [
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">',
        ];

        $n = 1;
        foreach ($sheets as $name => $rows) {
            $contentTypes[] = '<Override PartName="/xl/worksheets/sheet'.$n.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheets[] = '<sheet name="'.htmlspecialchars($name, ENT_XML1).'" sheetId="'.$n.'" r:id="rId'.$n.'"/>';
            $workbookRels[] = '<Relationship Id="rId'.$n.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$n.'.xml"/>';

            $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
            foreach ($rows as $rIdx => $row) {
                $xml .= '<row r="'.($rIdx + 1).'">';
                foreach ($row as $cIdx => $val) {
                    $col = chr(65 + $cIdx);
                    $xml .= '<c r="'.$col.($rIdx + 1).'" t="inlineStr"><is><t>'.htmlspecialchars($val, ENT_XML1).'</t></is></c>';
                }
                $xml .= '</row>';
            }
            $xml .= '</sheetData></worksheet>';
            $zip->addFromString('xl/worksheets/sheet'.$n.'.xml', $xml);
            $n++;
        }

        $contentTypes[] = '</Types>';
        $workbookRels[] = '</Relationships>';

        $zip->addFromString('[Content_Types].xml', implode('', $contentTypes));
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.implode('', $workbookSheets).'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', implode('', $workbookRels));
        $zip->close();

        return new UploadedFile($path, 'import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
