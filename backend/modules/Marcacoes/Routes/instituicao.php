<?php

use Illuminate\Support\Facades\Route;
use Modules\Marcacoes\Http\Controllers\Instituicao\MarcacaoController;

// /api/v1/instituicao/marcacoes/*
Route::get('marcacoes', [MarcacaoController::class, 'index'])->name('index');
Route::get('marcacoes/resumo', [MarcacaoController::class, 'resumo'])->name('resumo');
Route::get('marcacoes/ultimas', [MarcacaoController::class, 'ultimas'])->name('ultimas');
Route::post('marcacoes', [MarcacaoController::class, 'store'])->name('store');
Route::get('marcacoes/{marcacao}', [MarcacaoController::class, 'show'])->whereUuid('marcacao')->name('show');
Route::patch('marcacoes/{marcacao}/confirmar', [MarcacaoController::class, 'confirmar'])->whereUuid('marcacao')->name('confirmar');
Route::patch('marcacoes/{marcacao}/cancelar', [MarcacaoController::class, 'cancelar'])->whereUuid('marcacao')->name('cancelar');
Route::patch('marcacoes/{marcacao}/reagendar', [MarcacaoController::class, 'reagendar'])->whereUuid('marcacao')->name('reagendar');
Route::patch('marcacoes/{marcacao}/fechar', [MarcacaoController::class, 'fechar'])->whereUuid('marcacao')->name('fechar');
