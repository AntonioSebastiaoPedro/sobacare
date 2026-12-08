<?php

use Illuminate\Support\Facades\Route;
use Modules\Agenda\Http\Controllers\Instituicao\AgendaController;

// /api/v1/instituicao/agenda/*
Route::prefix('agenda')->group(function () {
    Route::get('horarios', [AgendaController::class, 'horarios'])->name('horarios.index');
    Route::post('horarios', [AgendaController::class, 'criarHorario'])->name('horarios.store');
    Route::put('horarios/{horario}', [AgendaController::class, 'actualizarHorario'])->name('horarios.update');
    Route::delete('horarios/{horario}', [AgendaController::class, 'removerHorario'])->name('horarios.destroy');

    Route::get('bloqueios', [AgendaController::class, 'bloqueios'])->name('bloqueios.index');
    Route::post('bloqueios', [AgendaController::class, 'criarBloqueio'])->name('bloqueios.store');
    Route::delete('bloqueios/{bloqueio}', [AgendaController::class, 'removerBloqueio'])->name('bloqueios.destroy');

    Route::get('vagas', [AgendaController::class, 'vagas'])->name('vagas');

    Route::get('calendario', [AgendaController::class, 'calendario'])->name('calendario.index');
    Route::put('calendario/{data}', [AgendaController::class, 'marcarDia'])->where('data', '\d{4}-\d{2}-\d{2}')->name('calendario.update');
    Route::delete('calendario/{data}', [AgendaController::class, 'reporDia'])->where('data', '\d{4}-\d{2}-\d{2}')->name('calendario.destroy');
});
