<?php

use App\Http\Controllers\AdminMemberController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SaleReceiptController;
use App\Http\Controllers\SiteAdministrationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PaymentExportController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Livewire\AdminAttendance;
use App\Livewire\AdminCrm;
use App\Livewire\AdminInventory;
use App\Livewire\AdminRegister;
use App\Livewire\AdminMembers;
use App\Livewire\AdminPayments;
use App\Livewire\AdminReports;
use App\Livewire\MemberAttendance;
use App\Livewire\MemberJournal;
use App\Livewire\MemberNutrition;
use App\Livewire\MemberProfile;
use App\Livewire\MemberWorkouts;
use Illuminate\Support\Facades\Route;

Route::get('/', static fn () => redirect()->route('dashboard'));

Route::get('/brand/logo', [SiteAdministrationController::class, 'logo'])->name('site.logo');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware(['auth', EnsureAccountIsActive::class, 'auth.session'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/attendance', MemberAttendance::class)->name('attendance');
    Route::get('/profile', MemberProfile::class)->name('profile');
    Route::put('/profile/password', [PasswordController::class, 'update'])->name('profile.password');
    Route::get('/workouts', MemberWorkouts::class)->name('workouts');
    Route::get('/journal', MemberJournal::class)->name('journal');
    Route::get('/nutrition', MemberNutrition::class)->name('nutrition');
    Route::prefix('admin')->name('admin.')->middleware('can:access-admin')->group(function (): void {
        Route::get('/attendance', AdminAttendance::class)->name('attendance');
        Route::get('/pos', AdminRegister::class)->name('pos');
        Route::get('/pos/inventory', AdminInventory::class)->name('pos.inventory');
        Route::get('/pos/sales/{sale}', SaleReceiptController::class)->name('pos.receipt');
        Route::get('/crm', AdminCrm::class)->name('crm');
        Route::get('/site', [SiteAdministrationController::class, 'edit'])->name('site');
        Route::put('/site', [SiteAdministrationController::class, 'update'])->name('site.update');
        Route::get('/members', AdminMembers::class)->name('members');
        Route::post('/members', [AdminMemberController::class, 'store'])->name('members.store');
        Route::get('/payments', AdminPayments::class)->name('payments');
        Route::get('/payments/export', PaymentExportController::class)->name('payments.export');
        Route::get('/reports', AdminReports::class)->name('reports');
    });
});
