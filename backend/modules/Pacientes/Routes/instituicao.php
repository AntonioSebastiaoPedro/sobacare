<?php

use Illuminate\Support\Facades\Route;
use Modules\Pacientes\Http\Controllers\Instituicao\PacienteController;

// /api/v1/instituicao/pacientes — registo central (só pacientes conhecidos pela instituição)
Route::get('pacientes', [PacienteController::class, 'index'])->name('index');
Route::get('pacientes/estatisticas', [PacienteController::class, 'estatisticas'])->name('estatisticas');
Route::post('pacientes', [PacienteController::class, 'store'])->name('store');
Route::get('pacientes/{paciente}', [PacienteController::class, 'show'])->whereUuid('paciente')->name('show');
Route::put('pacientes/{paciente}', [PacienteController::class, 'update'])->whereUuid('paciente')->name('update');
