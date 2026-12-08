<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instituicoes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nome');
            $table->string('slug')->unique();
            $table->string('tipo', 20);
            $table->string('nif', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('provincia', 40);
            $table->string('municipio', 80)->nullable();
            $table->string('endereco')->nullable();
            $table->text('descricao')->nullable();
            $table->string('plano', 20);
            $table->string('modo_conectividade', 20);
            $table->string('estado', 20)->index();
            $table->string('motivo_estado')->nullable();
            $table->timestamp('aprovada_em')->nullable();
            // Super-admin que aprovou (módulo Identidade: só o ID, sem chave estrangeira).
            $table->uuid('aprovada_por')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('unidades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('instituicao_id')->constrained('instituicoes')->cascadeOnDelete();
            $table->string('nome');
            $table->string('provincia', 40);
            $table->string('municipio', 80)->nullable();
            $table->string('endereco')->nullable();
            $table->string('telefone', 20)->nullable();
            $table->boolean('principal')->default(false);
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->index(['instituicao_id', 'activa']);
        });

        Schema::create('departamentos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('instituicao_id')->constrained('instituicoes')->cascadeOnDelete();
            $table->foreignUuid('unidade_id')->nullable()->constrained('unidades')->nullOnDelete();
            $table->string('nome');
            $table->string('categoria', 60)->nullable();
            $table->string('responsavel')->nullable();
            $table->text('descricao')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index(['instituicao_id', 'activo']);
        });

        Schema::create('instituicao_membros', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('instituicao_id')->constrained('instituicoes')->cascadeOnDelete();
            // Utilizador do módulo Identidade (só o ID).
            $table->uuid('user_id')->index();
            $table->string('papel', 30);
            // Recepcionista fixo numa unidade; null = todas as unidades.
            $table->foreignUuid('unidade_id')->nullable()->constrained('unidades')->nullOnDelete();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['instituicao_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instituicao_membros');
        Schema::dropIfExists('departamentos');
        Schema::dropIfExists('unidades');
        Schema::dropIfExists('instituicoes');
    }
};
