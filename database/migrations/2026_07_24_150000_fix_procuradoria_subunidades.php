<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('unidades') || ! Schema::hasTable('subunidades')) {
            return;
        }

        $unidadeId = DB::table('unidades')->where('codigo', 2)->value('id');

        if (! $unidadeId) {
            return;
        }

        $agora = now();
        $subunidadeId = DB::table('subunidades')
            ->where('unidade_id', $unidadeId)
            ->where('codigo', 0)
            ->value('id');

        if ($subunidadeId) {
            DB::table('subunidades')->where('id', $subunidadeId)->update([
                'descricao' => 'PROCURADORIA JURIDICA DO MUNICIPIO',
                'is_fundo' => false,
                'updated_at' => $agora,
            ]);
        } else {
            $subunidadeId = DB::table('subunidades')->insertGetId([
                'unidade_id' => $unidadeId,
                'codigo' => 0,
                'descricao' => 'PROCURADORIA JURIDICA DO MUNICIPIO',
                'is_fundo' => false,
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);
        }

        $subunidadesIndevidas = DB::table('subunidades')
            ->where('unidade_id', $unidadeId)
            ->where('codigo', '<>', 0)
            ->pluck('id');

        if ($subunidadesIndevidas->isEmpty()) {
            return;
        }

        foreach ([
            'despesas_importadas',
            'fonte_unidade_restricoes',
            'parametrizacoes_secretaria',
            'loa_acoes',
            'loa_preenchimentos',
            'loa_sugestoes_dispensadas',
            'users',
        ] as $tabela) {
            if (Schema::hasTable($tabela) && Schema::hasColumn($tabela, 'subunidade_id')) {
                DB::table($tabela)
                    ->whereIn('subunidade_id', $subunidadesIndevidas)
                    ->update(['subunidade_id' => $subunidadeId]);
            }
        }

        DB::table('subunidades')
            ->whereIn('id', $subunidadesIndevidas)
            ->delete();
    }

    public function down(): void
    {
        // As subunidades removidas pertencem à Câmara e não devem ser
        // recriadas no cadastro da LOA municipal.
    }
};
