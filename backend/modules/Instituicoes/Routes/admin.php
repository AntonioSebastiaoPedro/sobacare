<?php

use Illuminate\Support\Facades\Route;
use Modules\Instituicoes\Http\Controllers\Admin\InstituicaoController;

// /api/v1/admin/instituicoes/*  (Hospitais & Redes)
Route::get('instituicoes', [InstituicaoController::class, 'index'])->name('index');
Route::get('instituicoes/contagens', [InstituicaoController::class, 'contagens'])->name('contagens');
Route::post('instituicoes', [InstituicaoController::class, 'store'])->name('store');
Route::get('instituicoes/{instituicao}', [InstituicaoController::class, 'show'])->name('show');
Route::patch('instituicoes/{instituicao}/estado', [InstituicaoController::class, 'estado'])->name('estado');
Route::patch('instituicoes/{instituicao}/plano', [InstituicaoController::class, 'plano'])->name('plano');
