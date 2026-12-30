<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BorrowerController;
use App\Http\Controllers\BorrowerDocumentController;
use App\Http\Controllers\CollectorController;
use App\Http\Controllers\ConcernController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanRequestController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RemittanceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:login');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/menu', MenuController::class)->name('menu');
    Route::put('/notifications/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::get('/dashboard', DashboardController::class)->middleware('access:dashboard')->name('dashboard');

    Route::middleware('access:borrowers')->group(function () {
        Route::get('/borrowers', [BorrowerController::class, 'index'])->name('borrowers.index');
        Route::get('/borrowers/{borrower}/{tab?}', [BorrowerController::class, 'show'])
            ->whereNumber('borrower')->whereIn('tab', ['profile', 'loans', 'documents', 'payments'])->name('borrowers.show');
        Route::post('/borrowers', [BorrowerController::class, 'store'])->name('borrowers.store');
        Route::put('/borrowers/{borrower}', [BorrowerController::class, 'update'])->name('borrowers.update');
        Route::post('/borrowers/{borrower}/documents', [BorrowerDocumentController::class, 'store'])->name('documents.store');
        Route::get('/documents/{document}', [BorrowerDocumentController::class, 'show'])->name('documents.show');
        Route::put('/documents/{document}/verify', [BorrowerDocumentController::class, 'verify'])->name('documents.verify');
        Route::put('/documents/{document}/reject', [BorrowerDocumentController::class, 'reject'])->name('documents.reject');
    });

    Route::middleware('access:collectors')->group(function () {
        Route::get('/collectors', [CollectorController::class, 'index'])->name('collectors.index');
        Route::post('/collectors', [CollectorController::class, 'store'])->name('collectors.store');
        Route::put('/collectors/{collector}', [CollectorController::class, 'update'])->name('collectors.update');
    });

    Route::get('/concerns', [ConcernController::class, 'index'])->middleware('access:concerns')->name('concerns.index');
    Route::put('/concerns/{concern}', [ConcernController::class, 'update'])->middleware('access:concerns')->name('concerns.update');

    Route::middleware('access:loans')->group(function () {
        Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
        Route::get('/loans/collector/{collector}', [LoanController::class, 'collector'])->name('loans.collector');
        Route::get('/loans/requests', [LoanRequestController::class, 'index'])->name('loans.requests');
        Route::get('/remittances', [RemittanceController::class, 'index'])->name('loans.remittances');
        Route::put('/remittances/{remittance}/verify', [RemittanceController::class, 'verify'])->name('remittances.verify');
        Route::put('/loans/{loan}', [LoanController::class, 'update'])->name('loans.update');
        Route::post('/loans/{loan}/reloan', [LoanController::class, 'reloan'])->name('loans.reloan');
        Route::post('/loan-requests', [LoanRequestController::class, 'store'])->name('loan-requests.store');
        Route::put('/loan-requests/{loanRequest}', [LoanRequestController::class, 'update'])->name('loan-requests.update');
        Route::put('/collectors/{collector}/assign', [CollectorController::class, 'assign'])->name('collectors.assign');
    });

    Route::middleware('access:transactions')->group(function () {
        Route::get('/transactions/{tab?}', [TransactionController::class, 'index'])
            ->whereIn('tab', ['record', 'history', 'daily-cash'])->name('transactions.index');
        Route::post('/transactions/counter', [TransactionController::class, 'store'])->name('transactions.store');
        Route::get('/transactions/{transaction}/receipt', [TransactionController::class, 'receipt'])->name('transactions.receipt');
        Route::get('/transactions/{transaction}/attachment', [TransactionController::class, 'attachment'])->name('transactions.attachment');
    });

    Route::middleware('access:reports')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::post('/reports/generate', [ReportController::class, 'generate'])->name('reports.generate');
        Route::get('/reports/{report}/preview', [ReportController::class, 'preview'])->name('reports.preview');
        Route::get('/reports/{report}/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/dashboard/export', [ReportController::class, 'exportDashboard'])->name('dashboard.export');
    });

    Route::get('/archive/{tab?}', [ArchiveController::class, 'index'])
        ->whereIn('tab', ['borrowers', 'collectors', 'loans'])->middleware('access:archive')->name('archive.index');
    Route::post('/{type}/{id}/archive', [ArchiveController::class, 'store'])
        ->whereIn('type', ['borrowers', 'collectors', 'loans'])->whereNumber('id')->middleware('access:archive')->name('archive.store');
    Route::post('/archive/{type}/{id}/restore', [ArchiveController::class, 'restore'])
        ->whereIn('type', ['borrowers', 'collectors', 'loans'])->whereNumber('id')->middleware('access:restore')->name('archive.restore');
    Route::middleware('access:users')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::put('/users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
    });

    Route::middleware('access:roles')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{role}/access', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });

    Route::middleware('access:settings')->group(function () {
        Route::get('/settings/{tab?}', [SettingController::class, 'edit'])
            ->whereIn('tab', ['general', 'backup', 'logs'])->name('settings.edit');
        Route::post('/settings/backups', [BackupController::class, 'store'])->name('backups.store');
        Route::get('/settings/backups/{name}', [BackupController::class, 'show'])->name('backups.show');
        Route::post('/settings/backups/restore/{name?}', [BackupController::class, 'restore'])->middleware('throttle:6,1')->name('backups.restore');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    Route::middleware('access:sms')->group(function () {
        Route::get('/sms', [SmsController::class, 'index'])->name('sms.index');
        Route::post('/sms/confirmations', [SmsController::class, 'confirm'])->name('sms.confirm');
        Route::get('/sms/logs', [SmsController::class, 'logs'])->name('sms.logs');
        Route::post('/sms/send', [SmsController::class, 'send'])->name('sms.send');
        Route::get('/sms/reminders/{tab?}', [SmsController::class, 'reminders'])
            ->whereIn('tab', ['due-soon', 'overdue', 'schedule'])->name('sms.reminders');
        Route::post('/sms/reminders/{loan}', [SmsController::class, 'remind'])->whereNumber('loan')->name('sms.remind');
        Route::put('/settings/reminders', [SettingController::class, 'updateReminders'])->name('settings.reminders');
    });
});
