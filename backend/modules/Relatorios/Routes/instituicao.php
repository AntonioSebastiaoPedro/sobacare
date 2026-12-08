<?php

use Illuminate\Support\Facades\Route;
use Modules\Relatorios\Http\Controllers\Instituicao\RelatoriosInstituicaoController;

// /api/v1/instituicao/relatorios/*
Route::get('relatorios/resumo', [RelatoriosInstituicaoController::class, 'resumo'])->name('resumo');
Route::get('relatorios/consultas.csv', [RelatoriosInstituicaoController::class, 'consultas'])->middleware('throttle:10,1')->name('consultas');
