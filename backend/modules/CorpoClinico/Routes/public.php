<?php

use Illuminate\Support\Facades\Route;
use Modules\CorpoClinico\Http\Controllers\Publico\CorpoClinicoPublicoController;

// Pesquisa dos utentes — /api/v1/especialidades, /api/v1/medicos
Route::get('especialidades', [CorpoClinicoPublicoController::class, 'especialidades'])->name('especialidades');
Route::get('medicos', [CorpoClinicoPublicoController::class, 'medicos'])->name('medicos.index');
Route::get('medicos/{medico}', [CorpoClinicoPublicoController::class, 'medico'])->whereUuid('medico')->name('medicos.show');
