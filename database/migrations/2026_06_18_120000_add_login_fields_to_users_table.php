<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suporte a múltiplos logins por secretaria:
 *  - principal (login por e-mail) e fundos (login por username, sem e-mail);
 *  - cada usuário escopado a uma subunidade (null = principal / nível unidade).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('email');
            $table->boolean('is_principal')->default(false)->after('active');
            $table->foreignId('subunidade_id')->nullable()->after('unidade_id')
                ->constrained('subunidades')->nullOnDelete();

            // Fundos não possuem e-mail.
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subunidade_id');
            $table->dropColumn(['username', 'is_principal']);
            // Mantém email nullable no rollback para evitar falha com registros sem e-mail.
        });
    }
};
