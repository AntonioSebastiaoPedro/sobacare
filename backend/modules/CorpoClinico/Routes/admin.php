<?php

use Illuminate\Support\Facades\Route;
use Modules\CorpoClinico\Http\Controllers\Admin\CorpoClinicoAdminController;

// /api/v1/admin/especialidades (catálogo) e /admin/medicos (médicos globais)
Route::get('especialidades', [CorpoClinicoAdminController::class, 'especialidades'])->name('especialidades.index');
Route::post('especialidades', [CorpoClinicoAdminController::class, 'criarEspecialidade'])->name('especialidades.store');
Route::put('especialidades/{especialidade}', [CorpoClinicoAdminController::class, 'actualizarEspecialidade'])->name('especialidades.update');
Route::get('medicos', [CorpoClinicoAdminController::class, 'medicos'])->name('medicos.index');
