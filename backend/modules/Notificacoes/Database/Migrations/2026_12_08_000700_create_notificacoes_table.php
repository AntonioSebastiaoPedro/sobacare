<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Registo de cada envio (auditoria, suporte, KPIs de entrega). Sem o conteúdo clínico.
        Schema::create('notificacoes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->string('canal', 20);
            $table->string('destino');
            $table->string('tipo', 40);
            $table->uuid('referencia_id')->nullable()->index(); // marcação
            $table->string('estado', 20); // enviada | falhou
            $table->string('erro')->nullable();
            $table->timestamps();
            $table->index(['referencia_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacoes');
    }
};
