<?php

use Illuminate\Support\Facades\Route;
use Modules\Agenda\Http\Controllers\Publico\VagasController;

// Vagas de um médico para os utentes — /api/v1/medicos/{medico}/vagas?de=&ate=&modalidade=
Route::get('medicos/{medico}/vagas', [VagasController::class, 'index'])->whereUuid('medico')->middleware('throttle:60,1')->name('vagas');
