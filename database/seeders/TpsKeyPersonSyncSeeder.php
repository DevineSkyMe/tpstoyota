<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Plant;
use App\Models\UserAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TpsKeyPersonSyncSeeder extends Seeder
{
    /**
     * Synchronize the 100 official Toyota TMMIN TPS Key Person master records
     * (Batch#1 – Batch#11B, Level KP3 & KP4, including Retired personnel).
     */
    public function run(): void
    {
        $positionLabels = [
            'SH' => 'SECTION HEAD',
            'GL' => 'GROUP LEADER',
            'LH' => 'LINE HEAD',
            'TL' => 'TEAM LEADER',
            'GX' => 'GROUP EXPERT',
            'DpH' => 'DEPARTMENT HEAD',
            'Staff' => 'STAFF',
            'AM' => 'ASSISTANT MANAGER',
            'OPR' => 'OPERATOR',
            'GH' => 'GROUP HEAD',
            'Retired' => 'RETIRED',
        ];

        $plantAliases = [
            'Karawang 1' => 'KARAWANG 1',
            'Karawang 2' => 'KARAWANG 2',
            'Karawang 3' => 'KARAWANG 3',
            'HO' => 'HEAD OFFICE',
            'Sunter 1' => 'SUNTER 1',
            'Sunter 2' => 'SUNTER 2',
        ];

        $deptAliases = [
            'Welding Body #1' => 'Body Production & Insp P#1 Dept',
            'Assy Production #1 & PIO' => 'Assy Production #1 & PIO Dept',
            'Welding Frame #1' => 'Frame Production Dept',
            'OMDD' => 'Inhouse Manufacturing TPS Jishuken Dept',
            'TPS Group' => 'TPS Group, Prod. & Shopfloor Dev. Dept',
            'Painting #2' => 'Painting Production #2 Dept',
            'Body Production & Insp P#2' => 'Body Production & Insp P#2 Dept',
            'Painting Production #1' => 'Painting Production #1 Dept',
            'Press Production Karawang' => 'Press Production Karawang Dept',
            'Logistic Krw#1' => 'Logistic Operation Vehicle Plant Dept',
            'Logistic Krw#2' => 'Logistic Operation Vehicle Plant Dept',
            'Logistic Krw#3' => 'Logistic Operation Unit Plant Dept',
            'Logistic Str#1' => 'Logistic Operation Unit Plant Dept',
            'Quality Inspection 1 Dept' => 'Quality Inspection 1 Dept',
            'Quality Insp #2' => 'Quality Inspection 2 Dept',
            'Engine Prod #3' => 'TNGA Production Dept',
            'Engine Prod #1' => 'Production Dept',
            'Casting Production Dept' => 'Casting Production Dept',
            'CKD Procurement & Log' => 'CKD Procurement & Log Control Dept',
            'Service Part' => 'Service Parts Procurement Dept',
            'VPLD' => 'Logistic Planning Dept',
            'Packing Operation' => 'Service Parts Warehouse Management Dept',
            'Assy Production #2' => 'Assy Production #2 Dept',
            'Press Production Sunter Dept' => 'Press Production Sunter Dept',
            'TR Production' => 'TR Production Dept',
            'PETD' => 'Equipment Development Dept',
        ];

        $plantsByUpper = Plant::all()->keyBy(fn (Plant $p) => strtoupper(trim($p->name)));
        $deptsByUpper = Department::all()->keyBy(fn (Department $d) => strtoupper(trim($d->name)));
        $defaultDivisionId = Division::where('name', 'OMDD')->value('id')
            ?? Division::orderBy('id')->value('id')
            ?? 1;
        $defaultPlantId = ($plantsByUpper->get('KARAWANG 1') ?? Plant::first())?->id ?? 1;
        $defaultDeptId = ($deptsByUpper->get('INHOUSE MANUFACTURING TPS JISHUKEN DEPT') ?? Department::first())?->id ?? 1;

        // Index existing employees by normalized NIK (stripped leading zeros) and uppercase name for reliable matching.
        $existingEmployees = Employee::all();
        $byNik = [];
        $byName = [];

        foreach ($existingEmployees as $emp) {
            $nikKey = ltrim(trim((string) $emp->username), '0');
            if ($nikKey !== '') {
                $byNik[$nikKey] = $emp;
            }
            $byName[$this->normalizeName($emp->name)] = $emp;
        }

        $updated = 0;
        $created = 0;

        foreach ($this->records() as $row) {
            [
                $no, $rawName, $nik, $pos, $email, $batch, $regYear,
                $plantKey, $deptKey, $birthMonth, $birthYear, $retireYear,
                $level, $gradYear, $status,
            ] = $row;

            $isRetired = $status === 'inactive';
            $cleanName = strtoupper(trim($rawName));

            // Match existing employee by normalized NIK first, then by normalized name.
            $employee = null;
            if ($nik !== null) {
                $nikTrimmed = ltrim($nik, '0');
                $employee = $byNik[$nikTrimmed] ?? null;
            }
            if (! $employee) {
                $employee = $byName[$this->normalizeName($cleanName)] ?? null;
            }

            // Compute birth_date if birthYear is known or derivable from retireYear (55 yrs).
            $effectiveBirthYear = $birthYear ?? ($retireYear !== null ? ($retireYear - 55) : null);
            $effectiveBirthMonth = $birthMonth ?? 1;
            $birthDate = $effectiveBirthYear !== null
                ? sprintf('%04d-%02d-01', $effectiveBirthYear, $effectiveBirthMonth)
                : null;

            // Resolve plant & department IDs.
            $plantName = $plantKey ? ($plantAliases[$plantKey] ?? strtoupper($plantKey)) : null;
            $plantId = $plantName
                ? ($plantsByUpper->get(strtoupper($plantName))?->id ?? Plant::firstOrCreate(['name' => $plantName])->id)
                : $defaultPlantId;

            $deptName = $deptKey ? ($deptAliases[$deptKey] ?? $deptKey) : null;
            $deptId = $deptName
                ? ($deptsByUpper->get(strtoupper($deptName))?->id ?? Department::firstOrCreate(['name' => $deptName])->id)
                : $defaultDeptId;

            $positionText = $positionLabels[$pos] ?? ($pos ?: 'STAFF');

            if ($employee) {
                $updates = [
                    'current_tps_level' => $level,
                    'previous_tps_level' => $employee->previous_tps_level ?: ($level === 'KP4' ? 'KP3' : 'Advance'),
                    'tahun_lulus_saat_ini' => (string) $gradYear,
                    'batch' => $batch,
                    'registration_year' => $regYear,
                    'status' => $status,
                ];

                if ($retireYear !== null) {
                    $updates['retirement_year'] = $retireYear;
                }

                if ($birthDate !== null && ($birthYear !== null || $employee->birth_date === null)) {
                    $updates['birth_date'] = $birthDate;
                }

                if (! $isRetired && $pos && $pos !== 'Retired' && empty($employee->position)) {
                    $updates['position'] = $positionText;
                }

                $employee->update($updates);
                $updated++;
            } else {
                $username = $nik !== null
                    ? str_pad($nik, 8, '0', STR_PAD_LEFT)
                    : sprintf('RET-%03d', $no);

                // Ensure username uniqueness.
                if (Employee::where('username', $username)->exists()) {
                    $username = sprintf('TPS-%03d', $no);
                }

                $employee = Employee::create([
                    'name' => $cleanName,
                    'username' => $username,
                    'birth_date' => $birthDate,
                    'position' => $positionText,
                    'current_tps_level' => $level,
                    'previous_tps_level' => $level === 'KP4' ? 'KP3' : 'Advance',
                    'tahun_lulus_saat_ini' => (string) $gradYear,
                    'batch' => $batch,
                    'registration_year' => $regYear,
                    'retirement_year' => $retireYear,
                    'status' => $status,
                    'plant_id' => $plantId,
                    'division_id' => $defaultDivisionId,
                    'department_id' => $deptId,
                ]);

                $byNik[ltrim($username, '0')] = $employee;
                $byName[$this->normalizeName($cleanName)] = $employee;
                $created++;
            }

            // Ensure a Karyawan login account exists & sync official Toyota email when provided.
            $account = UserAccount::where('employee_id', $employee->id)->first();
            $cleanEmail = ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) ? strtolower(trim($email)) : null;

            if ($account) {
                if ($cleanEmail && $account->email !== $cleanEmail && ! UserAccount::where('email', $cleanEmail)->where('id', '!=', $account->id)->exists()) {
                    $account->update(['email' => $cleanEmail]);
                }
            } else {
                $accountUsername = $employee->username;
                if (UserAccount::where('username', $accountUsername)->exists()) {
                    $accountUsername = $employee->username.'_'.$employee->id;
                }
                $accountEmail = ($cleanEmail && ! UserAccount::where('email', $cleanEmail)->exists())
                    ? $cleanEmail
                    : strtolower($accountUsername).'@tps.local';

                UserAccount::create([
                    'username' => $accountUsername,
                    'email' => $accountEmail,
                    'password' => Hash::make('password'),
                    'role' => UserAccount::ROLE_KARYAWAN,
                    'employee_id' => $employee->id,
                ]);
            }
        }

        $this->command?->info("TPS Key Person sync complete: {$updated} updated, {$created} created (total 100 rows processed).");
    }

    private function normalizeName(string $name): string
    {
        $clean = preg_replace('/^(MR\.?|MRS\.?|MS\.?)\s+/i', '', trim($name));
        $clean = preg_replace('/[^A-Z0-9]+/', '', strtoupper((string) $clean));

        return (string) $clean;
    }

    /**
     * All 100 official TPS Key Person records.
     * Format: [no, name, nik, pos, email, batch, regYear, plant, dept, birthMonth, birthYear, retireYear, level, gradYear, status]
     *
     * @return array<int, array<int, mixed>>
     */
    private function records(): array
    {
        return [
            [1, 'Fitriadi Sanjaya', '9405913', 'SH', 'fitriadi.sanjaya@toyota.co.id', 'Batch#1', 2014, 'Karawang 1', 'Welding Body #1', null, null, 2029, 'KP4', 2019, 'active'],
            [2, 'Khalal Sasono', '9406033', 'SH', 'khalal.sasono@toyota.co.id', 'Batch#1', 2014, 'Karawang 1', 'Assy Production #1 & PIO', 6, 1976, 2031, 'KP4', 2019, 'active'],
            [3, 'Sugeng Riyanto', '9909867', 'SH', 'sugeng.riyanto@toyota.co.id', 'Batch#1', 2014, 'Karawang 1', 'Welding Frame #1', null, null, 2035, 'KP3', 2014, 'active'],
            [4, 'Supriyadin', null, 'Retired', 'tcsw@toyota.co.id', 'Batch#1', 2014, 'Karawang 1', null, null, 1973, 2028, 'KP4', 2019, 'inactive'],
            [5, 'Teguh Cahyadi', '9003966', 'SH', 'teguh.cahyadi@toyota.co.id', 'Batch#1', 2014, 'Karawang 1', 'OMDD', 7, 1971, 2026, 'KP4', 2019, 'active'],
            [6, 'Beny Rusbani', '9305305', 'SH', 'beny.rusbani@toyota.co.id', 'Batch#2', 2015, 'Karawang 2', 'TPS Group', 1, 1974, 2029, 'KP4', 2020, 'active'],
            [7, 'Enang Rohiman', null, 'Retired', 'enang@toyota.co.id', 'Batch#2', 2015, 'Karawang 1', null, null, null, 2026, 'KP4', 2019, 'inactive'],
            [8, 'Haryanto', '9405961', 'SH', 'haryanto@toyota.co.id', 'Batch#2', 2015, 'Karawang 2', 'Painting #2', 8, 1971, 2026, 'KP4', 2019, 'active'],
            [9, 'Oka Komaron', null, 'Retired', null, 'Batch#2', 2015, 'Karawang 1', null, null, null, null, 'KP4', 2019, 'inactive'],
            [10, 'Ulung Jaya', '10005', 'SH', 'ulung.jaya@toyota.co.id', 'Batch#2', 2015, 'Karawang 2', 'Body Production & Insp P#2', 4, 1978, 2033, 'KP4', 2019, 'active'],
            [11, 'Asep Saefullah', null, 'Retired', 'asep.saefullah@toyota.co.id', 'Batch#3', 2016, 'Karawang 1', null, 2, null, 2025, 'KP3', 2016, 'inactive'],
            [12, 'Rochmadi', '9406458', 'GL', 'rochmadi@toyota.co.id', 'Batch#3', 2016, 'Karawang 1', 'Painting Production #1', null, null, 2030, 'KP3', 2016, 'active'],
            [13, 'Muh Badarudin', '9506711', 'SH', 'muh.badarudin@toyota.co.id', 'Batch#3', 2016, 'Karawang 2', 'OMDD', 3, 1971, 2026, 'KP4', 2020, 'active'],
            [14, 'Abdul Holik', '9406340', 'GL', 'krwefctoso02@toyota.co.id', 'Batch#3', 2016, 'Karawang 2', 'Painting #2', 11, null, 2030, 'KP3', 2016, 'active'],
            [15, 'Acun Nirnawan', null, 'Retired', 'acun.nirnawan@toyota.co.id', 'Batch#3', 2016, 'Karawang 2', null, 10, null, 2024, 'KP3', 2016, 'inactive'],
            [16, 'Riko', '9506840', 'SH', 'riko@toyota.co.id', 'Batch#4', 2017, 'Karawang 1', 'Press Production Karawang', 4, null, 2028, 'KP4', 2020, 'active'],
            [17, 'Ali Marjuan', '9507329', 'SH', 'ali.marjuan@toyota.co.id', 'Batch#4', 2017, 'HO', 'OMDD', 5, 1976, 2031, 'KP4', 2020, 'active'],
            [18, 'Agung Nugroho', null, 'Retired', 'agung.nugroho@toyota.co.id', 'Batch#4', 2017, 'Sunter 2', null, null, null, 2026, 'KP3', 2017, 'inactive'],
            [19, 'Carman Suryana', '112487', 'LH', 'carman.suryana@toyota.co.id', 'Batch#4', 2017, 'Karawang 1', 'Logistic Krw#1', 10, null, 2037, 'KP3', 2017, 'active'],
            [20, 'Fachrul Rozi', '0010066', 'GL', 'fachrul.rozi@toyota.co.id', 'Batch#4', 2017, 'Karawang 2', 'Body Production & Insp P#2', 3, null, 2034, 'KP3', 2017, 'active'],
            [21, 'Handyk Yudha', '0111891', 'SH', 'yudha_nade@toyota.co.id', 'Batch#4', 2017, 'Karawang 1', 'Quality Inspection 1 Dept', 5, 1978, 2033, 'KP3', 2017, 'active'],
            [22, 'Hariyanto', null, 'Retired', 'hariyanto1@toyota.co.id', 'Batch#4', 2017, 'Sunter 1', null, 12, null, 2023, 'KP3', 2017, 'inactive'],
            [23, 'Martanto', '0313387', 'TL', 'martanto@toyota.co.id', 'Batch#4', 2017, 'Karawang 1', 'Welding Frame #1', 6, null, 2035, 'KP3', 2017, 'active'],
            [24, 'Murad', '9305380', 'SH', 'murad@toyota.co.id', 'Batch#4', 2017, 'Karawang 1', 'Painting Production #1', 8, null, 2027, 'KP3', 2017, 'active'],
            [25, 'Roni Banunaek', null, 'Retired', 'Roni.Banunaek@toyota.co.id', 'Batch#4', 2017, 'Sunter 2', null, null, null, 2024, 'KP3', 2017, 'inactive'],
            [26, 'Satrio', '9507400', 'LH', 'satrio@toyota.co.id', 'Batch#4', 2017, 'Karawang 2', 'Logistic Krw#2', 9, null, 2027, 'KP3', 2017, 'active'],
            [27, 'Suko Santoso', '9405918', 'SH', 'suko.santoso@toyota.co.id', 'Batch#4', 2017, 'Karawang 1', 'Logistic Krw#1', null, null, 2030, 'KP3', 2017, 'active'],
            [28, 'Wito', '9406496', 'SH', 'wito@toyota.co.id', 'Batch#4', 2017, 'Karawang 1', 'Welding Body #1', 9, null, 2027, 'KP3', 2017, 'active'],
            [29, 'Yudhianto', '9507406', 'GL', 'yudhianto@toyota.co.id', 'Batch#4', 2017, 'Karawang 1', 'Quality Inspection 1 Dept', null, null, 2031, 'KP3', 2017, 'active'],
            [30, 'Ahmad Fauzi', '9406102', 'SH', 'ahmad.fauzi@toyota.co.id', 'Batch#5', 2018, 'Karawang 1', 'Assy Production #1 & PIO', null, null, 2030, 'KP3', 2018, 'active'],
            [31, 'Ari Wibowo', '9405996', 'SH', 'ari.wibowo@toyota.co.id', 'Batch#5', 2018, 'Karawang 3', 'Engine Prod #3', 8, 1976, 2031, 'KP4', 2021, 'active'],
            [32, 'Hamdani', null, 'Retired', null, 'Batch#5', 2018, null, null, null, null, null, 'KP3', 2018, 'inactive'],
            [33, 'Hendra Yuliantoro', '0313470', 'SH', 'hendra.yuliantoro@toyota.co.id', 'Batch#5', 2018, 'Sunter 1', 'Logistic Str#1', null, null, 2039, 'KP3', 2018, 'active'],
            [34, 'Ramdani', null, 'Retired', 'ramdani@toyota.co.id', 'Batch#5', 2018, 'Sunter 2', null, 11, null, 2025, 'KP3', 2018, 'inactive'],
            [35, 'Rohmat', '9909846', 'SH', 'rohmat.pad@toyota.co.id', 'Batch#5', 2018, 'Karawang 2', 'Logistic Krw#2', 8, null, 2033, 'KP3', 2018, 'active'],
            [36, 'Sismono', '9305447', 'SH', 'sismono@toyota.co.id', 'Batch#5', 2018, 'Karawang 2', 'Logistic Krw#2', null, null, 2029, 'KP3', 2018, 'active'],
            [37, 'Siswanto', null, 'Retired', 'siswanto@toyota.co.id', 'Batch#5', 2018, 'Sunter 1', null, null, null, 2026, 'KP3', 2018, 'inactive'],
            [38, 'Slamet Hariyanto', '9506985', 'SH', 'slamet.hariyanto@toyota.co.id', 'Batch#5', 2018, 'Karawang 2', 'Quality Insp #2', 6, null, 2029, 'KP3', 2018, 'active'],
            [39, 'Ugan Suganda', '9003244', 'SH', 'ugan.suganda@toyota.co.id', 'Batch#5', 2018, 'Karawang 1', 'Quality Inspection 1 Dept', 1, 1973, 2028, 'KP3', 2018, 'active'],
            [40, 'Reza pahlevy', '9406000', 'SH', 'reza.pahlevi@toyota.co.id', 'Batch#6', 2019, 'Sunter 2', 'Casting Production Dept', 8, null, 2029, 'KP3', 2019, 'active'],
            [41, 'Usep saepuloh', '0516486', 'GL', 'usep.saepuloh@toyota.co.id', 'Batch#6', 2019, 'Karawang 1', 'Welding Frame #1', 10, 1984, 2039, 'KP3', 2025, 'active'],
            [42, 'Adi suryana', '0010540', 'GL', 'adi.suryana@toyota.co.id', 'Batch#6', 2019, 'Karawang 1', 'Assy Production #1 & PIO', 4, null, 2033, 'KP3', 2019, 'active'],
            [43, 'Sugito', '0010590', 'GX', 'sugito2@toyota.co.id', 'Batch#6', 2019, 'Karawang 1', 'Painting Production #1', 12, null, 2035, 'KP3', 2019, 'active'],
            [44, 'Yosri hamzah', '9507590', 'SH', 'yosri.hamzah@toyota.co.id', 'Batch#6', 2019, 'Karawang 2', 'Painting #2', 11, null, 2032, 'KP3', 2019, 'active'],
            [45, 'Purwanto', '0010746', 'GL', 'purwanto4@toyota.co.id', 'Batch#6', 2019, 'Karawang 3', 'Engine Prod #3', null, null, 2036, 'KP3', 2019, 'active'],
            [46, 'Tri Gunawan', '9506803', 'SH', 'tri.gunawan@toyota.co.id', 'Batch#6', 2019, 'Karawang 3', 'Engine Prod #3', null, null, 2028, 'KP3', 2019, 'active'],
            [47, 'Esthadi septoni', '1021375', 'DpH', 'Esthadi.Septoni@toyota.co.id', 'Batch#6', 2019, 'Sunter 1', 'Logistic Str#1', null, 1989, 2044, 'KP4', 2021, 'active'],
            [48, 'Wiji Purwanto', '9406412', 'SH', 'wiji.purwanto@toyota.co.id', 'Batch#6', 2019, 'Sunter 1', 'Engine Prod #1', 9, null, 2030, 'KP3', 2019, 'active'],
            [49, 'M. Dwi Octaviano', '1527995', 'Staff', 'muchammad.octaviano@toyota.co.id', 'Batch#6', 2019, 'Karawang 3', 'Logistic Krw#3', null, null, 2047, 'KP3', 2019, 'active'],
            [50, 'Joko Susanto', '0313388', 'TL', 'joko.susanto@toyota.co.id', 'Batch#7', 2021, 'Karawang 2', 'TPS Group', null, 1984, 2039, 'KP3', 2021, 'active'],
            [51, 'Ahmad Syarifudin', '0213196', 'LH', 'ahmad.syarifudin@toyota.co.id', 'Batch#7', 2021, 'Karawang 1', 'Press Production Karawang', null, 1983, 2038, 'KP3', 2024, 'active'],
            [52, 'Eko Nur Abdullah', '0517151', 'Staff', 'ekonur.abdullah@toyota.co.id', 'Batch#7', 2021, 'HO', 'OMDD', null, 1987, 2042, 'KP3', 2021, 'active'],
            [53, 'Eltha Restu', null, 'Retired', 'eltha.restu@toyota.co.id', 'Batch#7', 2021, 'HO', null, null, 1990, null, 'KP3', 2021, 'inactive'],
            [54, 'Purnomo Wahyudin', '0414697', 'GL', 'purnomo.wahyudin@toyota.co.id', 'Batch#7', 2021, 'Karawang 3', 'Engine Prod #3', null, 1985, 2040, 'KP3', 2021, 'active'],
            [55, 'Waryo Sutoto', '9507302', 'GL', 'waryo.sutoto@toyota.co.id', 'Batch#7', 2021, 'Karawang 3', 'Engine Prod #3', null, 1976, 2031, 'KP3', 2021, 'active'],
            [56, 'Puji Mahendra', '0919746', 'Staff', 'puji.mahendra@toyota.co.id', 'Batch#7', 2021, 'Sunter 2', 'Casting Production Dept', null, 1990, 2045, 'KP3', 2021, 'active'],
            [57, 'Ebi Suhaebi', '0010265', 'GL', 'ebi.suhaebi@toyota.co.id', 'Batch#7', 2021, 'Sunter 1', 'Engine Prod #1', null, 1981, 2036, 'KP3', 2021, 'active'],
            [58, 'Endin Saparudin', '0314031', 'Staff', 'endin.saparudin@toyota.co.id', 'Batch#7', 2021, 'Sunter 1', 'CKD Procurement & Log', null, 1983, 2038, 'KP3', 2021, 'active'],
            [59, 'Endang Suherman', '0009917', 'GL', 'endang.suherman@toyota.co.id', 'Batch#7', 2021, 'Sunter 1', 'Service Part', null, 1976, 2031, 'KP3', 2021, 'active'],
            [60, 'Firman Maulana', '1323398', 'AM', 'firman.maulana@toyota.co.id', 'Batch#8', 2022, 'Karawang 3', 'Logistic Krw#3', 10, 1986, 2041, 'KP3', 2022, 'active'],
            [61, 'Trihandika', '0011120', 'AM', 'trihandika@toyota.co.id', 'Batch#8', 2022, 'HO', 'OMDD', 8, 1979, 2034, 'KP3', 2022, 'active'],
            [62, 'Dedi Supriyadi', null, 'Retired', 'dedisupri@toyota.co.id', 'Batch#8', 2022, 'HO', null, 5, 1970, 2025, 'KP3', 2022, 'inactive'],
            [63, 'Dwi Mulyono', '0011044', 'LH', 'dwi.mulyono@toyota.co.id', 'Batch#9', 2023, 'Karawang 1', 'Welding Body #1', 8, 1981, 2036, 'KP4', 2025, 'active'],
            [64, 'Yanto Sugiyanto', '0010759', 'LH', 'yanto.sugianto@toyota.co.id', 'Batch#9', 2023, 'Karawang 2', 'Logistic Krw#2', 7, 1979, 2034, 'KP3', 2023, 'active'],
            [65, 'Sopyan Anwar', '0314097', 'Staff', 'sopyan.anwar@toyota.co.id', 'Batch#9', 2023, 'Karawang 2', 'VPLD', 7, 1984, 2039, 'KP3', 2023, 'active'],
            [66, 'M. Isniani R.', '0011005', 'GL', 'mohammad.isnaeni@toyota.co.id', 'Batch#9', 2023, 'Karawang 1', 'Welding Body #1', 12, 1981, 2036, 'KP3', 2023, 'active'],
            [67, 'Zel Fiadi Risja', '0010685', 'SH', 'zelfiadi@toyota.co.id', 'Batch#9', 2023, 'Sunter 1', 'Service Part', 11, 1979, 2034, 'KP3', 2023, 'active'],
            [68, 'Peri Polriyanto', '0414452', 'GL', 'peri.polriyanto@toyota.co.id', 'Batch#9', 2023, 'Sunter 1', 'Packing Operation', 4, 1981, 2036, 'KP3', 2023, 'active'],
            [69, 'Sarwono', '0010664', 'GL', 'sarwono@toyota.co.id', 'Batch#9', 2023, 'Karawang 2', 'Quality Insp #2', 12, 1978, 2033, 'KP3', 2023, 'active'],
            [70, 'Beni Juniarto', '0010863', 'SH', 'juniarto@toyota.co.id', 'Batch#9', 2023, 'Karawang 2', 'Assy Production #2', 6, 1980, 2035, 'KP3', 2023, 'active'],
            [71, 'Haryadi', '0010800', 'GL', 'haryadi.toso@toyota.co.id', 'Batch#9', 2023, 'Karawang 2', 'Painting #2', 8, 1981, 2036, 'KP3', 2023, 'active'],
            [72, 'Sunarso', '9406067', 'SH', 'sunarso@toyota.co.id', 'Batch#10', 2024, 'Karawang 3', 'Engine Prod #3', null, 1977, 2032, 'KP3', 2024, 'active'],
            [73, 'Triyanto', '9507751', 'GL', 'tri.yanto@toyota.co.id', 'Batch#10', 2024, 'Karawang 3', 'Engine Prod #3', null, 1978, 2033, 'KP3', 2024, 'active'],
            [74, 'Rahmat Hidayat', '0212759', 'GL', 'rahmat.hidayat@toyota.co.id', 'Batch#10', 2024, 'Karawang 3', 'Engine Prod #3', null, 1981, 2036, 'KP3', 2024, 'active'],
            [75, 'Wismo Untoyo', '9909856', 'GL', 'wismo.untoyo@toyota.co.id', 'Batch#10', 2024, 'Karawang 2', 'Body Production & Insp P#2', null, 1981, 2036, 'KP3', 2024, 'active'],
            [76, 'Nurdin', '0112425', 'GL', 'nurdin@toyota.co.id', 'Batch#10', 2024, 'Karawang 2', 'Body Production & Insp P#2', null, 1982, 2037, 'KP3', 2024, 'active'],
            [77, 'Kukuh H.', '01324497', 'Staff', 'kukuh.putra@toyota.co.id', 'Batch#10', 2024, 'HO', 'OMDD', null, 1991, 2046, 'KP4', 2025, 'active'],
            [78, 'Restu Kurniadi', '1526994', 'Staff', 'restu.kurniadi@toyota.co.id', 'Batch#10', 2024, 'Karawang 1', 'OMDD', null, 1992, 2047, 'KP4', 2025, 'active'],
            [79, 'Suryadi', '9507303', 'SH', 'suryadi.qcd@toyota.co.id', 'Batch#10', 2024, 'Karawang 1', 'Quality Inspection 1 Dept', null, 1976, 2031, 'KP3', 2024, 'active'],
            [80, 'Rokhmat', '0415562', 'GX', 'rokhmat@toyota.co.id', 'Batch#10', 2024, 'Karawang 1', 'Logistic Krw#1', null, 1977, 2032, 'KP3', 2024, 'active'],
            [81, 'Adhi Rahmat P.', '0313926', 'GL', 'adhi.purnama@toyota.co.id', 'Batch#10', 2024, 'Karawang 1', 'Press Production Karawang', null, 1985, 2040, 'KP3', 2024, 'active'],
            [82, 'Filter Manuhua', '0313398', 'OPR', 'filter.manuhua@toyota.co.id', 'Batch#10', 2024, 'Sunter 1', 'Casting Production Dept', null, 1983, 2038, 'KP3', 2024, 'active'],
            [83, 'Tommy', '00414230', 'SH', 'tommy.darmawan@toyota.co.id', 'Batch#11A', 2025, 'Sunter 1', 'OMDD', 10, null, 2033, 'KP3', 2025, 'active'],
            [84, 'Agung Permana', '00009908', 'GL', 'tpmstr2@toyota.co.id', 'Batch#11A', 2025, 'Sunter 1', 'Press Production Sunter Dept', 8, null, 2031, 'KP3', 2025, 'active'],
            [85, 'Eko Supriyanto', '00313825', 'GL', 'eko.supriyanto@toyota.co.id', 'Batch#11A', 2025, 'Karawang 3', 'Engine Prod #3', 1, null, 2036, 'KP3', 2025, 'active'],
            [86, 'Kusmiyanto', '00010519', 'GL', 'kusmiyanto@toyota.co.id', 'Batch#11A', 2025, 'Karawang 2', 'Assy Production #2', 3, null, 2034, 'KP3', 2025, 'active'],
            [87, 'Abdul fatah', '00010241', 'GL', 'abdul.fatah@toyota.co.id', 'Batch#11A', 2025, 'Karawang 2', 'Quality Insp #2', 3, null, 2033, 'KP3', 2025, 'active'],
            [88, 'Ahmad S.', '00010663', 'GL', 'receiving1@toyota.co.id', 'Batch#11A', 2025, 'Karawang 1', 'Quality Inspection 1 Dept', 1, null, 2033, 'KP3', 2025, 'active'],
            [89, 'Doni Prastyo', '00717774', 'GH', null, 'Batch#11A', 2025, 'Karawang 1', 'Painting Production #1', 3, null, 2043, 'KP3', 2025, 'active'],
            [90, 'Arzunadi', '00313685', 'TL', null, 'Batch#11A', 2025, 'Sunter 1', 'Casting Production Dept', 3, null, 2037, 'KP3', 2025, 'active'],
            [91, 'Tiyan Purnama', '00313980', 'GL', 'tiyan.purnama@toyota.co.id', 'Batch#11B', 2025, 'Karawang 1', 'Assy Production #1 & PIO', 1, null, 2040, 'KP3', 2025, 'active'],
            [92, 'Iksan A.', '00313804', 'GL', 'iksan.abadi@toyota.co.id', 'Batch#11B', 2025, 'Karawang 1', 'Quality Inspection 1 Dept', 3, null, 2038, 'KP3', 2025, 'active'],
            [93, 'Andi rustadi', '00617438', 'GL', 'andi.rustandi@toyota.co.id', 'Batch#11B', 2025, 'Karawang 3', 'Logistic Krw#3', 9, null, 2041, 'KP3', 2025, 'active'],
            [94, 'Saepul Kamal', '00010397', 'GX', null, 'Batch#11B', 2025, 'Karawang 1', 'Painting Production #1', 5, null, 2035, 'KP3', 2025, 'active'],
            [95, 'Lukman Hakim', '09507479', 'GL', 'lukman.hakim1@toyota.co.id', 'Batch#11B', 2025, 'Sunter 1', 'TR Production', 11, null, 2031, 'KP3', 2025, 'active'],
            [96, 'Sumariyanto', '00213138', 'SH', 'sumariyanto@toyota.co.id', 'Batch#11B', 2025, 'Sunter 1', 'PETD', 5, null, 2034, 'KP3', 2025, 'active'],
            [97, 'Didi Apandi', '00415211', 'TL', 'didi.apandi@toyota.co.id', 'Batch#11B', 2025, 'Karawang 1', 'Welding Body #1', 9, null, 2039, 'KP3', 2025, 'active'],
            [98, 'Wiratno', '00313757', 'GL', 'wiratno@toyota.co.id', 'Batch#11B', 2025, 'Karawang 2', 'Quality Insp #2', 12, null, 2037, 'KP3', 2025, 'active'],
            [99, 'Ahmad Sahri', '09506768', 'SH', 'ahmad.sahri@toyota.co.id', 'Batch#11B', 2025, 'Sunter 1', 'CKD Procurement & Log', 8, null, 2028, 'KP3', 2025, 'active'],
            [100, 'Sarifudin', '00010086', 'LH', 'saripudin1@toyota.co.id', 'Batch#11B', 2025, 'Karawang 2', 'Body Production & Insp P#2', 9, null, 2031, 'KP3', 2025, 'active'],
        ];
    }
}
