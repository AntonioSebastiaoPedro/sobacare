<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('codigo', 12)->unique(); // TKT-1234
            $table->uuid('autor_id')->index(); // módulo Identidade (só o ID)
            $table->string('origem', 20); // utente | instituicao
            $table->string('assunto');
            $table->string('categoria', 30);
            $table->string('estado', 20)->index();
            $table->timestamp('ultima_mensagem_em')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_mensagens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ticket_id')->constrained('tickets')->cascadeOnDelete();
            $table->uuid('autor_id');
            $table->boolean('do_suporte')->default(false);
            $table->text('corpo');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_mensagens');
        Schema::dropIfExists('tickets');
    }
};
