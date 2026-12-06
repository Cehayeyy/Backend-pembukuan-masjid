<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FundController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register-entity', [AuthController::class, 'registerEntity'])
    ->name('auth.register-entity');
Route::post('/login', [AuthController::class, 'login'])
    ->name('auth.login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('auth.logout');
    Route::get('/user', fn (Request $request): UserResource => new UserResource($request->user()->load('entity')))
        ->name('auth.user');

    Route::get('/master-data', [TransactionController::class, 'masterData'])
        ->name('transactions.master-data');
    Route::get('/transactions', [TransactionController::class, 'index'])
        ->name('transactions.index');
    Route::get('/transactions/next-reference', [TransactionController::class, 'nextReference'])
        ->middleware('role:bendahara')
        ->name('transactions.next-reference');
    Route::get('/accounts', [AccountController::class, 'index'])
        ->middleware('role:admin,bendahara,ketua,pengawas,pembaca')
        ->name('accounts.index');
    Route::get('/funds', [FundController::class, 'index'])
        ->middleware('role:admin,bendahara,ketua,pengawas,pembaca')
        ->name('funds.index');

    // Pencatatan & Koreksi Transaksi (Khusus Bendahara)
    Route::middleware('role:bendahara')->group(function (): void {
        Route::post('/transactions', [TransactionController::class, 'store'])
            ->name('transactions.store');
        Route::post('/transactions/{id}/reverse', [TransactionController::class, 'reverse'])
            ->name('transactions.reverse');
    });

    // Manajemen Master Dana, COA & Pengguna (Khusus Admin)
    Route::middleware('role:admin')->group(function (): void {
        Route::get('/staff', [StaffController::class, 'index'])
            ->name('staff.index');
        Route::post('/staff', [StaffController::class, 'store'])
            ->name('staff.store');
        Route::put('/staff/{staff}', [StaffController::class, 'update'])
            ->name('staff.update');
        Route::patch('/staff/{staff}/toggle-active', [StaffController::class, 'toggleActive'])
            ->name('staff.toggle-active');
        Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])
            ->name('staff.destroy');

        Route::post('/funds', [FundController::class, 'store'])
            ->name('funds.store');
        Route::put('/funds/{fund}', [FundController::class, 'update'])
            ->name('funds.update');
        Route::patch('/funds/{fund}/toggle-active', [FundController::class, 'toggleActive'])
            ->name('funds.toggle-active');

        Route::post('/accounts', [AccountController::class, 'store'])
            ->name('accounts.store');
        Route::put('/accounts/{account}', [AccountController::class, 'update'])
            ->name('accounts.update');
        Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])
            ->name('accounts.destroy');
    });

    // Dasbor & 5 Komponen Laporan ISAK 335
    Route::get('/dashboard-summary', [ReportController::class, 'dashboard']);
    Route::get('/reports/trial-balance', [ReportController::class, 'trialBalance']);
    Route::get('/reports/comprehensive-income', [ReportController::class, 'comprehensiveIncome']);
    Route::get('/reports/net-assets-changes', [ReportController::class, 'netAssetsChanges']);
    Route::get('/reports/financial-position', [ReportController::class, 'financialPosition']);
    Route::get('/reports/cash-flow', [ReportController::class, 'cashFlow']);
    Route::get('/reports/notes-calk', [ReportController::class, 'notesCalk']);
});
