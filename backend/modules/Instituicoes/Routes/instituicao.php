<?php

use Illuminate\Support\Facades\Route;
use Modules\Instituicoes\Http\Controllers\Instituicao\DepartamentoController;
use Modules\Instituicoes\Http\Controllers\Instituicao\EquipaController;
use Modules\Instituicoes\Http\Controllers\Instituicao\PerfilController;
use Modules\Instituicoes\Http\Controllers\Instituicao\UnidadeController;

// /api/v1/instituicao/*  (instituição do contexto: middleware tenant)
Route::get('perfil', [PerfilController::class, 'show'])->name('perfil.show');
Route::put('perfil', [PerfilController::class, 'update'])->name('perfil.update');
Route::put('perfil/marcacoes', [PerfilController::class, 'regrasMarcacao'])->name('perfil.marcacoes');

Route::apiResource('unidades', UnidadeController::class)->except('show');
Route::apiResource('departamentos', DepartamentoController::class)->except('show');

Route::get('equipa', [EquipaController::class, 'index'])->name('equipa.index');
Route::post('equipa', [EquipaController::class, 'store'])->name('equipa.store');
Route::put('equipa/{membro}', [EquipaController::class, 'update'])->name('equipa.update');
