<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DemoReportController;
use App\Http\Controllers\DemoRoundController;
use App\Http\Controllers\DemoPatientController;
use App\Http\Controllers\WalkingDashboardController;
use App\Support\DemoReports;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/', function (DemoReports $reports) {
        return view('demo', ['patients' => $reports->patients()->where('active', true)]);
    })->name('demo');

    Route::post('/demo-rounds', [DemoRoundController::class, 'store'])->name('demo-rounds.store');
    Route::get('/walking', [WalkingDashboardController::class, 'index'])->name('walking.index');
    Route::post('/walking/simulate', [WalkingDashboardController::class, 'simulate'])->name('walking.simulate');
    Route::get('/reports', [DemoReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{patient}', [DemoReportController::class, 'show'])->name('reports.show');
    Route::get('/patients', [DemoPatientController::class, 'index'])->name('patients.index');
    Route::get('/patients/create', [DemoPatientController::class, 'create'])->name('patients.create');
    Route::post('/patients', [DemoPatientController::class, 'store'])->name('patients.store');
    Route::get('/patients/{id}/edit', [DemoPatientController::class, 'edit'])->name('patients.edit');
    Route::put('/patients/{id}', [DemoPatientController::class, 'update'])->name('patients.update');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
    });
});
