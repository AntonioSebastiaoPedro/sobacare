<?php

use Illuminate\Support\Facades\Route;
use Modules\Pacientes\Http\Controllers\Utente\FamiliaController;
use Modules\Pacientes\Http\Controllers\Utente\MeusPacientesController;

// /api/v1/utente/pacientes — o utente e os dependentes (para quem pode marcar)
Route::get('pacientes', [MeusPacientesController::class, 'index'])->name('index');

// /api/v1/utente/ficha — dados do próprio (B.I., nascimento, convénio)
Route::get('ficha', [FamiliaController::class, 'ficha'])->name('ficha');
Route::put('ficha', [FamiliaController::class, 'actualizarFicha'])->name('ficha.update');

// /api/v1/utente/dependentes — família
Route::post('dependentes', [FamiliaController::class, 'adicionar'])->name('dependentes.store');
Route::put('dependentes/{dependente}', [FamiliaController::class, 'actualizar'])->whereUuid('dependente')->name('dependentes.update');
Route::delete('dependentes/{dependente}', [FamiliaController::class, 'remover'])->whereUuid('dependente')->name('dependentes.destroy');
