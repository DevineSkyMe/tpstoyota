<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Department;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Plant;
use App\Models\UserAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    /** @var array<int, string> */
    private const INDEX_FILTER_KEYS = [
        'search',
        'plant_id',
        'division_id',
        'department_id',
        'level',
        'status',
        'rows',
        'page',
    ];

    /**
     * Display a listing of employees with search and multi-criteria filters.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $query = Employee::with(['plant', 'department', 'division']);

        // Search by keyword (Name, NIK, Position)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('position', 'like', "%{$search}%");
            });
        }

        // Filter by Plant
        if ($request->filled('plant_id')) {
            $query->where('plant_id', $request->input('plant_id'));
        }

        // Filter by Division
        if ($request->filled('division_id')) {
            $query->where('division_id', $request->input('division_id'));
        }

        // Filter by Department
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->input('department_id'));
        }

        // Filter by TPS Level
        if ($request->filled('level')) {
            $query->where('current_tps_level', $request->input('level'));
        }

        // Filter by Status
        $currentYear = now()->year;
        $retiredCutoffYear = $currentYear - 50;

        if ($request->filled('status')) {
            $status = $request->input('status');
            if ($status === 'akan_retired') {
                $query->where('status', 'active')
                    ->whereNotNull('birth_date')
                    ->whereYear('birth_date', '<', $retiredCutoffYear);
            } elseif ($status === 'pensiun') {
                $query->where(function ($q) use ($currentYear) {
                    $q->where('status', 'inactive')
                        ->orWhere(function ($sub) use ($currentYear) {
                            $sub->whereNotNull('retirement_year')
                                ->where('retirement_year', '<=', $currentYear);
                        });
                });
            } elseif (in_array($status, ['active', 'inactive'], true)) {
                $query->where('status', $status);
            } else {
                $query->where('status', 'active');
            }
        } else {
            // Default view shows only active employees; inactive/exited employees live in the Nonaktif archive filter.
            $query->where('status', 'active');
        }

        $perPage = (int) $request->input('rows', 10);
        $employees = $query->orderBy('name', 'asc')->paginate($perPage)->withQueryString();

        // If the last item on a page was deleted, step back to the last available page while keeping filters and flash messages.
        if ($employees->isEmpty() && $employees->currentPage() > 1 && $employees->lastPage() > 0) {
            $request->session()->reflash();

            $params = array_filter(
                $request->only(['search', 'plant_id', 'division_id', 'department_id', 'level', 'status', 'rows']),
                static fn ($value): bool => $value !== null && $value !== ''
            );

            if ($employees->lastPage() > 1) {
                $params['page'] = $employees->lastPage();
            }

            return redirect()->route('employees.index', $params);
        }

        // Dropdown options
        $plants = Plant::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $divisions = Division::orderBy('name')->get();

        // Summary Counters & Status Breakdown:
        // - Top KPI cards exclude both inactive employees AND OMDD division (instructors/trainers).
        // - Status pills reflect actual rows viewable in the table (including readable OMDD employees).
        $retiredCutoffDate = sprintf('%04d-01-01', $retiredCutoffYear);
        $statusSummary = Employee::selectRaw(
            "COUNT(*) as total_all,
             SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_cnt,
             SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_cnt,
             SUM(CASE WHEN status = 'active' AND birth_date IS NOT NULL AND birth_date < ? THEN 1 ELSE 0 END) as akan_retired_cnt,
             SUM(CASE WHEN status = 'inactive' OR (retirement_year IS NOT NULL AND retirement_year <= ?) THEN 1 ELSE 0 END) as pensiun_cnt",
            [$retiredCutoffDate, $currentYear]
        )->first();

        $kpiSummary = Employee::countable()->selectRaw(
            "COUNT(*) as active_cnt,
             SUM(CASE WHEN current_tps_level = 'KP4' THEN 1 ELSE 0 END) as kp4_cnt,
             SUM(CASE WHEN current_tps_level = 'KP3' THEN 1 ELSE 0 END) as kp3_cnt,
             SUM(CASE WHEN current_tps_level IN ('KP1', 'Advance') THEN 1 ELSE 0 END) as advance_cnt"
        )->first();

        $activeEmployees = (int) ($kpiSummary?->active_cnt ?? 0);
        $totalEmployees = $activeEmployees;
        $kp4Count = (int) ($kpiSummary?->kp4_cnt ?? 0);
        $kp3Count = (int) ($kpiSummary?->kp3_cnt ?? 0);
        $advanceCount = (int) ($kpiSummary?->advance_cnt ?? 0);
        $statusCounts = [
            'all' => (int) ($statusSummary?->total_all ?? 0),
            'active' => (int) ($statusSummary?->active_cnt ?? 0),
            'akan_retired' => (int) ($statusSummary?->akan_retired_cnt ?? 0),
            'pensiun' => (int) ($statusSummary?->pensiun_cnt ?? 0),
            'inactive' => (int) ($statusSummary?->inactive_cnt ?? 0),
        ];

        return view('employees.index', compact(
            'employees',
            'plants',
            'departments',
            'divisions',
            'totalEmployees',
            'activeEmployees',
            'kp4Count',
            'kp3Count',
            'advanceCount',
            'statusCounts'
        ));
    }

    /**
     * Show the form for creating a new employee.
     */
    public function create(): View
    {
        $plants = Plant::orderBy('name')->get();
        $divisions = Division::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        return view('employees.create', compact('plants', 'divisions', 'departments'));
    }

    /**
     * Store a newly created employee in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEmployeePayload($request);

        $employee = Employee::create($validated);

        $initialPassword = 'password';

        // Every new employee automatically gets a karyawan login account.
        $account = UserAccount::firstOrCreate(
            ['employee_id' => $employee->id],
            [
                'username' => $this->uniqueEmployeeUsername($employee),
                'email' => $this->uniqueEmployeeEmail($employee),
                'password' => $initialPassword,
                'role' => UserAccount::ROLE_KARYAWAN,
            ]
        );

        return redirect()->route('employees.show', $employee->id)
            ->with('success', "Pegawai {$employee->name} (NIK: {$employee->username}) berhasil ditambahkan. Akun login karyawan dibuat dengan username {$account->username} ({$account->email}) dan password awal: {$initialPassword}");
    }

    /**
     * Display the specified employee profile with full dossier.
     */
    public function show(int $id): View
    {
        $canAccessActivity = (bool) auth()->user()?->canAccessActivity();

        $relations = [
            'plant',
            'division',
            'department',
            'workshopParticipants.workshop',
            'workshopEvaluations.workshop',
            'batchParticipants.batch',
        ];

        if ($canAccessActivity) {
            $relations['activityPlans'] = fn ($q) => $q->orderBy('created_at', 'desc');
        }

        $employee = Employee::with($relations)->findOrFail($id);

        // Activity metrics are only exposed to Admin/Karyawan viewers.
        $totalActivities = $canAccessActivity ? $employee->activityPlans->count() : 0;
        $completedActivities = $canAccessActivity ? $employee->activityPlans->where('status', 'completed')->count() : 0;
        $inProgressActivities = $canAccessActivity ? $employee->activityPlans->where('status', 'in_progress')->count() : 0;

        // Latest Evaluation
        $latestEvaluation = $employee->workshopEvaluations->sortByDesc('created_at')->first();

        // Spider charts (one per batch) are reserved for Admin and OMDD viewers.
        $canSeeRadar = auth()->user()->isAdmin() || auth()->user()->isOmdd();
        $radarChart = $canSeeRadar
            ? $employee->radarChartData()
            : ['labels' => [], 'datasets' => []];

        $batchRadarCharts = $canSeeRadar
            ? $employee->radarChartDataPerBatch()
            : collect();

        return view('employees.show', compact(
            'employee',
            'totalActivities',
            'completedActivities',
            'inProgressActivities',
            'latestEvaluation',
            'canAccessActivity',
            'canSeeRadar',
            'radarChart',
            'batchRadarCharts'
        ));
    }

    /**
     * Show the form for editing the specified employee.
     */
    public function edit(Request $request, int $id): View
    {
        $employee = Employee::findOrFail($id);
        $plants = Plant::orderBy('name')->get();
        $divisions = Division::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $returnTo = $request->input('return_to') === 'index' ? 'index' : 'show';
        $returnFilters = $this->extractIndexFilters($request->only(self::INDEX_FILTER_KEYS));

        return view('employees.edit', compact('employee', 'plants', 'divisions', 'departments', 'returnTo', 'returnFilters'));
    }

    /**
     * Update the specified employee in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $employee = Employee::findOrFail($id);

        $validated = $this->validateEmployeePayload($request, $employee->id);

        // Record TPS level upgrade metadata automatically when Admin promotes an employee manually.
        $oldLevel = $employee->normalizedTpsLevel();
        $newLevel = (new Employee(['current_tps_level' => $validated['current_tps_level']]))->normalizedTpsLevel();
        if ($oldLevel && $newLevel && Batch::tpsLevelOrder($newLevel) > Batch::tpsLevelOrder($oldLevel)) {
            if (empty($validated['previous_tps_level'])) {
                $validated['previous_tps_level'] = $employee->current_tps_level;
            }
            if (empty($validated['tahun_lulus_saat_ini'])) {
                $validated['tahun_lulus_saat_ini'] = (string) date('Y');
            }
        }

        $employee->update($validated);

        // Keep a login account available for every employee profile.
        UserAccount::firstOrCreate(
            ['employee_id' => $employee->id],
            [
                'username' => $this->uniqueEmployeeUsername($employee),
                'email' => $this->uniqueEmployeeEmail($employee),
                'password' => 'password',
                'role' => UserAccount::ROLE_KARYAWAN,
            ]
        );

        if ($request->input('return_to') === 'index') {
            $returnFilters = $this->extractIndexFilters(
                is_array($request->input('return_filters')) ? $request->input('return_filters') : []
            );

            return redirect()->route('employees.index', $returnFilters)
                ->with('success', "Data pegawai {$employee->name} berhasil diperbarui.");
        }

        return redirect()->route('employees.show', $employee->id)
            ->with('success', "Data pegawai {$employee->name} berhasil diperbarui.");
    }

    /**
     * Remove the specified employee from storage.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        $employee = Employee::findOrFail($id);
        $name = $employee->name;

        // Remove the employee's login account so no orphaned accounts remain.
        UserAccount::where('employee_id', $employee->id)->delete();

        $employee->delete();

        $filters = $this->extractIndexFilters($request->only(self::INDEX_FILTER_KEYS));

        return redirect()->route('employees.index', $filters)
            ->with('success', "Pegawai {$name} berhasil dihapus dari sistem.");
    }

    /**
     * Keep only allowlisted, non-empty employee index filter parameters.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private function extractIndexFilters(array $input): array
    {
        $filters = [];

        foreach (self::INDEX_FILTER_KEYS as $key) {
            if (! array_key_exists($key, $input)) {
                continue;
            }

            $value = $input[$key];
            if (is_scalar($value) && (string) $value !== '') {
                $filters[$key] = (string) $value;
            }
        }

        return $filters;
    }

    /**
     * Validate employee form payload and create new Division/Department inline when requested.
     *
     * @return array<string, mixed>
     */
    private function validateEmployeePayload(Request $request, ?int $ignoreEmployeeId = null): array
    {
        $creatingDivision = $request->input('division_id') === '__new__' || $request->filled('new_division_name');
        $creatingDepartment = $request->input('department_id') === '__new__' || $request->filled('new_department_name');

        $usernameRule = $ignoreEmployeeId !== null
            ? "required|string|max:20|unique:employees,username,{$ignoreEmployeeId}"
            : 'required|string|max:20|unique:employees,username';

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'username' => $usernameRule,
            'birth_date' => 'nullable|date',
            'position' => 'required|string|max:100',
            'plant_id' => 'required|exists:plants,id',
            'division_id' => $creatingDivision ? 'nullable' : 'required|exists:divisions,id',
            'new_division_name' => $creatingDivision ? 'required|string|max:100' : 'nullable|string|max:100',
            'department_id' => $creatingDepartment ? 'nullable' : 'required|exists:departments,id',
            'new_department_name' => $creatingDepartment ? 'required|string|max:100' : 'nullable|string|max:100',
            'current_tps_level' => 'required|string|max:20',
            'previous_tps_level' => 'nullable|string|max:20',
            'tahun_lulus_terakhir' => 'nullable|digits:4',
            'tahun_lulus_saat_ini' => 'nullable|digits:4',
            'last_activity_theme' => 'nullable|string|max:200',
            'last_activity_type' => 'nullable|string|max:50',
            'batch' => 'nullable|integer',
            'registration_year' => 'nullable|integer',
            'status' => 'required|string|in:active,inactive',
            'utilization_role' => 'nullable|string|in:'.implode(',', array_keys(Employee::UTILIZATION_ROLES)),
        ], [
            'new_division_name.required' => 'Nama divisi baru wajib diisi.',
            'new_department_name.required' => 'Nama departemen baru wajib diisi.',
        ]);

        if ($creatingDivision) {
            $validated['division_id'] = $this->resolveOrCreateReference(Division::class, (string) $validated['new_division_name']);
        }

        if ($creatingDepartment) {
            $validated['department_id'] = $this->resolveOrCreateReference(Department::class, (string) $validated['new_department_name']);
        }

        unset($validated['new_division_name'], $validated['new_department_name']);

        return $validated;
    }

    /**
     * Find an existing Division/Department (case-insensitive, normalized spaces) or create it.
     *
     * @param  class-string<Division|Department>  $model
     */
    private function resolveOrCreateReference(string $model, string $rawName): int
    {
        $clean = preg_replace('/\s+/', ' ', trim($rawName)) ?? '';
        $lookup = mb_strtolower($clean);

        foreach ($model::select(['id', 'name'])->get() as $existing) {
            $existingNorm = mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $existing->name)) ?? '');
            if ($existingNorm === $lookup) {
                return (int) $existing->id;
            }
        }

        return (int) $model::create(['name' => $clean])->id;
    }

    /**
     * Build a unique login username for an employee account using their NIK.
     */
    private function uniqueEmployeeUsername(Employee $employee): string
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $employee->username) ?? '');
        $base = $slug !== '' ? $slug : 'user';
        $username = $base;
        $suffix = 1;

        while (UserAccount::where('username', $username)->exists()) {
            $username = $base.'_'.$suffix++;
        }

        return $username;
    }

    /**
     * Build a unique login email for an employee account using their NIK.
     */
    private function uniqueEmployeeEmail(Employee $employee): string
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', (string) $employee->username) ?? '');
        $local = $slug !== '' ? $slug : 'user';
        $email = $local.'@tps.local';
        $suffix = 1;

        while (UserAccount::where('email', $email)->exists()) {
            $email = $local.'_'.$suffix++.'@tps.local';
        }

        return $email;
    }
}
