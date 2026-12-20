<?php

use App\Http\Controllers\MemberCardController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\UpdateMemberController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::view('/login', 'pages.login')->middleware('guest')->name('login');

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::view('/dashboard', 'pages.dashboard')->name('dashboard');
    Route::view('/attendance', 'pages.attendance')->name('attendance');
    Route::view('/profile', 'pages.profile')->name('profile');
    Route::view('/notifications', 'pages.notifications')->name('notifications');
    Route::view('/members', 'pages.members')->name('members');
    Route::view('/memberships', 'pages.memberships')->name('memberships');
    Route::get('/members/{member}/card', MemberCardController::class)->name('members.card');
    Route::post('/members/{member}/update', UpdateMemberController::class)->name('members.update');
    Route::view('/pos', 'pages.pos')->name('pos');
    Route::view('/payments', 'pages.payments')->name('payments');
    Route::get('/receipts/{sale}', ReceiptController::class)->whereNumber('sale')->name('receipts.show');
    Route::view('/inventory', 'pages.inventory')->name('inventory');
    Route::view('/expenses', 'pages.expenses')->name('expenses');
    Route::view('/reports', 'pages.reports')->name('reports');
    Route::view('/recycle-bin', 'pages.recycle-bin')->name('recycle-bin');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::redirect('/', '/dashboard')->name('dashboard');
        Route::view('/settings', 'pages.admin.settings')->name('settings');
        Route::view('/users', 'pages.members')->name('users');
    });
});
