<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dias em que a instituição foge ao calendário nacional: fecha num dia útil ou abre num feriado.
        Schema::create('calendario_excepcoes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('instituicao_id')->index();
            $table->date('data');
            $table->string('tipo', 10); // fecha | abre
            $table->string('motivo', 160)->nullable();
            $table->timestamps();
            $table->unique(['instituicao_id', 'data']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendario_excepcoes');
    }
};
