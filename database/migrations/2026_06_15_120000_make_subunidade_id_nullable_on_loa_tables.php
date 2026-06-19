<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Secretarias (unidades) sem subunidades preenchem a LOA diretamente no nível
 * da unidade — espelhando a parametrização, que já grava subunidade_id = null
 * nesse caso. Para isso, as tabelas de preenchimento precisam aceitar null.
 */
return new class extends Migration
{
    /**
     * @var array<int, string>
     */
    private array $tabelas = [
        'loa_acoes',
        'loa_preenchimentos',
        'loa_sugestoes_dispensadas',
    ];

    public function up(): void
    {
        foreach ($this->tabelas as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropForeign(['subunidade_id']);
                $table->unsignedBigInteger('subunidade_id')->nullable()->change();
                $table->foreign('subunidade_id')
                    ->references('id')->on('subunidades')
                    ->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tabelas as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropForeign(['subunidade_id']);
                $table->unsignedBigInteger('subunidade_id')->nullable(false)->change();
                $table->foreign('subunidade_id')
                    ->references('id')->on('subunidades')
                    ->cascadeOnDelete();
            });
        }
    }
};
