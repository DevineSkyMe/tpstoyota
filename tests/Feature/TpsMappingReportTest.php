<?php

namespace Tests\Feature;

use App\Models\ActivityPlan;
use App\Models\Department;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Plant;
use App\Models\UserAccount;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use ZipArchive;

class TpsMappingReportTest extends TestCase
{
    use DatabaseTransactions;

    private function actingAsRole(string $role): UserAccount
    {
        $user = UserAccount::where('role', $role)->orderBy('id')->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    public function test_role_access_boundaries_for_tps_mapping_routes(): void
    {
        $this->get(route('tps-mapping.index'))->assertRedirect(route('login'));

        $this->actingAsRole(UserAccount::ROLE_KARYAWAN);
        $this->get(route('tps-mapping.index'))->assertForbidden();
        $this->get(route('tps-mapping.pptx'))->assertForbidden();
        $this->get(route('tps-mapping.pdf'))->assertForbidden();
        $this->getJson(route('tps-mapping.utilization.members', ['level' => 'KP3', 'bucket' => 'total']))->assertForbidden();

        $this->actingAsRole(UserAccount::ROLE_OMDD);
        $this->get(route('tps-mapping.index'))
            ->assertOk()
            ->assertSee('MAPPING OF TPS KEY PERSON')
            ->assertSee('Inhouse Jishuken Manufacturing')
            ->assertSee('LEVEL 3 UTILIZATION')
            ->assertSee('LEVEL 4 UTILIZATION');

        $this->actingAsRole(UserAccount::ROLE_ADMIN);
        $this->get(route('tps-mapping.index'))
            ->assertOk()
            ->assertSee('Export PowerPoint (.pptx)')
            ->assertSee('Inhouse Jishuken Manufacturing');
    }

    public function test_utilization_funnel_endpoints_work_under_tps_mapping(): void
    {
        $plant = Plant::orderBy('id')->firstOrFail();
        $division = Division::orderBy('id')->firstOrFail();
        $dept = Department::create(['name' => 'Mapping Funnel QA Dept']);

        $emp = Employee::create([
            'name' => 'Andi Funnel QA',
            'username' => '09988775',
            'birth_date' => '1988-05-12',
            'retirement_year' => 2042,
            'position' => 'GL',
            'current_tps_level' => 'KP3',
            'status' => 'active',
            'utilization_role' => Employee::UTILIZATION_ROLE_ACTIVE,
            'plant_id' => $plant->id,
            'division_id' => $division->id,
            'department_id' => $dept->id,
        ]);

        // OMDD can inspect utilization members, but cannot edit utilization role.
        $this->actingAsRole(UserAccount::ROLE_OMDD);
        $this->getJson(route('tps-mapping.utilization.members', [
            'level' => 'KP3',
            'bucket' => 'genba_active',
            'department_id' => $dept->id,
        ]))
            ->assertOk()
            ->assertJsonPath('level', 'KP3')
            ->assertJsonPath('bucket', 'genba_active')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('members.0.id', $emp->id);

        $this->patchJson(route('tps-mapping.utilization.role', $emp), [
            'utilization_role' => Employee::UTILIZATION_ROLE_SUPERVISI,
        ])->assertForbidden();

        // Admin can update utilization role.
        $this->actingAsRole(UserAccount::ROLE_ADMIN);
        $this->patchJson(route('tps-mapping.utilization.role', $emp), [
            'utilization_role' => Employee::UTILIZATION_ROLE_SUPERVISI,
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('utilization_role', Employee::UTILIZATION_ROLE_SUPERVISI);

        $this->assertSame(Employee::UTILIZATION_ROLE_SUPERVISI, $emp->fresh()->utilization_role);
    }

    public function test_live_mapping_and_native_pptx_export_reflect_dual_pillar_activities(): void
    {
        $this->actingAsRole(UserAccount::ROLE_ADMIN);

        $plant = Plant::orderBy('id')->firstOrFail();
        $division = Division::orderBy('id')->firstOrFail();
        $dept = Department::create(['name' => 'Press Mapping QA Dept']);

        $emp = Employee::create([
            'name' => 'Budi Santoso Mapping QA',
            'username' => '09988776',
            'birth_date' => '1985-04-10',
            'retirement_year' => 2040,
            'position' => 'SH',
            'current_tps_level' => 'KP4',
            'status' => 'active',
            'plant_id' => $plant->id,
            'division_id' => $division->id,
            'department_id' => $dept->id,
        ]);

        ActivityPlan::create([
            'employee_id' => $emp->id,
            'title' => 'Level Up GL Press / Zero Base Die Change',
            'category' => 'Saving MP / Shift',
            'pillar' => 'HITOZUKURI,MONOZUKURI',
            'pillar_details' => [
                'HITOZUKURI' => [
                    'category' => 'Saving MP / Shift',
                    'title' => 'Level Up GL Capability Press',
                    'description' => 'Coaching GL',
                    'planned_start' => now()->toDateString(),
                    'planned_end' => now()->addMonth()->toDateString(),
                    'status' => 'in_progress',
                    'progress_pct' => 60,
                ],
                'MONOZUKURI' => [
                    'category' => 'Reduce L.T (Hour)',
                    'title' => 'Zero Base Die Change Line 1',
                    'description' => 'SMED kaizen',
                    'planned_start' => now()->toDateString(),
                    'planned_end' => now()->addMonth()->toDateString(),
                    'status' => 'in_progress',
                    'progress_pct' => 50,
                ],
            ],
            'planned_start' => now()->toDateString(),
            'planned_end' => now()->addMonth()->toDateString(),
            'status' => 'in_progress',
            'progress_pct' => 55,
            'pic' => $emp->name,
        ]);

        // 1. Live Web Page shows employee, OK badges, and HITO / MONO detail explanation.
        $this->get(route('tps-mapping.index', ['department_id' => $dept->id]))
            ->assertOk()
            ->assertSee('BUDI SANTOSO MAPPING QA')
            ->assertSee('09988776')
            ->assertSee('TPS KP 4')
            ->assertSee('LEVEL UP GL CAPABILITY PRESS')
            ->assertSee('ZERO BASE DIE CHANGE LINE 1');

        // 2. Native PowerPoint (.pptx) Export produces a structurally valid OOXML deck.
        $pptxResponse = $this->get(route('tps-mapping.pptx', ['department_id' => $dept->id]));
        $pptxResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            (string) $pptxResponse->headers->get('Content-Type')
        );

        $file = $pptxResponse->baseResponse->getFile();
        $pptxPath = $file->getPathname();
        $this->assertFileExists($pptxPath);

        $this->assertValidOoxmlPptx($pptxPath, [
            'BUDI SANTOSO MAPPING QA',
            'HITO : LEVEL UP GL CAPABILITY PRESS',
            'MONO : ZERO BASE DIE CHANGE LINE 1',
        ]);

        // Clean up temp file (deleteFileAfterSend only fires on actual HTTP send).
        @unlink($pptxPath);

        // 3. 16:9 PDF Export produces a valid PDF binary.
        $pdfResponse = $this->get(route('tps-mapping.pdf', ['department_id' => $dept->id]));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());
    }

    public function test_all_shop_pptx_export_includes_summary_and_shop_slides(): void
    {
        $this->actingAsRole(UserAccount::ROLE_ADMIN);

        $response = $this->get(route('tps-mapping.pptx'));
        $response->assertOk();

        $pptxPath = $response->baseResponse->getFile()->getPathname();
        $this->assertFileExists($pptxPath);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($pptxPath) === true);

        $slideCount = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            $this->assertStringNotContainsString('\\', $name, 'OOXML ZIP entry must use forward slashes');
            if (preg_match('#^ppt/slides/slide\d+\.xml$#', $name) === 1) {
                $slideCount++;
            }
        }
        $zip->close();

