<?php

use Illuminate\Support\Facades\Route;
use Modules\Identidade\Http\Controllers\Admin\UtilizadorController;

// /api/v1/admin/utilizadores
Route::get('utilizadores', [UtilizadorController::class, 'index'])->name('utilizadores.index');
Route::patch('utilizadores/{utilizador}/estado', [UtilizadorController::class, 'estado'])->name('utilizadores.estado');
