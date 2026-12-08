<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ficha do paciente (quem é consultado). Pode ter conta (user_id, módulo Identidade) ou ser registado
        // pela recepção sem conta. Os dependentes (família) apontam para o titular.
        Schema::create('pacientes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('processo', 20)->unique(); // SOBA-000123
            $table->uuid('user_id')->nullable()->index();
            $table->uuid('titular_id')->nullable()->index();
            $table->string('parentesco', 30)->nullable();
            $table->string('nome');
            $table->string('bi', 20)->nullable()->unique();
            $table->date('data_nascimento')->nullable();
            $table->char('sexo', 1)->nullable();
            $table->string('telefone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('convenio', 80)->nullable();
            // Instituição que registou o paciente na recepção (null = registo pelo próprio utente).
            $table->uuid('registado_por_instituicao_id')->nullable();
            $table->timestamps();
        });

        // A auto-referência (dependente → titular) só pode ser criada depois da chave primária.
        Schema::table('pacientes', function (Blueprint $table) {
            $table->foreign('titular_id')->references('id')->on('pacientes')->nullOnDelete();
        });

        // Instituições onde o paciente já foi atendido ou registado: só estas vêem a ficha (protecção de dados).
        Schema::create('paciente_instituicao', function (Blueprint $table) {
            $table->foreignUuid('paciente_id')->constrained('pacientes')->cascadeOnDelete();
            $table->uuid('instituicao_id')->index();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['paciente_id', 'instituicao_id']);
        });

        DB::statement('CREATE SEQUENCE IF NOT EXISTS pacientes_processo_seq START 1000');
    }

    public function down(): void
    {
        DB::statement('DROP SEQUENCE IF EXISTS pacientes_processo_seq');
        Schema::dropIfExists('paciente_instituicao');
        Schema::dropIfExists('pacientes');
    }
};
