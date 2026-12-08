<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('instituicoes', function (Blueprint $table) {
            // Marcações do portal: confirmadas logo, ou pendentes até a instituição confirmar (ou o prazo acabar).
            $table->boolean('confirmacao_automatica')->default(false)->after('modo_conectividade');
            $table->unsignedSmallInteger('prazo_confirmacao_horas')->default(24)->after('confirmacao_automatica');
        });
    }

    public function down(): void
    {
        Schema::table('instituicoes', function (Blueprint $table) {
            $table->dropColumn(['confirmacao_automatica', 'prazo_confirmacao_horas']);
        });
    }
};
