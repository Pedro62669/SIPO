<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receitas', function (Blueprint $table) {
            // Valor importado original (centavos). Fixo: a edição registra ajuste à parte.
            $table->bigInteger('valor_original')->nullable()->after('valor');
        });
    }

    public function down(): void
    {
        Schema::table('receitas', function (Blueprint $table) {
            $table->dropColumn('valor_original');
        });
    }
};