        $this->assertGreaterThanOrEqual(2, $slideCount, 'All-shop deck should include summary + shop slides');
        $this->assertValidOoxmlPptx($pptxPath, ['ALL SHOP SUMMARY', 'MAPPING OF TPS KEY PERSON']);

        @unlink($pptxPath);
    }

    /**
     * Deeply verify OOXML integrity: valid XML, intact slide/chart/embedding relationships,
     * valid embedded XLSX workbooks, and expected text content.
     *
     * @param  array<int, string>  $expectedSnippets
     */
    private function assertValidOoxmlPptx(string $pptxPath, array $expectedSnippets): void
    {
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($pptxPath) === true, 'Generated PPTX must open as a valid ZIP archive');

        // Verify required core parts exist and parse cleanly as XML.
        $requiredParts = ['[Content_Types].xml', '_rels/.rels', 'ppt/presentation.xml', 'ppt/_rels/presentation.xml.rels', 'ppt/media/image1.png'];
        foreach ($requiredParts as $part) {
            $this->assertNotFalse($zip->locateName($part), "Missing required OOXML part: {$part}");
        }

        $presDom = new DOMDocument;
        $this->assertTrue($presDom->loadXML((string) $zip->getFromName('ppt/presentation.xml')));

        $presRelsDom = new DOMDocument;
        $this->assertTrue($presRelsDom->loadXML((string) $zip->getFromName('ppt/_rels/presentation.xml.rels')));
        $relMap = [];
        foreach ($presRelsDom->getElementsByTagName('Relationship') as $rel) {
            $relMap[$rel->getAttribute('Id')] = $rel->getAttribute('Target');
        }

        $ctXml = (string) $zip->getFromName('[Content_Types].xml');
        $ctDom = new DOMDocument;
        $this->assertTrue($ctDom->loadXML($ctXml));

        $px = new DOMXPath($presDom);
        $px->registerNamespace('p', 'http://schemas.openxmlformats.org/presentationml/2006/main');
        $px->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

        $allSlideText = '';
        $sldIds = $px->query('//p:sldIdLst/p:sldId');
        $this->assertGreaterThan(0, $sldIds->length);

        foreach ($sldIds as $sldId) {
            $rid = $sldId->getAttribute('r:id');
            $this->assertArrayHasKey($rid, $relMap, "Broken slide relationship {$rid}");
            $slidePart = 'ppt/'.$relMap[$rid];
            $slideXml = (string) $zip->getFromName($slidePart);
            $this->assertNotSame('', $slideXml, "Missing slide part {$slidePart}");
            $this->assertStringContainsString('/'.$slidePart, $ctXml, "Missing Content_Types override for {$slidePart}");

            $sDom = new DOMDocument;
            $this->assertTrue($sDom->loadXML($slideXml), "Invalid XML in {$slidePart}");
            $allSlideText .= "\n".$sDom->textContent;

            // Validate every relationship of this slide (layout, image, chart).
            $relsPart = 'ppt/slides/_rels/'.basename($slidePart).'.rels';
            $relsXml = (string) $zip->getFromName($relsPart);
            $this->assertNotSame('', $relsXml, "Missing rels part {$relsPart}");
            $rDom = new DOMDocument;
            $this->assertTrue($rDom->loadXML($relsXml));

            foreach ($rDom->getElementsByTagName('Relationship') as $r) {
                $target = 'ppt/'.ltrim(str_replace('../', '', $r->getAttribute('Target')), '/');
                $this->assertNotFalse($zip->locateName($target), "Broken slide target {$target}");

                // If chart, verify its XML & embedded Excel workbook.
                if (str_starts_with($target, 'ppt/charts/chart')) {
                    $cDom = new DOMDocument;
                    $this->assertTrue($cDom->loadXML((string) $zip->getFromName($target)), "Invalid chart XML {$target}");
                    $this->assertStringContainsString('/'.$target, $ctXml, "Missing Content_Types override for {$target}");

                    $cRelsPart = 'ppt/charts/_rels/'.basename($target).'.rels';
                    $cRelsDom = new DOMDocument;
                    $this->assertTrue($cRelsDom->loadXML((string) $zip->getFromName($cRelsPart)));
                    foreach ($cRelsDom->getElementsByTagName('Relationship') as $cr) {
                        $cTarget = str_starts_with($cr->getAttribute('Target'), '../')
                            ? 'ppt/'.substr($cr->getAttribute('Target'), 3)
                            : 'ppt/charts/'.$cr->getAttribute('Target');
                        $this->assertNotFalse($zip->locateName($cTarget), "Broken chart target {$cTarget}");

                        if (str_ends_with($cTarget, '.xlsx')) {
                            $tmpX = tempnam(sys_get_temp_dir(), 'verxlsx_');
                            file_put_contents($tmpX, (string) $zip->getFromName($cTarget));
                            $xz = new ZipArchive;
                            $this->assertTrue($xz->open($tmpX) === true, "Corrupt embedded XLSX {$cTarget}");
                            $sxDom = new DOMDocument;
                            $this->assertTrue($sxDom->loadXML((string) $xz->getFromName('xl/worksheets/sheet1.xml')));
                            $xz->close();
                            @unlink($tmpX);
                        }
                    }
                }
            }
        }

        $zip->close();

        foreach ($expectedSnippets as $snippet) {
            $this->assertStringContainsString($snippet, $allSlideText);
        }
    }
}
