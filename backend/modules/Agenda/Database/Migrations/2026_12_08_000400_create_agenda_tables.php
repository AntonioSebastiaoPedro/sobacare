<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Modelo semanal de atendimento de cada médico (médico, instituição e unidade: só IDs de outros módulos).
        Schema::create('horarios', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('instituicao_id')->index();
            $table->uuid('medico_id');
            $table->uuid('unidade_id')->nullable();
            $table->unsignedTinyInteger('dia_semana'); // 1 = segunda … 7 = domingo (ISO-8601)
            $table->time('hora_inicio');
            $table->time('hora_fim');
            $table->unsignedSmallInteger('duracao_slot_min')->default(30);
            $table->string('modalidade', 20);
            $table->date('valido_de')->nullable();
            $table->date('valido_ate')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index(['medico_id', 'dia_semana']);
        });

        // Ausências do médico (férias, formação, urgência): não há vagas neste intervalo.
        Schema::create('bloqueios', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('instituicao_id')->index();
            $table->uuid('medico_id');
            $table->dateTime('inicio');
            $table->dateTime('fim');
            $table->string('motivo', 160)->nullable();
            $table->timestamps();
            $table->index(['medico_id', 'inicio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bloqueios');
        Schema::dropIfExists('horarios');
    }
};
