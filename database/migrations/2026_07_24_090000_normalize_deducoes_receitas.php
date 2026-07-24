<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('receitas')) {
            return;
        }

        DB::table('receitas')
            ->select(['id', 'descricao', 'valor', 'valor_original', 'eh_deducao'])
            ->orderBy('id')
            ->chunkById(500, function ($receitas): void {
                foreach ($receitas as $receita) {
                    $descricao = Str::of((string) $receita->descricao)
                        ->ascii()
                        ->lower()
                        ->squish()
                        ->toString();

                    $ehDeducao = (bool) $receita->eh_deducao
                        || (int) $receita->valor < 0
                        || str_contains($descricao, 'deducao');

                    if (! $ehDeducao) {
                        continue;
                    }

                    // Recupera deduções que foram manualmente zeradas pela tela
                    // antiga usando o valor importado preservado no baseline.
                    $magnitude = abs((int) $receita->valor);
                    if ($magnitude === 0 && (int) $receita->valor_original !== 0) {
                        $magnitude = abs((int) $receita->valor_original);
                    }

                    DB::table('receitas')
                        ->where('id', $receita->id)
                        ->update([
                            'valor' => -$magnitude,
                            'valor_original' => 0,
                            'eh_deducao' => true,
                            'updated_at' => now(),
                        ]);
                }
            });
    }

    public function down(): void
    {
        // Migração de correção de dados: não é seguro inferir o sinal original.
    }
};
