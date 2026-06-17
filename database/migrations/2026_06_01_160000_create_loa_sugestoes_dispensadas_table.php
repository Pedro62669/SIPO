<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loa_sugestoes_dispensadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orcamento_id')->constrained('orcamentos')->cascadeOnDelete();
            $table->foreignId('unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->foreignId('subunidade_id')->constrained('subunidades')->cascadeOnDelete();
            $table->foreignId('loa_acao_id')->constrained('loa_acoes')->cascadeOnDelete();
            $table->foreignId('natureza_id')->constrained('naturezas')->cascadeOnDelete();
            $table->foreignId('fonte_id')->constrained('fontes_recurso')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['orcamento_id', 'loa_acao_id', 'natureza_id', 'fonte_id'],
                'loa_sugestoes_dispensadas_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loa_sugestoes_dispensadas');
    }
};
