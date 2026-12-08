<?php

use Illuminate\Support\Facades\Route;
use Modules\Suporte\Http\Controllers\Publico\SuporteController;

// /api/v1/suporte/* — FAQs (públicas) e tickets de quem tem conta (utentes e equipas)
Route::get('suporte/faqs', [SuporteController::class, 'faqs'])->name('faqs');

Route::prefix('suporte/tickets')->name('tickets.')->middleware(['auth:sanctum', 'account.active'])->group(function () {
    Route::get('/', [SuporteController::class, 'index'])->name('index');
    Route::post('/', [SuporteController::class, 'store'])->middleware('throttle:10,60')->name('store');
    Route::get('{ticket}', [SuporteController::class, 'show'])->whereUuid('ticket')->name('show');
    Route::post('{ticket}/mensagens', [SuporteController::class, 'responder'])->whereUuid('ticket')->middleware('throttle:30,60')->name('responder');
});
