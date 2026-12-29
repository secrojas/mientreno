<?php

use App\Http\Controllers\Auth\v1\LoginController;
use App\Http\Controllers\Auth\v1\RegisterController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Landing page (v3: entrenamientos + salud + zapatillas)
Route::get('/', function () {
    return view('welcome');
})->name('welcome');

// Previous landing versions were removed; keep old URLs working
Route::permanentRedirect('/v1', '/');
Route::permanentRedirect('/v2', '/');
Route::permanentRedirect('/v3', '/');

// Authentication routes (no business required)
Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// ============================================================================
// RUTAS PARA USUARIOS INDIVIDUALES (sin business)
// ============================================================================
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Workouts resource
    Route::resource('workouts', \App\Http\Controllers\WorkoutController::class);

    // Workout status actions
    Route::get('/workouts/{workout}/mark-completed', [\App\Http\Controllers\WorkoutController::class, 'showMarkCompleted'])->name('workouts.mark-completed');
    Route::post('/workouts/{workout}/mark-completed', [\App\Http\Controllers\WorkoutController::class, 'markCompleted']);
    Route::post('/workouts/{workout}/mark-skipped', [\App\Http\Controllers\WorkoutController::class, 'markSkipped'])->name('workouts.mark-skipped');

    Route::get('/metas', [\App\Http\Controllers\MetasController::class, 'index'])->name('metas.index');
    Route::get('/races', [\App\Http\Controllers\MetasController::class, 'redirect'])->name('races.index');
    Route::get('/goals', [\App\Http\Controllers\MetasController::class, 'redirect'])->name('goals.index');
    Route::resource('races', \App\Http\Controllers\RaceController::class)->except(['index', 'show']);
    Route::resource('goals', \App\Http\Controllers\GoalController::class)->except(['index', 'show']);

    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ReportController::class, 'index'])->name('index');
        Route::get('/weekly', [\App\Http\Controllers\ReportController::class, 'weekly'])->name('weekly');
        Route::get('/weekly/{year}/{week}', [\App\Http\Controllers\ReportController::class, 'weekly'])->name('weekly.period');
        Route::get('/weekly/{year}/{week}/pdf', [\App\Http\Controllers\ReportController::class, 'exportWeeklyPDF'])->name('weekly.pdf');
        Route::post('/weekly/{year}/{week}/share', [\App\Http\Controllers\ReportController::class, 'shareWeekly'])->name('weekly.share');
        Route::get('/monthly', [\App\Http\Controllers\ReportController::class, 'monthly'])->name('monthly');
        Route::get('/monthly/{year}/{month}', [\App\Http\Controllers\ReportController::class, 'monthly'])->name('monthly.period');
        Route::get('/monthly/{year}/{month}/pdf', [\App\Http\Controllers\ReportController::class, 'exportMonthlyPDF'])->name('monthly.pdf');
        Route::post('/monthly/{year}/{month}/share', [\App\Http\Controllers\ReportController::class, 'shareMonthly'])->name('monthly.share');
    });

    // Shoes
    Route::prefix('zapatillas')->name('shoes.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ShoeController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\ShoeController::class, 'store'])->name('store');
        Route::put('/{shoe}', [\App\Http\Controllers\ShoeController::class, 'update'])->name('update');
        Route::delete('/{shoe}', [\App\Http\Controllers\ShoeController::class, 'destroy'])->name('destroy');
        Route::patch('/{shoe}/predeterminada', [\App\Http\Controllers\ShoeController::class, 'makeDefault'])->name('default');
        Route::patch('/{shoe}/retirar', [\App\Http\Controllers\ShoeController::class, 'toggleRetired'])->name('retire');
        Route::get('/{shoe}/foto', [\App\Http\Controllers\ShoeController::class, 'photo'])->name('photo');
    });

    // Medical records
    Route::prefix('salud')->name('medical.')->group(function () {
        Route::get('/', [\App\Http\Controllers\MedicalController::class, 'index'])->name('index');
        Route::get('/reporte', [\App\Http\Controllers\MedicalController::class, 'report'])->name('report');
        Route::get('/reporte/pdf', [\App\Http\Controllers\MedicalController::class, 'exportReportPDF'])->name('report.pdf');
        Route::post('/reporte/share', [\App\Http\Controllers\MedicalController::class, 'shareReport'])->name('report.share');
        Route::prefix('documentos')->name('documents.')->group(function () {
            Route::post('/', [\App\Http\Controllers\MedicalController::class, 'store'])->name('store');
            Route::put('/{document}', [\App\Http\Controllers\MedicalController::class, 'update'])->name('update');
            Route::get('/{document}/descargar', [\App\Http\Controllers\MedicalController::class, 'download'])->name('download');
            Route::get('/{document}/preview', [\App\Http\Controllers\MedicalController::class, 'preview'])->name('preview');
            Route::delete('/{document}', [\App\Http\Controllers\MedicalController::class, 'destroy'])->name('destroy');
        });
        Route::prefix('medicos')->name('doctors.')->group(function () {
            Route::get('/', [\App\Http\Controllers\DoctorController::class, 'index'])->name('index');
            Route::get('/{doctor}', [\App\Http\Controllers\DoctorController::class, 'show'])->name('show');
            Route::post('/{doctor}/lugares', [\App\Http\Controllers\DoctorLocationController::class, 'store'])->name('locations.store');
            Route::put('/lugares/{location}', [\App\Http\Controllers\DoctorLocationController::class, 'update'])->name('locations.update');
            Route::delete('/lugares/{location}', [\App\Http\Controllers\DoctorLocationController::class, 'destroy'])->name('locations.destroy');
            Route::post('/', [\App\Http\Controllers\DoctorController::class, 'store'])->name('store');
            Route::put('/{doctor}', [\App\Http\Controllers\DoctorController::class, 'update'])->name('update');
            Route::delete('/{doctor}', [\App\Http\Controllers\DoctorController::class, 'destroy'])->name('destroy');
        });
        Route::prefix('ordenes')->name('orders.')->group(function () {
            Route::get('/', [\App\Http\Controllers\MedicalOrderController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\MedicalOrderController::class, 'store'])->name('store');
            Route::put('/{order}', [\App\Http\Controllers\MedicalOrderController::class, 'update'])->name('update');
            Route::get('/{order}/descargar', [\App\Http\Controllers\MedicalOrderController::class, 'download'])->name('download');
            Route::get('/{order}/preview', [\App\Http\Controllers\MedicalOrderController::class, 'preview'])->name('preview');
            Route::delete('/{order}', [\App\Http\Controllers\MedicalOrderController::class, 'destroy'])->name('destroy');
        });
        Route::prefix('turnos')->name('appointments.')->group(function () {
            Route::get('/', [\App\Http\Controllers\MedicalAppointmentController::class, 'index'])->name('index');
            Route::post('/', [\App\Http\Controllers\MedicalAppointmentController::class, 'store'])->name('store');
            Route::put('/{appointment}', [\App\Http\Controllers\MedicalAppointmentController::class, 'update'])->name('update');
            Route::delete('/{appointment}', [\App\Http\Controllers\MedicalAppointmentController::class, 'destroy'])->name('destroy');
            Route::get('/{appointment}/preparar', [\App\Http\Controllers\MedicalConsultationController::class, 'edit'])->name('prepare');
            Route::put('/{appointment}/preparar', [\App\Http\Controllers\MedicalConsultationController::class, 'update'])->name('prepare.update');
            Route::get('/{appointment}/calendario', [\App\Http\Controllers\MedicalAppointmentController::class, 'calendar'])->name('calendar');
            Route::post('/{appointment}/indicaciones', [\App\Http\Controllers\MedicalAppointmentTaskController::class, 'store'])->name('tasks.store');
            Route::patch('/indicaciones/{task}', [\App\Http\Controllers\MedicalAppointmentTaskController::class, 'toggle'])->name('tasks.toggle');
            Route::delete('/indicaciones/{task}', [\App\Http\Controllers\MedicalAppointmentTaskController::class, 'destroy'])->name('tasks.destroy');
        });
        Route::prefix('grupos')->name('groups.')->group(function () {
            Route::post('/', [\App\Http\Controllers\MedicalDocumentGroupController::class, 'store'])->name('store');
            Route::post('/{group}/share', [\App\Http\Controllers\MedicalDocumentGroupController::class, 'share'])->name('share');
            Route::get('/{group}/zip', [\App\Http\Controllers\MedicalDocumentGroupController::class, 'downloadZip'])->name('zip');
            Route::delete('/{group}', [\App\Http\Controllers\MedicalDocumentGroupController::class, 'destroy'])->name('destroy');
        });
    });

    // Coach routes (sin prefijo business, para creación de business)
    Route::prefix('coach')->name('coach.')->middleware('coach')->group(function () {
        Route::get('/business/create', [\App\Http\Controllers\Coach\BusinessController::class, 'create'])->name('business.create');
        Route::post('/business', [\App\Http\Controllers\Coach\BusinessController::class, 'store'])->name('business.store');
    });
});

