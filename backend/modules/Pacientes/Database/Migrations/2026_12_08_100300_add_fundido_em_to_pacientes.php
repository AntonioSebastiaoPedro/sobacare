<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ficha duplicada fundida noutra: fica arquivada e aponta para a que ficou (rasto da fusão).
        Schema::table('pacientes', function (Blueprint $table) {
            $table->uuid('fundido_em_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('pacientes', function (Blueprint $table) {
            $table->dropColumn('fundido_em_id');
        });
    }
};
