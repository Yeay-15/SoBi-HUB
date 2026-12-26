<?php

use App\Http\Controllers\AcademicRecordController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BackupRestoreController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FundingDisbursementController;
use App\Http\Controllers\MonthlyAllocationController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransactionImportController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    // Fase 1 - Keuangan
    Route::resource('funding', FundingDisbursementController::class)->parameters(['funding' => 'disbursement']);
    Route::patch('/allocations/{allocation}', [MonthlyAllocationController::class, 'update'])->name('allocations.update');
    Route::delete('/allocations/{allocation}/override', [MonthlyAllocationController::class, 'reset'])->name('allocations.reset');
    Route::get('/transactions/import', [TransactionImportController::class, 'create'])->name('transactions.import');
    Route::get('/transactions/import/template', [TransactionImportController::class, 'template'])->name('transactions.import.template');
    Route::post('/transactions/import/preview', [TransactionImportController::class, 'preview'])->middleware('throttle:import-preview')->name('transactions.import.preview');
    Route::post('/transactions/import', [TransactionImportController::class, 'store'])->middleware('throttle:import-store')->name('transactions.import.store');
    Route::resource('transactions', TransactionController::class)->except('show');

    // Fase 2 - Akademik, Kegiatan, Arsip, Pengaturan
    Route::resource('academic', AcademicRecordController::class)->parameters(['academic' => 'record'])->except('show');
    Route::resource('activities', ActivityController::class)->except('show');
    Route::get('/archive', [ArchiveController::class, 'index'])->name('archive.index');
    Route::get('/settings', [ProfileSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [ProfileSettingsController::class, 'update'])->name('settings.update');

    // Fase 3 - Laporan
    Route::resource('reports', ReportController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::delete('/reports/{report}/narrative', [ReportController::class, 'resetNarrative'])->name('reports.narrative.reset');
    Route::post('/reports/{report}/status', [ReportController::class, 'status'])->name('reports.status');
    Route::get('/reports/{report}/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/reports/{report}/xlsx', [ReportController::class, 'xlsx'])->name('reports.xlsx');
    Route::get('/reports/{report}/zip', [ReportController::class, 'zip'])->name('reports.zip');

    // Fase 3b-2 - Log aktivitas & backup
    Route::get('/log', [AuditLogController::class, 'index'])->name('audit.index');
    Route::post('/backup', [BackupController::class, 'download'])->middleware('throttle:backup')->name('backup.download');
    Route::post('/settings/restore/preview', [BackupRestoreController::class, 'preview'])->middleware('throttle:restore-preview')->name('restore.preview');
    Route::post('/settings/restore', [BackupRestoreController::class, 'store'])->middleware('throttle:restore-confirm')->name('restore.store');

    // File privat (satu-satunya pintu)
    Route::get('/attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::get('/attachments/{attachment}/thumb', [AttachmentController::class, 'thumb'])->name('attachments.thumb');
    Route::patch('/attachments/{attachment}', [AttachmentController::class, 'update'])->name('attachments.update');
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
});
