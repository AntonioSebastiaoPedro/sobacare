<?php

use Illuminate\Support\Facades\Route;
use Modules\Marcacoes\Http\Controllers\Utente\MinhasMarcacoesController;

// /api/v1/utente/marcacoes/*  (cabeçalho Idempotency-Key recomendado no POST)
Route::get('marcacoes', [MinhasMarcacoesController::class, 'index'])->name('index');
Route::get('marcacoes/resumo', [MinhasMarcacoesController::class, 'resumo'])->name('resumo');
Route::post('marcacoes', [MinhasMarcacoesController::class, 'store'])->middleware('throttle:20,1')->name('store');
Route::get('marcacoes/{marcacao}', [MinhasMarcacoesController::class, 'show'])->whereUuid('marcacao')->name('show');
Route::patch('marcacoes/{marcacao}/cancelar', [MinhasMarcacoesController::class, 'cancelar'])->whereUuid('marcacao')->name('cancelar');
Route::patch('marcacoes/{marcacao}/reagendar', [MinhasMarcacoesController::class, 'reagendar'])->whereUuid('marcacao')->name('reagendar');
