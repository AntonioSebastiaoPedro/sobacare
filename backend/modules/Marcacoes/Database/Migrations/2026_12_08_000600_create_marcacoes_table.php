<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marcacoes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('codigo', 12)->unique();
            // Referências a outros módulos (só IDs): Instituicoes, CorpoClinico, Pacientes, Identidade.
            $table->uuid('instituicao_id')->index();
            $table->uuid('unidade_id')->nullable();
            $table->uuid('medico_id');
            $table->uuid('especialidade_id');
            $table->uuid('paciente_id')->index();
            $table->uuid('marcado_por')->nullable();
            $table->string('canal', 20);
            $table->dateTime('inicio');
            $table->dateTime('fim');
            $table->string('modalidade', 20);
            $table->string('estado', 20)->index();
            $table->text('observacoes')->nullable();
            $table->timestamp('confirmada_em')->nullable();
            $table->timestamp('cancelada_em')->nullable();
            $table->string('cancelada_por', 20)->nullable();
            $table->string('motivo_cancelamento')->nullable();
            $table->uuid('reagendada_de_id')->nullable();
            $table->timestamp('lembrete_enviado_em')->nullable();
            // Pedidos repetidos (duplo clique, rede lenta) com a mesma chave devolvem a mesma marcação.
            $table->string('idempotency_key', 80)->nullable();
            $table->timestamps();

            $table->index(['instituicao_id', 'inicio']);
            $table->index(['medico_id', 'inicio']);
            $table->unique(['marcado_por', 'idempotency_key']);
        });

        // A auto-referência (reagendamento) só pode ser criada depois da chave primária.
        Schema::table('marcacoes', function (Blueprint $table) {
            $table->foreign('reagendada_de_id')->references('id')->on('marcacoes')->nullOnDelete();
        });

        // Garantia final contra marcações duplicadas (corridas entre pedidos simultâneos): um médico não pode
        // ter duas consultas activas a começar à mesma hora.
        DB::statement("CREATE UNIQUE INDEX marcacoes_medico_inicio_activas ON marcacoes (medico_id, inicio) WHERE estado IN ('pendente', 'confirmada')");
    }

    public function down(): void
    {
        Schema::dropIfExists('marcacoes');
    }
};
