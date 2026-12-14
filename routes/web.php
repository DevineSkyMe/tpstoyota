<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ActivityProgressController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\BatchParticipantController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeImportController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\KaizenSavingController;
use App\Http\Controllers\MaterialGradeController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TpsMappingController;
use App\Http\Controllers\TpsTierController;
use App\Http\Controllers\WorkshopController;
use App\Http\Controllers\WorkshopMaterialController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — TPS-G Portal
|--------------------------------------------------------------------------
| Login is required. Every route group below is limited to the role that
| owns the corresponding stage of the TPS Key Person lifecycle.
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'password.fresh'])->group(function () {
    // 1. Dashboard & global search
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search', [SearchController::class, 'index'])->name('search');

    // 2. Personal profile & account settings (Karyawan views their own dossier here; password change lives in Settings)
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/settings', [ProfileController::class, 'settings'])->name('settings');
    Route::put('/settings/password', [ProfileController::class, 'updatePassword'])->name('settings.password');

    // 3. Activity: Admin/Karyawan only. OMDD has no Activity menu or access.
    Route::middleware('role:admin,karyawan')->group(function () {
        Route::get('/activity', [ActivityController::class, 'index'])->name('activity');
        Route::get('/activity/create', [ActivityController::class, 'create'])->name('activity.create');
        Route::post('/activity', [ActivityController::class, 'store'])->name('activity.store');
        Route::get('/activity/{id}', [ActivityController::class, 'show'])->name('activity.show');
    });

    // Activity progress: the owner (Karyawan) submits updates; Admin ACCs + gives feedback.
    Route::post('/activity/{id}/progress', [ActivityProgressController::class, 'store'])
        ->middleware('role:karyawan,admin')->name('activity.progress.store');

    Route::patch('/activity/{id}/progress/{progressId}/review', [ActivityProgressController::class, 'review'])
        ->middleware('role:admin')->name('activity.progress.review');

    Route::post('/activity/{id}/followup', [ActivityController::class, 'storeFollowup'])
        ->middleware('role:admin')->name('activity.followup.store');

    // Kaizen Saving: Karyawan/Admin submits saving realization; Admin verifies (ACC/Revision).
    Route::post('/activity/{id}/saving', [KaizenSavingController::class, 'upsert'])
        ->middleware('role:karyawan,admin')->name('activity.saving.upsert');

    Route::patch('/activity/{id}/saving/verify', [KaizenSavingController::class, 'verify'])
        ->middleware('role:admin')->name('activity.saving.verify');

    Route::middleware('role:admin')->group(function () {
        Route::get('/activity/{id}/edit', [ActivityController::class, 'edit'])->name('activity.edit');
        Route::put('/activity/{id}', [ActivityController::class, 'update'])->name('activity.update');
        Route::delete('/activity/{id}', [ActivityController::class, 'destroy'])->name('activity.destroy');
    });

    // 4. Employee directory: Admin CRUD, other staff read-only.
    //    Static "create" route MUST be registered before the "{id}" wildcard.
    Route::middleware('role:admin')->group(function () {
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    });

    // 4b. Bulk import from the HRD Excel workbook (Admin only).
    //     Registered before the "{id}" wildcard so "/employees/import" resolves here.
    Route::middleware('role:admin')->group(function () {
        Route::get('/employees/import', [EmployeeImportController::class, 'create'])->name('employees.import');
        Route::post('/employees/import', [EmployeeImportController::class, 'store'])->name('employees.import.store');
    });

    Route::middleware('role:admin,omdd')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/{id}', [EmployeeController::class, 'show'])->name('employees.show');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/employees/{id}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{id}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('/employees/{id}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
    });

    // 5. Batches: only OMDD owns the top level of the development program.
    //    Admin can view batches but cannot create or change them.
    //    Static "create" route MUST be registered before the "{batch}" wildcard.
    Route::middleware('role:omdd')->group(function () {
        Route::get('/batches/create', [BatchController::class, 'create'])->name('batches.create');
        Route::post('/batches', [BatchController::class, 'store'])->name('batches.store');
        Route::get('/batches/{batch}/edit', [BatchController::class, 'edit'])->name('batches.edit');
        Route::put('/batches/{batch}', [BatchController::class, 'update'])->name('batches.update');
        Route::delete('/batches/{batch}', [BatchController::class, 'destroy'])->name('batches.destroy');

        // Batch roster: OMDD manages participants once for the whole batch.
        Route::post('/batches/{batch}/participants', [BatchParticipantController::class, 'store'])
            ->name('batches.participants.store');
        Route::patch('/batches/{batch}/participants/{participant}/decision', [BatchParticipantController::class, 'decide'])
            ->name('batches.participants.decide');
        Route::delete('/batches/{batch}/participants/{participant}', [BatchParticipantController::class, 'destroy'])
            ->name('batches.participants.destroy');
    });

    // Admin and OMDD can view batches; only OMDD can change them or their roster.
    Route::middleware('role:admin,omdd')->group(function () {
        Route::get('/batches', [BatchController::class, 'index'])->name('batches.index');
        Route::get('/batches/{batch}', [BatchController::class, 'show'])->name('batches.show');
    });

    // 6. Workshop: participants browse; OMDD owns workshop writes and curriculum;
    //    Admin is read-only. Static "create" route MUST come first.
    Route::middleware('role:omdd')->group(function () {
        Route::get('/workshops/create', [WorkshopController::class, 'create'])->name('workshops.create');
        Route::post('/workshops', [WorkshopController::class, 'store'])->name('workshops.store');
    });

    Route::middleware('role:admin,karyawan,omdd')->group(function () {
        Route::get('/workshops', [WorkshopController::class, 'index'])->name('workshops.index');
        Route::get('/workshops/{workshop}', [WorkshopController::class, 'show'])->name('workshops.show');
    });

    // Weekly attendance evidence: Karyawan submits, Admin/OMDD reviews.
    Route::post('/workshops/{workshop}/evidence', [EvidenceController::class, 'store'])
        ->middleware('role:karyawan')->name('workshops.evidence.store');

    Route::patch('/workshops/{workshop}/evidence/{evidence}/review', [EvidenceController::class, 'review'])
        ->middleware('role:admin,omdd')->name('workshops.evidence.review');

    Route::middleware('role:omdd')->group(function () {
        Route::get('/workshops/{workshop}/edit', [WorkshopController::class, 'edit'])->name('workshops.edit');
        Route::put('/workshops/{workshop}', [WorkshopController::class, 'update'])->name('workshops.update');
        Route::delete('/workshops/{workshop}', [WorkshopController::class, 'destroy'])->name('workshops.destroy');
    });

    // Peserta workshop sepenuhnya berasal dari roster batch; tidak ada aksi
    // tambah/konfirmasi/hapus peserta di level workshop.

    // 7. Materials: OMDD manages the curriculum of each workshop.
    Route::middleware('role:omdd')->group(function () {
        Route::post('/workshops/{workshop}/materials/package', [WorkshopMaterialController::class, 'applyPackage'])->name('workshop-materials.apply-package');
        Route::get('/workshops/{workshop}/materials/create', [WorkshopMaterialController::class, 'create'])->name('workshop-materials.create');
        Route::post('/workshops/{workshop}/materials', [WorkshopMaterialController::class, 'store'])->name('workshop-materials.store');
        Route::get('/workshops/{workshop}/materials/{material}/edit', [WorkshopMaterialController::class, 'edit'])->name('workshop-materials.edit');
        Route::put('/workshops/{workshop}/materials/{material}', [WorkshopMaterialController::class, 'update'])->name('workshop-materials.update');
        Route::delete('/workshops/{workshop}/materials/{material}', [WorkshopMaterialController::class, 'destroy'])->name('workshop-materials.destroy');
    });

    Route::middleware('role:admin,omdd')->group(function () {
        Route::get('/workshops/{workshop}/materials', [WorkshopMaterialController::class, 'index'])->name('workshop-materials.index');
        Route::get('/workshops/{workshop}/materials/{material}', [WorkshopMaterialController::class, 'show'])->name('workshop-materials.show');
    });

    // 8. Grades: OMDD is the only author of material scores; Admin is read-only.
    Route::middleware('role:omdd')->group(function () {
        Route::post('/workshops/{workshop}/grades/bulk', [MaterialGradeController::class, 'bulkSave'])->name('material-grades.bulk-save');
        Route::get('/workshops/{workshop}/materials/{material}/grades/create', [MaterialGradeController::class, 'create'])->name('material-grades.create');
        Route::post('/workshops/{workshop}/materials/{material}/grades', [MaterialGradeController::class, 'store'])->name('material-grades.store');
        Route::get('/workshops/{workshop}/materials/{material}/grades/{grade}/edit', [MaterialGradeController::class, 'edit'])->name('material-grades.edit');
        Route::put('/workshops/{workshop}/materials/{material}/grades/{grade}', [MaterialGradeController::class, 'update'])->name('material-grades.update');
        Route::delete('/workshops/{workshop}/materials/{material}/grades/{grade}', [MaterialGradeController::class, 'destroy'])->name('material-grades.destroy');
    });

    // 10. OMDD evaluation workspace; Admin can review and correct the scores.
    Route::middleware('role:omdd,admin')->group(function () {
        Route::get('/evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
        Route::get('/evaluations/{participant}', [EvaluationController::class, 'show'])->name('evaluations.show');
        Route::post('/evaluations/{participant}', [EvaluationController::class, 'store'])->name('evaluations.store');
    });

    // 11. Reports: Admin generates, sends, and reviews.
    Route::middleware('role:admin')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/activity', [ReportController::class, 'activity'])->name('reports.activity');
        Route::get('/reports/activity/export', [ReportController::class, 'exportActivity'])->name('reports.activity.export');
        Route::get('/reports/activity/excel', [ReportController::class, 'exportActivityExcel'])->name('reports.activity.excel');
        Route::get('/reports/activity/pdf', [ReportController::class, 'exportActivityPdf'])->name('reports.activity.pdf');
        Route::get('/reports/workshop/{workshop}', [ReportController::class, 'workshop'])->name('reports.workshop');
        Route::get('/reports/batch/{batch}', [ReportController::class, 'batch'])->name('reports.batch');
        Route::get('/reports/batch/{batch}/export', [ReportController::class, 'exportBatch'])->name('reports.batch.export');
        Route::get('/reports/batch/{batch}/excel', [ReportController::class, 'exportBatchExcel'])->name('reports.batch.excel');
        Route::get('/reports/batch/{batch}/pdf', [ReportController::class, 'exportBatchPdf'])->name('reports.batch.pdf');
    });

    Route::middleware('role:admin')->group(function () {
        Route::post('/reports/workshop/{workshop}/generate', [ReportController::class, 'generate'])->name('reports.workshop.generate');
        Route::post('/reports/workshop/{workshop}/send', [ReportController::class, 'send'])->name('reports.workshop.send');
        Route::post('/reports/activity/send', [ReportController::class, 'sendActivity'])->name('reports.activity.send');
        Route::post('/reports/batch/{batch}/send', [ReportController::class, 'sendBatch'])->name('reports.batch.send');
    });

    // 12. Internal messaging / report inbox.
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{message}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages', [MessageController::class, 'store'])
        ->middleware('role:admin,omdd')->name('messages.store');

    // 13. TPS tier directories & analytics.
    Route::middleware('role:admin,omdd')->group(function () {
        Route::prefix('tps')->name('tps.')->group(function () {
            Route::get('/kp4', [TpsTierController::class, 'kp4'])->name('kp4');
            Route::get('/kp3', [TpsTierController::class, 'kp3'])->name('kp3');
            Route::get('/advance', [TpsTierController::class, 'advance'])->name('advance');
        });

        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
        Route::get('/analytics/members', [AnalyticsController::class, 'members'])->name('analytics.members');

        // Mapping of TPS Key Person Utilization (All Shop) — live view + native PPTX & 16:9 PDF export.
        Route::get('/tps-mapping', [TpsMappingController::class, 'index'])->name('tps-mapping.index');
        Route::get('/tps-mapping/utilization-members', [TpsMappingController::class, 'utilizationMembers'])->name('tps-mapping.utilization.members');
        Route::get('/tps-mapping/pptx', [TpsMappingController::class, 'exportPptx'])->name('tps-mapping.pptx');
        Route::get('/tps-mapping/pdf', [TpsMappingController::class, 'exportPdf'])->name('tps-mapping.pdf');
    });

    // TPS KP 3 & KP 4 yearly targets & utilization role assignment: Admin only.
    Route::middleware('role:admin')->group(function () {
        Route::prefix('tps')->name('tps.')->group(function () {
            Route::post('/kp4/targets', [TpsTierController::class, 'saveKp4Targets'])->name('kp4.targets.save');
            Route::post('/kp3/targets', [TpsTierController::class, 'saveKp3Targets'])->name('kp3.targets.save');
        });
        Route::patch('/tps-mapping/utilization-role/{employee}', [TpsMappingController::class, 'updateUtilizationRole'])
            ->name('tps-mapping.utilization.role');
    });
});
