<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Catálogo global (gerido pelo super-admin).
        Schema::create('especialidades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nome')->unique();
            $table->string('codigo', 20)->unique();
            $table->text('descricao')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        // Especialidades que cada instituição oferece (instituicao_id: módulo Instituicoes, sem FK).
        Schema::create('instituicao_especialidades', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('instituicao_id')->index();
            $table->foreignUuid('especialidade_id')->constrained('especialidades')->restrictOnDelete();
            $table->string('gabinete', 80)->nullable();
            $table->unsignedSmallInteger('duracao_consulta_min')->default(30);
            $table->decimal('preco', 12, 2)->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();
            $table->unique(['instituicao_id', 'especialidade_id']);
        });

        Schema::create('medicos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('instituicao_id')->index();
            // Conta de acesso opcional (módulo Identidade) e unidade principal (módulo Instituicoes): só IDs.
            $table->uuid('user_id')->nullable()->index();
            $table->uuid('unidade_id')->nullable()->index();
            $table->string('nome');
            $table->string('numero_ordem', 30)->nullable();
            $table->string('vinculo', 20);
            $table->string('email')->nullable();
            $table->string('telefone', 20)->nullable();
            $table->text('apresentacao')->nullable();
            $table->boolean('aceita_teleconsulta')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->unique(['instituicao_id', 'numero_ordem']);
        });

        Schema::create('medico_especialidade', function (Blueprint $table) {
            $table->foreignUuid('medico_id')->constrained('medicos')->cascadeOnDelete();
            $table->foreignUuid('especialidade_id')->constrained('especialidades')->restrictOnDelete();
            $table->primary(['medico_id', 'especialidade_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medico_especialidade');
        Schema::dropIfExists('medicos');
        Schema::dropIfExists('instituicao_especialidades');
        Schema::dropIfExists('especialidades');
    }
};
