<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Trilha de auditoria (secção 15.2): só se acrescenta, nunca se altera.
        Schema::create('auditoria', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('accao', 60)->index();
            $table->string('modulo', 30)->index();
            $table->uuid('actor_id')->nullable()->index();
            $table->string('actor_nome')->nullable();
            $table->uuid('instituicao_id')->nullable()->index();
            $table->string('alvo_tipo', 40)->nullable();
            $table->uuid('alvo_id')->nullable();
            $table->string('descricao');
            $table->jsonb('dados')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria');
    }
};
