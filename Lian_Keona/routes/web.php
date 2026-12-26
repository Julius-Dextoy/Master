<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BorrowerController;
use App\Http\Controllers\BorrowerDocumentController;
use App\Http\Controllers\CollectorController;
use App\Http\Controllers\ConcernController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\LoanRequestController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NotificationController;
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

    Route::get('/reports', [ReportController::class, 'index'])->middleware('access:reports')->name('reports.index');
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

    Route::get('/roles', [RoleController::class, 'index'])->middleware('access:roles')->name('roles.index');
    Route::get('/settings/{tab?}', [SettingController::class, 'edit'])
        ->whereIn('tab', ['general', 'backup', 'logs'])->middleware('access:settings')->name('settings.edit');

    Route::middleware('access:sms')->group(function () {
        Route::get('/sms', [SmsController::class, 'index'])->name('sms.index');
        Route::get('/sms/reminders/{tab?}', [SmsController::class, 'reminders'])
            ->whereIn('tab', ['due-soon', 'overdue', 'schedule'])->name('sms.reminders');
    });
});
