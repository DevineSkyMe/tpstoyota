<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Plant;
use App\Models\UserAccount;
use App\Support\SecureFileUpload;
use App\Support\XlsxReader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
<<<<<<< HEAD
=======
use Illuminate\Support\Str;
>>>>>>> 10feeda5d8bd8c4567f8a3dc2b03b3917c70509f
use Illuminate\View\View;
use Throwable;

class EmployeeImportController extends Controller
{
    /**
     * Header aliases (normalised) mapped to the internal field name.
     *
     * @var array<string, array<int, string>>
     */
    private const HEADER_ALIASES = [
        'noreg' => ['noreg', 'no_reg', 'nik', 'no_induk', 'nomor_induk'],
        'nama' => ['nama', 'name', 'nama_lengkap', 'nama_pegawai'],
        'foto' => ['foto', 'photo', 'url_foto'],
        'jabatan' => ['jabatan', 'position', 'posisi'],
        'batch' => ['batch', 'angkatan'],
        'divisi' => ['divisi', 'division', 'div'],
        'departemen' => ['departemen', 'department', 'dept'],
        'plant' => ['plant_id', 'plant', 'pabrik'],
        'level' => ['kp_id', 'level', 'tps_level', 'level_tps', 'key_person'],
        'tahun_lahir' => ['tahun_lahir', 'birth_year', 'thn_lahir'],
        'tahun_pensiun' => ['tahun_pensiun', 'retirement_year', 'thn_pensiun'],
        'proses' => ['proses_id', 'proses', 'process', 'process_id', 'proses_produksi'],
    ];

    /**
     * Case-insensitive lookup cache for Plant, Division, and Department IDs.
     *
     * @var array<string, array<string, int>>
     */
    private array $referenceCache = [];

    /**
     * Map of canonical NIK key => existing Employee ID to prevent duplicates across
     * formatting differences (e.g. "09405913" vs "9405913").
     *
     * @var array<string, int>
     */
    private array $existingEmployeeIndex = [];

    /**
     * Show the upload form and the last import summary (if any).
     */
    public function create(): View
    {
        return view('employees.import', [
            'levels' => array_reverse(Employee::TPS_LEVELS),
            'defaultPassword' => 'password',
        ]);
    }

    /**
     * Parse the uploaded workbook, upsert employees and create login accounts.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
<<<<<<< HEAD
            'default_password' => ['required', 'string', 'min:8', 'max:50'],
=======
            'default_password' => [
                'bail',
                'required',
                'string',
                'min:8',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (WeakPasswords::isCommon((string) $value)) {
                        $fail('Password default terlalu umum/lemah. Gunakan kombinasi minimal 8 karakter yang lebih kuat.');
                    }
                },
            ],
>>>>>>> 10feeda5d8bd8c4567f8a3dc2b03b3917c70509f
            'fallback_level' => ['nullable', 'string', 'in:'.implode(',', Employee::TPS_LEVELS)],
        ], [
            'default_password.required' => 'Password default akun wajib diisi.',
            'default_password.min' => 'Password default minimal 8 karakter.',
            'default_password.max' => 'Password default maksimal 50 karakter.',
        ]);

        // Deep security validation: verify .xlsx extension, ZIP signature, OOXML structure, no macros/Zip-Slip/ZIP bomb.
        SecureFileUpload::validateXlsx($request->file('file'), 'file', 10485760);

        $path = (string) $request->file('file')->getRealPath();

        try {
            $sheets = (new XlsxReader)->sheets($path);
        } catch (\RuntimeException $exception) {
            return back()->withInput()->with('error', 'File tidak dapat dibaca: '.$exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);

            return back()->withInput()->with('error', 'File Excel tidak dapat dibaca. Pastikan file berformat .xlsx yang tidak rusak dan tidak diproteksi password.');
        }

        $this->referenceCache = [];
        $this->buildExistingEmployeeIndex();

        $summary = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'duplicates' => 0,
            'accounts' => 0,
            'sheets' => [],
            'duplicate_notes' => [],
            'errors' => [],
        ];

        $password = (string) $validated['default_password'];
        $fallbackLevel = $validated['fallback_level'] ?? 'KP1';
        $updateExisting = $request->boolean('update_existing');

        /** @var array<string, string> $seenNoregs canonicalKey => first occurrence label */
        $seenNoregs = [];

        foreach ($sheets as $sheetName => $rows) {
            $this->importSheet($sheetName, $rows, $password, $fallbackLevel, $updateExisting, $seenNoregs, $summary);
        }

        if ($summary['sheets'] === []) {
            return back()->withInput()->with('error', 'Tidak ada data pegawai yang dikenali. Pastikan file berisi kolom NOREG dan NAMA.');
        }

