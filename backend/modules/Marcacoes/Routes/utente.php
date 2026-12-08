<?php

use Illuminate\Support\Facades\Route;
use Modules\Marcacoes\Http\Controllers\Utente\ListaEsperaController;
use Modules\Marcacoes\Http\Controllers\Utente\MinhasMarcacoesController;

// /api/v1/utente/marcacoes/*  (cabeçalho Idempotency-Key recomendado no POST)
Route::get('marcacoes', [MinhasMarcacoesController::class, 'index'])->name('index');
Route::get('marcacoes/resumo', [MinhasMarcacoesController::class, 'resumo'])->name('resumo');
Route::post('marcacoes', [MinhasMarcacoesController::class, 'store'])->middleware('throttle:20,1')->name('store');
Route::get('marcacoes/{marcacao}', [MinhasMarcacoesController::class, 'show'])->whereUuid('marcacao')->name('show');
Route::patch('marcacoes/{marcacao}/cancelar', [MinhasMarcacoesController::class, 'cancelar'])->whereUuid('marcacao')->name('cancelar');
Route::patch('marcacoes/{marcacao}/reagendar', [MinhasMarcacoesController::class, 'reagendar'])->whereUuid('marcacao')->name('reagendar');

// Lista de espera: aviso quando vaga um horário com o médico.
Route::get('lista-espera', [ListaEsperaController::class, 'index'])->name('lista-espera.index');
Route::post('lista-espera', [ListaEsperaController::class, 'store'])->middleware('throttle:20,1')->name('lista-espera.store');
Route::delete('lista-espera/{entrada}', [ListaEsperaController::class, 'destroy'])->whereUuid('entrada')->name('lista-espera.destroy');
