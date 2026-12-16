<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeImportController;
use App\Http\Controllers\InstrumentController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WorkUnitController;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureReportViewer;
use App\Http\Middleware\EnsureSuperAdmin;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('landing');
Route::get('/login', [AuthController::class, 'showLogin'])->middleware('guest')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:10,1']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware(['auth', EnsureActiveUser::class])->group(function () {
    Route::get('/dashboard', [AssessmentController::class, 'dashboard'])->name('dashboard');
    Route::get('/admin/history', [AssessmentController::class, 'legacyHistory'])->name('admin.history');
    Route::get('/assessments/history', [AssessmentController::class, 'history'])->name('assessment.history');
    Route::middleware(EnsureReportViewer::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/visualizations', [AssessmentController::class, 'adminPage'])->name('visualizations');
        Route::get('/summary', [AssessmentController::class, 'adminPage'])->name('summary');
        Route::get('/reports', [AssessmentController::class, 'adminPage'])->name('reports');
        Route::get('/summary/export', [AssessmentController::class, 'export'])->name('summary.export');
    });
    Route::middleware(EnsureAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring');
        Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity');

        // Admin OPD mengelola data unitnya sendiri; Super Admin mengelola semua unit.
        // Pembatasan unit dilakukan di controller melalui OpdScope.
        Route::get('/employees/import', [EmployeeImportController::class, 'index'])->name('employees.import');
        Route::get('/employees/template', [EmployeeImportController::class, 'template'])->name('employees.template');
        Route::post('/employees/import/preview', [EmployeeImportController::class, 'preview'])->name('employees.preview');
        Route::post('/employees/import/confirm', [EmployeeImportController::class, 'confirm'])->name('employees.confirm');
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::get('/employees/{user}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{user}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::get('/units', [WorkUnitController::class, 'index'])->name('units.index');
        Route::post('/units/{unit}/departments', [WorkUnitController::class, 'department'])->name('units.department');
        Route::get('/instruments', [InstrumentController::class, 'index'])->name('instruments.index');
        Route::get('/instruments/create', [InstrumentController::class, 'create'])->name('instruments.create');
        Route::post('/instruments', [InstrumentController::class, 'store'])->name('instruments.store');
        Route::get('/instruments/versions/{version}/edit', [InstrumentController::class, 'edit'])->name('instruments.edit');
        Route::put('/instruments/versions/{version}', [InstrumentController::class, 'update'])->name('instruments.update');
        Route::post('/instruments/versions/{version}/publish', [InstrumentController::class, 'publish'])->name('instruments.publish');
        Route::post('/instruments/versions/{version}/clone', [InstrumentController::class, 'clone'])->name('instruments.clone');
        Route::post('/instruments/versions/{version}/retire', [InstrumentController::class, 'retire'])->name('instruments.retire');
        Route::patch('/instruments/{instrument}/status', [InstrumentController::class, 'status'])->name('instruments.status');
        Route::get('/periods', [PeriodController::class, 'index'])->name('periods.index');
        Route::get('/periods/create', [PeriodController::class, 'create'])->name('periods.create');
        Route::post('/periods', [PeriodController::class, 'store'])->name('periods.store');
        Route::get('/periods/{period}/edit', [PeriodController::class, 'edit'])->name('periods.edit');
        Route::put('/periods/{period}', [PeriodController::class, 'update'])->name('periods.update');
        Route::patch('/periods/{period}/status', [PeriodController::class, 'transition'])->name('periods.transition');
        Route::post('/monitoring/{period}/remind', [MonitoringController::class, 'remind'])->name('monitoring.remind');
    });
    Route::middleware(EnsureSuperAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/units/create', [WorkUnitController::class, 'create'])->name('units.create');
        Route::post('/units', [WorkUnitController::class, 'store'])->name('units.store');
        Route::get('/units/{unit}/edit', [WorkUnitController::class, 'edit'])->name('units.edit');
        Route::put('/units/{unit}', [WorkUnitController::class, 'update'])->name('units.update');
    });
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/account', [ProfileController::class, 'updateAccount'])->middleware('throttle:6,1')->name('profile.account');
    Route::get('/employees/{user}/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/employees/{user}/photo', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::get('/organization/logo/{unit?}', [OrganizationController::class, 'logo'])->name('organization.logo');
    Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessment.index');
    Route::get('/assessment/{target}',[AssessmentController::class, 'create'])->name('assessment.create');
    Route::post('/assessment/{target}',[AssessmentController::class, 'store'])->name('assessment.store');
});
