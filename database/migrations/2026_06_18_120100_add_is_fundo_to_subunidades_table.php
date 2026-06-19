<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marca quais subunidades são fundos. Fundos ganham login próprio (username);
 * subunidades não-fundo (sede / departamentos) ficam sob o usuário principal.
 *
 * Heurística de backfill: todo fundo começa com "FUND" (FUNDO..., FUNDEB) e
 * nenhuma subunidade não-fundo contém isso. A coluna é editável pelo admin
 * para corrigir eventuais exceções.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subunidades', function (Blueprint $table) {
            $table->boolean('is_fundo')->default(false)->after('descricao');
        });

        DB::table('subunidades')
            ->where('descricao', 'like', 'FUND%')
            ->update(['is_fundo' => true]);
    }

    public function down(): void
    {
        Schema::table('subunidades', function (Blueprint $table) {
            $table->dropColumn('is_fundo');
        });
    }
};
