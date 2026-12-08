<?php

use Illuminate\Support\Facades\Route;
use Modules\CorpoClinico\Http\Controllers\Instituicao\EspecialidadeController;
use Modules\CorpoClinico\Http\Controllers\Instituicao\MedicoController;

// /api/v1/instituicao/especialidades e /medicos
Route::get('especialidades', [EspecialidadeController::class, 'index'])->name('especialidades.index');
Route::post('especialidades', [EspecialidadeController::class, 'store'])->name('especialidades.store');
Route::put('especialidades/{especialidade}', [EspecialidadeController::class, 'update'])->name('especialidades.update');

Route::apiResource('medicos', MedicoController::class)->except('destroy');
Route::post('medicos/{medico}/acesso', [MedicoController::class, 'acesso'])->whereUuid('medico')->name('medicos.acesso');