// ============================================================================
// RUTAS MULTI-TENANT (con prefijo /{business})
// ============================================================================
Route::prefix('{business}')->name('business.')->middleware(['auth', 'business.context'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Workouts
    Route::resource('workouts', \App\Http\Controllers\WorkoutController::class);
    Route::get('/workouts/{workout}/mark-completed', [\App\Http\Controllers\WorkoutController::class, 'showMarkCompleted'])->name('workouts.mark-completed');
    Route::post('/workouts/{workout}/mark-completed', [\App\Http\Controllers\WorkoutController::class, 'markCompleted']);
    Route::post('/workouts/{workout}/mark-skipped', [\App\Http\Controllers\WorkoutController::class, 'markSkipped'])->name('workouts.mark-skipped');

    Route::get('/metas', [\App\Http\Controllers\MetasController::class, 'index'])->name('metas.index');
    Route::get('/races', [\App\Http\Controllers\MetasController::class, 'redirect'])->name('races.index');
    Route::get('/goals', [\App\Http\Controllers\MetasController::class, 'redirect'])->name('goals.index');
    Route::resource('races', \App\Http\Controllers\RaceController::class)->except(['index', 'show']);
    Route::resource('goals', \App\Http\Controllers\GoalController::class)->except(['index', 'show']);

    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ReportController::class, 'index'])->name('index');
        Route::get('/weekly', [\App\Http\Controllers\ReportController::class, 'weekly'])->name('weekly');
        Route::get('/weekly/{year}/{week}', [\App\Http\Controllers\ReportController::class, 'weekly'])->name('weekly.period');
        Route::get('/weekly/{year}/{week}/pdf', [\App\Http\Controllers\ReportController::class, 'exportWeeklyPDF'])->name('weekly.pdf');
        Route::post('/weekly/{year}/{week}/share', [\App\Http\Controllers\ReportController::class, 'shareWeekly'])->name('weekly.share');
        Route::get('/monthly', [\App\Http\Controllers\ReportController::class, 'monthly'])->name('monthly');
        Route::get('/monthly/{year}/{month}', [\App\Http\Controllers\ReportController::class, 'monthly'])->name('monthly.period');
        Route::get('/monthly/{year}/{month}/pdf', [\App\Http\Controllers\ReportController::class, 'exportMonthlyPDF'])->name('monthly.pdf');
        Route::post('/monthly/{year}/{month}/share', [\App\Http\Controllers\ReportController::class, 'shareMonthly'])->name('monthly.share');
    });

    // Coach routes (con prefijo business)
    Route::prefix('coach')->name('coach.')->middleware('coach')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Coach\DashboardController::class, 'index'])->name('dashboard');

        // Business management (el business ya viene del prefijo del grupo principal)
        Route::get('/business', [\App\Http\Controllers\Coach\BusinessController::class, 'show'])->name('business.show');
        Route::get('/business/edit', [\App\Http\Controllers\Coach\BusinessController::class, 'edit'])->name('business.edit');
        Route::put('/business', [\App\Http\Controllers\Coach\BusinessController::class, 'update'])->name('business.update');
        Route::delete('/business', [\App\Http\Controllers\Coach\BusinessController::class, 'destroy'])->name('business.destroy');

        // Training Groups
        Route::resource('groups', \App\Http\Controllers\Coach\TrainingGroupController::class);
        Route::post('/groups/{group}/members', [\App\Http\Controllers\Coach\TrainingGroupController::class, 'addMember'])->name('groups.addMember');
        Route::delete('/groups/{group}/members/{user}', [\App\Http\Controllers\Coach\TrainingGroupController::class, 'removeMember'])->name('groups.removeMember');

        // Subscriptions
        Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Coach\SubscriptionController::class, 'index'])->name('index');
            Route::get('/plans', [\App\Http\Controllers\Coach\SubscriptionController::class, 'plans'])->name('plans');
            Route::post('/subscribe', [\App\Http\Controllers\Coach\SubscriptionController::class, 'subscribe'])->name('subscribe');
            Route::post('/cancel', [\App\Http\Controllers\Coach\SubscriptionController::class, 'cancel'])->name('cancel');
        });
    });
});

// Public shared report (no auth required)
Route::get('/share/{token}', [\App\Http\Controllers\ReportController::class, 'showShared'])->name('reports.shared');
Route::get('/share/{token}/zip', [\App\Http\Controllers\MedicalDocumentGroupController::class, 'downloadSharedZip'])->name('medical.groups.shared-zip');
Route::get('/share/{token}/documento/{document}', [\App\Http\Controllers\MedicalDocumentGroupController::class, 'previewSharedDocument'])->name('medical.groups.shared-document-preview');

// Deploy webhook (no auth required, uses token)
Route::post('/deploy/webhook', [\App\Http\Controllers\DeployController::class, 'deploy'])->name('deploy.webhook');
Route::get('/deploy/ping', [\App\Http\Controllers\DeployController::class, 'ping'])->name('deploy.ping');

require __DIR__.'/auth.php';
