<?php

namespace Tests\Unit\Models;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Models\Orcamento;
use App\Models\OrcamentoPrazo;
use App\Models\Unidade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrcamentoPodeEditarTest extends TestCase
{
    use RefreshDatabase;

    private function novaUnidade(int $codigo = 1, string $descricao = 'Unidade Teste'): Unidade
    {
        return Unidade::create([
            'codigo' => $codigo,
            'descricao' => $descricao,
        ]);
    }

    private function novoOrcamento(array $attrs = []): Orcamento
    {
        return Orcamento::create(array_merge([
            'ano' => 2030,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30),
            'is_historico' => false,
        ], $attrs));
    }

    public function test_loa_aberta_e_dentro_do_prazo_permite_edicao(): void
    {
        $unidade = $this->novaUnidade();
        $orcamento = $this->novoOrcamento();

        $this->assertTrue($orcamento->podeEditarPorUnidade($unidade->id));
    }

    public function test_loa_historica_nunca_e_editavel(): void
    {
        $unidade = $this->novaUnidade();
        $orcamento = $this->novoOrcamento(['is_historico' => true]);

        $this->assertFalse($orcamento->podeEditarPorUnidade($unidade->id));
    }

    public function test_loa_finalizada_nao_e_editavel_mesmo_dentro_do_prazo(): void
    {
        $unidade = $this->novaUnidade();
        $orcamento = $this->novoOrcamento(['status' => OrcamentoStatus::Finalizado]);

        $this->assertFalse($orcamento->podeEditarPorUnidade($unidade->id));
    }

    public function test_loa_aberta_com_prazo_passado_nao_e_editavel(): void
    {
        $unidade = $this->novaUnidade();
        $orcamento = $this->novoOrcamento([
            'prazo_preenchimento' => Carbon::today()->subDay(),
        ]);

        $this->assertFalse($orcamento->podeEditarPorUnidade($unidade->id));
    }

    public function test_loa_sem_prazo_definido_e_sempre_editavel_se_aberta(): void
    {
        $unidade = $this->novaUnidade();
        $orcamento = $this->novoOrcamento(['prazo_preenchimento' => null]);

        $this->assertTrue($orcamento->podeEditarPorUnidade($unidade->id));
    }

    public function test_prazo_estendido_para_unidade_prevalece_sobre_prazo_geral(): void
    {
        $unidade = $this->novaUnidade();
        $orcamento = $this->novoOrcamento([
            'prazo_preenchimento' => Carbon::today()->subDay(),
        ]);

        OrcamentoPrazo::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidade->id,
            'prazo_estendido' => Carbon::today()->addDays(7),
        ]);

        $this->assertTrue($orcamento->fresh()->podeEditarPorUnidade($unidade->id));
    }

    public function test_prazo_estendido_de_outra_unidade_nao_afeta_unidade_atual(): void
    {
        $unidadeA = $this->novaUnidade(1, 'A');
        $unidadeB = $this->novaUnidade(2, 'B');
        $orcamento = $this->novoOrcamento([
            'prazo_preenchimento' => Carbon::today()->subDay(),
        ]);

        OrcamentoPrazo::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidadeB->id,
            'prazo_estendido' => Carbon::today()->addDays(7),
        ]);

        $orcamento->refresh();

        $this->assertFalse($orcamento->podeEditarPorUnidade($unidadeA->id));
        $this->assertTrue($orcamento->podeEditarPorUnidade($unidadeB->id));
    }

    public function test_prazo_no_dia_de_hoje_ainda_permite_edicao(): void
    {
        $unidade = $this->novaUnidade();
        $orcamento = $this->novoOrcamento(['prazo_preenchimento' => Carbon::today()]);

        $this->assertTrue($orcamento->podeEditarPorUnidade($unidade->id));
    }

    public function test_prazo_final_para_unidade_retorna_estendido_quando_existe(): void
    {
        $unidade = $this->novaUnidade();
        $prazoEstendido = Carbon::today()->addDays(15);

        $orcamento = $this->novoOrcamento([
            'prazo_preenchimento' => Carbon::today()->addDays(5),
        ]);

        OrcamentoPrazo::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidade->id,
            'prazo_estendido' => $prazoEstendido,
        ]);

        $this->assertTrue(
            $orcamento->fresh()->prazoFinalParaUnidade($unidade->id)->isSameDay($prazoEstendido)
        );
    }
}
