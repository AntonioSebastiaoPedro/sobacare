<?php

use Illuminate\Support\Facades\Route;
use Modules\Relatorios\Http\Controllers\Admin\RelatoriosAdminController;

// /api/v1/admin/dashboard e /admin/relatorios/*.csv
Route::get('dashboard', [RelatoriosAdminController::class, 'dashboard'])->name('dashboard');
Route::get('relatorios/consultas.csv', [RelatoriosAdminController::class, 'consultas'])->name('consultas');
Route::get('relatorios/instituicoes.csv', [RelatoriosAdminController::class, 'instituicoes'])->name('instituicoes');
