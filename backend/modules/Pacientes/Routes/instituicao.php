<?php

use Illuminate\Support\Facades\Route;
use Modules\Pacientes\Http\Controllers\Instituicao\PacienteController;

// /api/v1/instituicao/pacientes — registo central (só pacientes conhecidos pela instituição)
Route::get('pacientes', [PacienteController::class, 'index'])->name('index');
Route::get('pacientes/duplicados', [PacienteController::class, 'duplicados'])->name('duplicados');
Route::post('pacientes/importar', [PacienteController::class, 'importar'])->middleware('throttle:20,60')->name('importar');
Route::post('pacientes/fundir', [PacienteController::class, 'fundir'])->name('fundir');
Route::get('pacientes/estatisticas', [PacienteController::class, 'estatisticas'])->name('estatisticas');
Route::post('pacientes', [PacienteController::class, 'store'])->name('store');
Route::get('pacientes/{paciente}', [PacienteController::class, 'show'])->whereUuid('paciente')->name('show');
Route::put('pacientes/{paciente}', [PacienteController::class, 'update'])->whereUuid('paciente')->name('update');
