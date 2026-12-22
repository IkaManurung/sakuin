<?php

use App\Http\Controllers\PublicSplitBillController;
use App\Http\Controllers\ReportController;
use App\Livewire\Dashboard;
use App\Livewire\SplitBillEditor;
use Illuminate\Support\Facades\Route;

Route::get('/', Dashboard::class)->name('dashboard');
Route::get('/split-bills/{bill?}', SplitBillEditor::class)->name('split.editor');
Route::get('/s/{token}', [PublicSplitBillController::class, 'show'])->name('split.public');
Route::post('/s/{token}/items/{item}/pay', [PublicSplitBillController::class, 'confirmItemPayment'])->name('split.public.pay');
Route::get('/reports/lpj.pdf', [ReportController::class, 'organizationLpjPdf'])->name('reports.lpj');