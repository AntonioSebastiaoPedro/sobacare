<?php

use Illuminate\Support\Facades\Route;
use Modules\Instituicoes\Http\Controllers\Publico\AdesaoController;
use Modules\Instituicoes\Http\Controllers\Publico\InstituicaoPublicaController;

// Pesquisa pública e adesão — /api/v1/instituicoes/*
Route::post('instituicoes/adesao', [AdesaoController::class, 'store'])->middleware('throttle:registo')->name('adesao');
Route::get('instituicoes', [InstituicaoPublicaController::class, 'index'])->name('index');
Route::get('instituicoes/{slug}', [InstituicaoPublicaController::class, 'show'])->name('show');

// Instituições do utilizador (staff) — para escolher o contexto do portal
Route::get('minhas-instituicoes', [InstituicaoPublicaController::class, 'minhas'])
    ->middleware(['auth:sanctum', 'account.active', 'role:staff'])
    ->name('minhas');
