<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AssessmentController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [AssessmentController::class, 'dashboard'])->name('dashboard');
    Route::get('/assessment/{target}', [AssessmentController::class, 'create'])->name('assessment.create');
    Route::post('/assessment/{target}', [AssessmentController::class, 'store'])->name('assessment.store');
});
