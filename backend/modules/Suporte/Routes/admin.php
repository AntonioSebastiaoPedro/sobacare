<?php

use Illuminate\Support\Facades\Route;
use Modules\Suporte\Http\Controllers\Admin\TicketController;

// /api/v1/admin/tickets/* — Tickets Suporte
Route::get('tickets', [TicketController::class, 'index'])->name('index');
Route::get('tickets/contagens', [TicketController::class, 'contagens'])->name('contagens');
Route::get('tickets/{ticket}', [TicketController::class, 'show'])->whereUuid('ticket')->name('show');
Route::post('tickets/{ticket}/mensagens', [TicketController::class, 'responder'])->whereUuid('ticket')->name('responder');
Route::patch('tickets/{ticket}/estado', [TicketController::class, 'estado'])->whereUuid('ticket')->name('estado');
