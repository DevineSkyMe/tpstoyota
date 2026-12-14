<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Support\WeakPasswords;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the signed-in account profile. Karyawan see their full employee dossier.
     */
    public function show(Request $request): View
    {
        $user = $request->user();
        $canAccessActivity = (bool) $user->canAccessActivity();

        $employee = $user->employee;

        if ($employee) {
            $relations = [
                'plant',
                'division',
                'department',
                'workshopParticipants.workshop',
                'workshopParticipants.evaluation',
                'workshopEvaluations.workshop',
            ];

            if ($canAccessActivity) {
                $relations['activityPlans'] = fn ($q) => $q->latest();
            }

            $employee->load($relations);
        }

        $activities = $canAccessActivity ? ($employee?->activityPlans ?? collect()) : collect();
        $participants = $employee?->workshopParticipants ?? collect();
        $evaluations = $employee?->workshopEvaluations ?? collect();
        $latestEvaluation = $evaluations->sortByDesc('evaluated_at')->first();

        $stats = [
            'activities' => $activities->count(),
            'completed' => $activities->where('status', 'completed')->count(),
            'workshops' => $participants->count(),
            'passed' => $evaluations->filter(fn ($evaluation) => $evaluation->isPassed())->count(),
        ];

        $unreadMessages = Message::where('receiver_id', $user->id)->where('is_read', false)->count();

        // The radar chart is reserved for Admin and OMDD; Karyawan never sees it.
        $canSeeRadar = auth()->user()->isAdmin() || auth()->user()->isOmdd();
        $radarChart = $canSeeRadar && $employee
            ? $employee->radarChartData()
            : ['labels' => [], 'datasets' => []];

        return view('profile.show', compact(
            'user',
            'employee',
            'activities',
            'participants',
            'evaluations',
            'latestEvaluation',
            'stats',
            'unreadMessages',
            'canAccessActivity',
            'canSeeRadar',
            'radarChart'
        ));
    }

    /**
     * Show the account settings page (password change, account info, and display preferences).
     */
    public function settings(Request $request): View
    {
        $user = $request->user()->load(['employee.plant', 'employee.department']);

        return view('settings.index', compact('user'));
    }

    /**
     * Change the signed-in account password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'bail',
                'required',
                'string',
                'min:8',
                'max:72',
                'confirmed',
                'different:current_password',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (WeakPasswords::isCommon((string) $value)) {
                        $fail('Password baru terlalu umum atau mudah ditebak. Gunakan kombinasi huruf dan angka yang lebih kuat.');
                    }
                },
            ],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.max' => 'Password baru maksimal 72 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        if (! Hash::check($validated['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $request->user()->update(['password' => $validated['password']]);
        $request->session()->forget('must_change_password');

        return back()->with('success', 'Password berhasil diperbarui.');
    }
}