        session()->flash('import_result', $summary);

        $message = "Import selesai: {$summary['created']} pegawai baru, {$summary['updated']} diperbarui, "
            ."{$summary['accounts']} akun login dibuat";

        if ($summary['skipped'] > 0) {
            $message .= ", {$summary['skipped']} dilewati (NIK sudah ada)";
        }

        if ($summary['duplicates'] > 0) {
            $message .= ", {$summary['duplicates']} baris duplikat dalam file dibersihkan";
        }

        return redirect()->route('employees.import')->with('success', $message.'.');
    }

    /**
     * Import a single worksheet. Sheets without NOREG/NAMA headers are ignored.
     *
     * @param  array<int, array<int, string>>  $rows
     * @param  array<string, string>  $seenNoregs
     * @param  array<string, mixed>  $summary
     */
    private function importSheet(
        string $sheetName,
        array $rows,
        string $password,
        string $fallbackLevel,
        bool $updateExisting,
        array &$seenNoregs,
        array &$summary
    ): void {
        $headerIndex = null;
        $map = [];

        foreach ($rows as $index => $row) {
            $candidate = $this->mapHeader($row);

            if (isset($candidate['noreg'], $candidate['nama'])) {
                $headerIndex = $index;
                $map = $candidate;
                break;
            }
        }

        if ($headerIndex === null) {
            return;
        }

        $stats = ['rows' => 0, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'duplicates' => 0];
        $sheetLevel = $this->sheetLevel($sheetName);

        for ($i = $headerIndex + 1, $count = count($rows); $i < $count; $i++) {
            $row = $rows[$i];
            $noreg = $this->normalizeNoreg($this->cell($row, $map['noreg'] ?? null));
            $name = $this->sanitizeText($this->cell($row, $map['nama'] ?? null));

            if ($noreg === '' || $name === '') {
                continue;
            }

            $stats['rows']++;

            // Intra-file & cross-sheet duplicate check (including leading-zero numeric NIK variants).
            $canonicalKey = $this->canonicalNoregKey($noreg);
            if (isset($seenNoregs[$canonicalKey])) {
                $stats['duplicates']++;
                $summary['duplicates']++;
                if (count($summary['duplicate_notes']) < 50) {
                    $summary['duplicate_notes'][] = sprintf(
                        'Sheet "%s" baris %d (NIK %s — %s): duplikat dari %s, dilewati.',
                        $sheetName,
                        $i + 1,
                        $noreg,
                        $name,
                        $seenNoregs[$canonicalKey]
                    );
                }
                continue;
            }

            $seenNoregs[$canonicalKey] = sprintf('Sheet "%s" baris %d', $sheetName, $i + 1);

            try {
                $result = $this->upsertEmployee($row, $map, $noreg, $canonicalKey, $name, $sheetLevel, $fallbackLevel, $password, $updateExisting);

                $stats[$result['status']]++;
                $summary[$result['status']]++;

                if ($result['account_created']) {
                    $summary['accounts']++;
                }
            } catch (Throwable $exception) {
                report($exception);
                $friendlyReason = $exception instanceof \Illuminate\Database\QueryException
                    ? 'Data bentrok dengan data lain atau teks pada salah satu kolom terlalu panjang.'
                    : 'Format data pada baris ini tidak dapat diproses. Periksa kembali isinya.';

                $summary['errors'][] = sprintf(
                    'Sheet "%s" baris %d (NIK %s): %s',
                    $sheetName,
                    $i + 1,
                    $noreg,
                    $friendlyReason
                );
            }
        }

        $summary['sheets'][$sheetName] = $stats;
    }

    /**
     * Create or update one employee and make sure they have a login account.
     *
     * @param  array<int, string>  $row
     * @param  array<string, int>  $map
     * @return array{status: string, account_created: bool}
     */
    private function upsertEmployee(
        array $row,
        array $map,
        string $noreg,
        string $canonicalKey,
        string $name,
        ?string $sheetLevel,
        string $fallbackLevel,
        string $password,
        bool $updateExisting
    ): array {
        $rowLevel = isset($map['level'])
            ? $this->normalizeLevel($this->cell($row, $map['level']))
            : null;

        // A level written in the sheet always wins over the generic fallback.
        $explicitLevel = $rowLevel ?? $sheetLevel;

        $data = array_filter([
            'name' => $name,
            'photo' => $this->sanitizePhotoUrl($this->cell($row, $map['foto'] ?? null)),
            'position' => $this->nullIfEmpty($this->sanitizeText($this->cell($row, $map['jabatan'] ?? null))),
            'batch' => $this->normalizeBatch($this->cell($row, $map['batch'] ?? null)),
            'birth_date' => $this->normalizeBirthDate($this->cell($row, $map['tahun_lahir'] ?? null)),
            'retirement_year' => $this->normalizeYear($this->cell($row, $map['tahun_pensiun'] ?? null)),
            'process_stage' => $this->nullIfEmpty($this->sanitizeText($this->cell($row, $map['proses'] ?? null))),
            'plant_id' => $this->referenceId(Plant::class, $this->sanitizeText($this->cell($row, $map['plant'] ?? null))),
            'division_id' => $this->referenceId(Division::class, $this->sanitizeText($this->cell($row, $map['divisi'] ?? null))),
            'department_id' => $this->referenceId(Department::class, $this->sanitizeText($this->cell($row, $map['departemen'] ?? null))),
        ], fn ($value) => $value !== null);

        $employee = $this->findExistingEmployee($noreg, $canonicalKey);

        if ($employee !== null) {
            if (! $updateExisting) {
                return ['status' => 'skipped', 'account_created' => false];
            }

            $employee->fill($data);

            // Never downgrade an existing level just because a sheet omits it.
            if ($explicitLevel !== null) {
                $employee->current_tps_level = $explicitLevel;
            }

            $employee->save();

            return [
                'status' => 'updated',
                'account_created' => $this->ensureAccount($employee, $noreg, $password),
            ];
        }

        $data['username'] = $noreg;
        $data['current_tps_level'] = $explicitLevel ?? $fallbackLevel;
        $data['status'] = 'active';

        $employee = Employee::create($data);
        $this->existingEmployeeIndex[$canonicalKey] = (int) $employee->id;

        return [
            'status' => 'created',
            'account_created' => $this->ensureAccount($employee, $noreg, $password),
        ];
    }

    /**
     * Pre-index existing employees by canonical NIK so leading-zero variants never duplicate records.
     */
    private function buildExistingEmployeeIndex(): void
    {
        $this->existingEmployeeIndex = [];

        foreach (Employee::select(['id', 'username'])->cursor() as $emp) {
            $key = $this->canonicalNoregKey((string) $emp->username);
            if ($key !== '' && ! isset($this->existingEmployeeIndex[$key])) {
                $this->existingEmployeeIndex[$key] = (int) $emp->id;
            }
        }
    }

    private function findExistingEmployee(string $noreg, string $canonicalKey): ?Employee
    {
        $exact = Employee::where('username', $noreg)->first();
        if ($exact !== null) {
            return $exact;
        }

        $indexedId = $this->existingEmployeeIndex[$canonicalKey] ?? null;
        if ($indexedId !== null) {
            return Employee::find($indexedId);
        }

        return null;
    }

    /**
     * Give the employee a karyawan login account with the default password.
     */
    private function ensureAccount(Employee $employee, string $noreg, string $password): bool
    {
        if (UserAccount::where('employee_id', $employee->id)->exists()) {
            return false;
        }

        UserAccount::create([
            'username' => $this->uniqueAccountUsername($noreg),
            'email' => $this->uniqueAccountEmail($noreg),
            'password' => $password,
            'role' => UserAccount::ROLE_KARYAWAN,
            'employee_id' => $employee->id,
        ]);

        return true;
    }

    /**
     * @param  array<int, string>  $row
     * @return array<string, int>
     */
    private function mapHeader(array $row): array
    {
        $map = [];

        foreach ($row as $index => $value) {
            $key = strtoupper(trim((string) $value));
            $key = str_replace([' ', '-', '.', '/'], '_', $key);
            $key = trim($key, '_');

            if ($key === '') {
                continue;
            }

            foreach (self::HEADER_ALIASES as $field => $aliases) {
                if (in_array(strtolower($key), $aliases, true)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        return $map;
    }

    private function sheetLevel(string $sheetName): ?string
    {
        if (str_contains(strtoupper($sheetName), 'ADVANCE')) {
            return 'Advance';
        }

        return null;
    }

    private function normalizeLevel(string $raw): ?string
    {
        $value = strtoupper(str_replace([' ', '-', '_'], '', trim($raw)));

        if ($value === '') {
            return null;
        }

        if (str_contains($value, 'ADVANCE')) {
            return 'Advance';
        }

        if (preg_match('/KP0*([1-4])/', $value, $matches) === 1) {
            // KP2 adalah level lama; sekarang setara dengan Advance.
            return $matches[1] === '2' ? 'Advance' : 'KP'.$matches[1];
        }

        return null;
    }

    private function normalizeBatch(string $raw): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw);

        if ($digits === null || $digits === '') {
            return null;
        }

        return (string) (int) $digits;
    }

    private function normalizeBirthDate(string $raw): ?string
    {
        $year = $this->normalizeYear($raw);

        return $year === null ? null : sprintf('%04d-01-01', $year);
    }

    private function normalizeYear(string $raw): ?int
    {
        $digits = preg_replace('/[^0-9]/', '', $raw);

        if ($digits === null || strlen($digits) !== 4) {
            return null;
        }

        $year = (int) $digits;

        return ($year >= 1900 && $year <= 2100) ? $year : null;
    }

    /**
     * Case-insensitive & whitespace-normalized lookup for Plant, Division, and Department.
     * Prevents duplicate reference rows like "KARAWANG 1" vs "Karawang 1".
     *
     * @param  class-string<Model>  $model
     */
    private function referenceId(string $model, string $name): ?int
    {
        $clean = preg_replace('/\s+/', ' ', trim($name)) ?? '';

        if ($clean === '') {
            return null;
        }

        if (! isset($this->referenceCache[$model])) {
            $cache = [];
            foreach ($model::select(['id', 'name'])->get() as $item) {
                $norm = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $item->name)) ?? '');
                if ($norm !== '' && ! isset($cache[$norm])) {
                    $cache[$norm] = (int) $item->id;
                }
            }
            $this->referenceCache[$model] = $cache;
        }

        $lookupKey = mb_strtolower($clean);

        if (isset($this->referenceCache[$model][$lookupKey])) {
            return $this->referenceCache[$model][$lookupKey];
        }

        $id = (int) $model::firstOrCreate(['name' => $clean])->id;
        $this->referenceCache[$model][$lookupKey] = $id;

        return $id;
    }

    /**
     * @param  array<int, string>  $row
     */
    private function cell(array $row, ?int $index): string
    {
        if ($index === null) {
            return '';
        }

        return trim((string) ($row[$index] ?? ''));
    }

    private function normalizeNoreg(string $raw): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F\s]+/', '', trim($raw)) ?? '';

        return ltrim($clean, '=+@');
    }

    private function canonicalNoregKey(string $noreg): string
    {
        $clean = strtolower(preg_replace('/[\x00-\x1F\x7F\s]+/', '', trim($noreg)) ?? '');
        if ($clean === '') {
            return '';
        }

        if (ctype_digit($clean)) {
            $trimmed = ltrim($clean, '0');

            return $trimmed === '' ? '0' : $trimmed;
        }

        return $clean;
    }

    /**
     * Remove invisible control characters, collapse spaces, and strip leading spreadsheet
     * formula injection triggers (=, @) from text fields.
     */
    private function sanitizeText(string $raw): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $raw) ?? '';
        $clean = preg_replace('/\s+/', ' ', trim($clean)) ?? '';
        $clean = ltrim($clean, '=@');

        return trim($clean);
    }

    /**
     * Allow only safe http(s) URLs or clean relative image paths for employee photos.
     * Blocks javascript:, data:, vbscript:, file:, and path traversal.
     */
    private function sanitizePhotoUrl(string $raw): ?string
    {
        $clean = trim(preg_replace('/[\x00-\x1F\x7F]+/', '', $raw) ?? '');
        if ($clean === '') {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $clean) === 1) {
            if (filter_var($clean, FILTER_VALIDATE_URL) === false) {
                return null;
            }

            $scheme = strtolower((string) parse_url($clean, PHP_URL_SCHEME));

            return in_array($scheme, ['http', 'https'], true) ? $clean : null;
        }

        // Reject any other URI scheme (javascript:, data:, vbscript:, file:, etc.) or path traversal.
        if (str_contains($clean, ':') || str_contains($clean, '..') || str_starts_with($clean, '//')) {
            return null;
        }

        if (preg_match('/^[a-zA-Z0-9_\/.-]+$/', $clean) !== 1) {
            return null;
        }

        return ltrim($clean, '/');
    }

    private function nullIfEmpty(string $value): ?string
    {
        return $value === '' ? null : $value;
    }

    private function uniqueAccountUsername(string $noreg): string
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $noreg) ?? '');
        $base = $slug !== '' ? $slug : 'user';
        $username = $base;
        $suffix = 1;

        while (UserAccount::where('username', $username)->exists()) {
            $username = $base.'_'.$suffix++;
        }

        return $username;
    }

    private function uniqueAccountEmail(string $noreg): string
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $noreg) ?? '');
        $local = $slug !== '' ? $slug : 'user';
        $email = $local.'@tps.local';
        $suffix = 1;

        while (UserAccount::where('email', $email)->exists()) {
            $email = $local.'_'.$suffix++.'@tps.local';
        }

        return $email;
    }
}
