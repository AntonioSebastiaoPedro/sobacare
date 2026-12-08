<?php

use Illuminate\Support\Facades\Route;
use Modules\Pacientes\Http\Controllers\Instituicao\PacienteController;

// /api/v1/instituicao/pacientes — registo central (só pacientes conhecidos pela instituição)
Route::get('pacientes', [PacienteController::class, 'index'])->name('index');
Route::post('pacientes', [PacienteController::class, 'store'])->name('store');
