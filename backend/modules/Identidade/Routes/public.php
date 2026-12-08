<?php

use Illuminate\Support\Facades\Route;
use Modules\Identidade\Http\Controllers\Auth\RegistoController;
use Modules\Identidade\Http\Controllers\Auth\SenhaController;
use Modules\Identidade\Http\Controllers\Auth\SessaoController;
use Modules\Identidade\Http\Controllers\Conta\ContaController;

// /api/v1/auth/*
Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('registo', [RegistoController::class, 'store'])->middleware('throttle:registo')->name('registo');
    Route::post('entrar', [SessaoController::class, 'store'])->middleware('throttle:login')->name('entrar');
    Route::post('recuperar-senha', [SenhaController::class, 'recuperar'])->middleware('throttle:senha')->name('recuperar-senha');
    Route::post('redefinir-senha', [SenhaController::class, 'redefinir'])->middleware('throttle:senha')->name('redefinir-senha');

    Route::middleware(['auth:sanctum', 'account.active'])->group(function () {
        Route::get('eu', [SessaoController::class, 'show'])->name('eu');
        Route::post('sair', [SessaoController::class, 'destroy'])->name('sair');
    });
});

// /api/v1/conta/* — qualquer utilizador autenticado (utente, equipa ou admin)
Route::prefix('conta')->name('conta.')->middleware(['auth:sanctum', 'account.active'])->group(function () {
    Route::put('perfil', [ContaController::class, 'perfil'])->name('perfil');
    Route::put('senha', [ContaController::class, 'senha'])->name('senha');
    Route::put('notificacoes', [ContaController::class, 'notificacoes'])->name('notificacoes');
    Route::get('exportar', [ContaController::class, 'exportar'])->middleware('throttle:6,60')->name('exportar');
});
