<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Utentes à espera de uma vaga com um médico num intervalo de datas: avisados quando uma consulta vaga.
        Schema::create('lista_espera', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index(); // conta que se inscreveu (recebe o aviso)
            $table->uuid('paciente_id');
            $table->uuid('medico_id');
            $table->uuid('especialidade_id');
            $table->uuid('instituicao_id')->index();
            $table->string('modalidade', 20);
            $table->date('de');
            $table->date('ate');
            $table->timestamp('ultimo_aviso_em')->nullable();
            $table->timestamps();
            $table->unique(['paciente_id', 'medico_id']);
            $table->index(['medico_id', 'de', 'ate']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lista_espera');
    }
};
