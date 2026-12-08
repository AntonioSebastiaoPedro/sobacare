<?php

use Illuminate\Support\Facades\Route;
use Modules\Auditoria\Http\Controllers\Admin\AuditoriaController;

// /api/v1/admin/auditoria — Logs & Auditoria
Route::get('auditoria', [AuditoriaController::class, 'index'])->name('index');
