<?php

use Illuminate\Support\Facades\Route;
use Modules\Pacientes\Http\Controllers\Utente\MeusPacientesController;

// /api/v1/utente/pacientes — o utente e os dependentes
Route::get('pacientes', [MeusPacientesController::class, 'index'])->name('index');
