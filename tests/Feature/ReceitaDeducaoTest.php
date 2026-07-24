<?php

namespace Tests\Feature;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Models\Orcamento;
use App\Models\Receita;
use App\Services\ReceitaDisponivelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceitaDeducaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_total_soma_receitas_e_subtrai_deducoes_novas_e_legadas(): void
    {
        $orcamento = Orcamento::create([
            'ano' => 2029,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Rascunho,
            'is_historico' => false,
        ]);

        Receita::create([
            'orcamento_id' => $orcamento->id,
            'natureza_receita' => '1',
            'descricao' => 'Receita principal',
            'fonte_recurso' => '1500',
            'valor' => 1_000_000,
            'eh_deducao' => false,
        ]);
        // Novo formato: valor negativo e flag.
        Receita::create([
            'orcamento_id' => $orcamento->id,
            'natureza_receita' => '2',
            'descricao' => 'Dedução FPM',
            'fonte_recurso' => '1500',
            'valor' => -200_000,
            'eh_deducao' => true,
        ]);
        // Compatibilidade: registro legado positivo, identificado pela descrição.
        Receita::create([
            'orcamento_id' => $orcamento->id,
            'natureza_receita' => '3',
            'descricao' => 'Dedução ICMS',
            'fonte_recurso' => '1500',
            'valor' => 100_000,
            'eh_deducao' => false,
        ]);

        $service = app(ReceitaDisponivelService::class);

        $this->assertSame(
            700_000,
            $service->totalReceitaCentavosPorCodigoFonte($orcamento->id, '1500')
        );
        $this->assertSame(700_000, $service->totalReceitaCentavosOrcamento($orcamento->id));
    }

    public function test_total_negativo_nao_e_convertido_em_zero(): void
    {
        $orcamento = Orcamento::create([
            'ano' => 2029,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Rascunho,
            'is_historico' => false,
        ]);
        Receita::create([
            'orcamento_id' => $orcamento->id,
            'natureza_receita' => '2',
            'descricao' => 'Dedução isolada',
            'fonte_recurso' => '1500',
            'valor' => -50_000,
            'eh_deducao' => true,
        ]);

        $service = app(ReceitaDisponivelService::class);

        $this->assertSame(
            -50_000,
            $service->totalReceitaCentavosPorCodigoFonte($orcamento->id, '1500')
        );
        $this->assertSame(-50_000, $service->totalReceitaCentavosOrcamento($orcamento->id));
    }

    public function test_migration_recupera_deducao_zerada_usando_valor_original(): void
    {
        $orcamento = Orcamento::create([
            'ano' => 2029,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Rascunho,
            'is_historico' => false,
        ]);
        $receita = Receita::create([
            'orcamento_id' => $orcamento->id,
            'natureza_receita' => '2',
            'descricao' => 'Dedução ITR',
            'fonte_recurso' => '1500',
            'valor' => 0,
            'valor_original' => 5_100,
            'eh_deducao' => false,
        ]);

        $migration = require database_path(
            'migrations/2026_07_24_090000_normalize_deducoes_receitas.php'
        );
        $migration->up();

        $receita->refresh();
        $this->assertTrue($receita->eh_deducao);
        $this->assertSame(-5_100, (int) $receita->valor);
        $this->assertSame(0, (int) $receita->valor_original);
    }
}
