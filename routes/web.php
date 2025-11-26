<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'login'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/register', [App\Http\Controllers\RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [App\Http\Controllers\RegisterController::class, 'register']);

Route::get('/forgot-password', [App\Http\Controllers\ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [App\Http\Controllers\ForgotPasswordController::class, 'submitResetRequest'])->name('password.request.submit');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api/dashboard/data', [DashboardController::class, 'getData'])->name('dashboard.data');
    
    // Import routes (CSO only)
    Route::middleware(['auth'])->group(function () {
        Route::get('/import', [ImportController::class, 'index'])->name('import');
        Route::post('/import', [ImportController::class, 'store'])->name('import.store');
    });
    
    // Update row API (CSO only)
    Route::post('/api/update-row', [App\Http\Controllers\UpdateRowController::class, 'update'])->name('api.update-row');
    Route::post('/api/add-row', [App\Http\Controllers\AddRowController::class, 'store'])->name('api.add-row');
    
    // User Approval (CSO only)
    Route::get('/user-approval', [App\Http\Controllers\UserApprovalController::class, 'index'])->name('user.approval');
    Route::post('/user-approval/approve/{id}', [App\Http\Controllers\UserApprovalController::class, 'approve'])->name('user.approve');
    Route::post('/user-approval/reject/{id}', [App\Http\Controllers\UserApprovalController::class, 'reject'])->name('user.reject');
    Route::post('/user-approval/{id}/division', [App\Http\Controllers\UserApprovalController::class, 'updateDivision'])->name('user.update-division');
    Route::post('/user-approval/{id}/toggle-status', [App\Http\Controllers\UserApprovalController::class, 'toggleStatus'])->name('user.toggle-status');
    Route::post('/user-approval/{id}/reset/approve', [App\Http\Controllers\UserApprovalController::class, 'approveReset'])->name('user.reset-approve');
    Route::post('/user-approval/{id}/reset/reject', [App\Http\Controllers\UserApprovalController::class, 'rejectReset'])->name('user.reset-reject');
    
    // Change Password
    Route::get('/profile/password', [App\Http\Controllers\ProfileController::class, 'showChangePasswordForm'])->name('profile.password');
    Route::post('/profile/password', [App\Http\Controllers\ProfileController::class, 'changePassword'])->name('profile.password.update');
});
