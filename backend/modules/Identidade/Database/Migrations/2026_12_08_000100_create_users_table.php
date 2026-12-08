<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nome');
            $table->string('email')->unique();
            $table->string('telefone', 20)->nullable()->unique();
            $table->string('password');
            // Papel global: utente (portal do utente), staff (portal da instituição; o papel lá dentro
            // vem do módulo Instituicoes) ou super_admin.
            $table->string('papel', 20)->index();
            $table->boolean('activo')->default(true);
            // Lei n.º 22/11: consentimento explícito no registo.
            $table->timestamp('consentimento_em')->nullable();
            $table->string('versao_termos', 20)->nullable();
            $table->jsonb('preferencias_notificacao')->nullable();
            $table->string('idioma', 10)->default('pt');
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('ultimo_acesso_em')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
