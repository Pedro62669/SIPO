<?php

namespace Tests\Feature;

use App\Enums\LoaAcaoStatus;
use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Models\FonteRecurso;
use App\Models\LoaAcao;
use App\Models\LoaPreenchimento;
use App\Models\Natureza;
use App\Models\Orcamento;
use App\Models\Receita;
use App\Models\Subunidade;
use App\Models\Unidade;
use App\Services\ObrasConsultaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ObrasSaldoFonteTest extends TestCase
{
    use RefreshDatabase;

    public function test_saldo_fonte_1708_separa_85_porcento_obras_e_15_porcento_desenvolvimento(): void
    {
        $unidade = Unidade::create(['codigo' => 11, 'descricao' => 'Agricultura']);
        $sub = Subunidade::create(['unidade_id' => $unidade->id, 'codigo' => 1, 'descricao' => 'SEDE', 'is_fundo' => false]);

        $orcamento = Orcamento::create([
            'ano' => 2030, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);

        $acao = LoaAcao::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $sub->id,
            'tipo_acao' => '1', 'nome' => 'Obra X', 'status' => LoaAcaoStatus::Ativa,
        ]);

        $fonte = FonteRecurso::create(['codigo' => '1708', 'descricao' => 'CFEM']);
        $natObra = Natureza::create(['codigo' => '4.4.90.51.00.00.00', 'descricao' => 'Obras e Instalações']);
        $natOutra = Natureza::create(['codigo' => '3.3.90.30.00.00.00', 'descricao' => 'Material de Consumo']);

        // Receita da fonte 1708 = R$ 1.000.000,00 (em centavos).
        Receita::create([
            'orcamento_id' => $orcamento->id, 'natureza_receita' => '1.7.2.1', 'descricao' => 'CFEM',
            'fonte_recurso' => '1708', 'valor' => 100000000, 'eh_deducao' => false,
        ]);

        // Alocado na LOA usando a fonte 1708 (valores em REAIS): obra 300.000 + outra natureza 200.000.
        LoaPreenchimento::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $sub->id,
            'loa_acao_id' => $acao->id, 'natureza_id' => $natObra->id, 'fonte_id' => $fonte->id, 'valor' => 300000,
        ]);
        LoaPreenchimento::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $sub->id,
            'loa_acao_id' => $acao->id, 'natureza_id' => $natOutra->id, 'fonte_id' => $fonte->id, 'valor' => 200000,
        ]);

        $saldo = app(ObrasConsultaService::class)->saldoFonte($orcamento->id, '1708');

        $this->assertNotNull($saldo);
        $this->assertSame(100000000, $saldo['receita_centavos']);
        $this->assertSame(85000000, $saldo['limite_obras_centavos']);
        $this->assertSame(15000000, $saldo['reserva_desenvolvimento_centavos']);
        // Sem o destino 17/1 no cenário, toda alocação entra na cota de 85%.
        $this->assertSame(50000000, $saldo['alocado_obras_centavos']);
        $this->assertSame(0, $saldo['alocado_desenvolvimento_centavos']);
        $this->assertSame(35000000, $saldo['saldo_obras_centavos']);
        $this->assertSame(15000000, $saldo['saldo_desenvolvimento_centavos']);
        // Totais gerais são preservados para compatibilidade.
        $this->assertSame(50000000, $saldo['alocado_centavos']);
        $this->assertSame(50000000, $saldo['saldo_centavos']);
    }

    public function test_alocacao_da_unidade_17_subunidade_1_consumindo_reserva_de_15_porcento(): void
    {
        $unidade = Unidade::create(['codigo' => 17, 'descricao' => 'Secretaria de Desenvolvimento']);
        $sub = Subunidade::create([
            'unidade_id' => $unidade->id,
            'codigo' => 1,
            'descricao' => 'Fundo Municipal de Desenvolvimento Econômico',
            'is_fundo' => true,
        ]);
        $orcamento = Orcamento::create([
            'ano' => 2030, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);
        $acao = LoaAcao::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $sub->id,
            'tipo_acao' => '1', 'nome' => 'Centro Econômico', 'status' => LoaAcaoStatus::Ativa,
        ]);
        $fonte = FonteRecurso::create(['codigo' => '1708', 'descricao' => 'CFEM']);
        $natureza = Natureza::create(['codigo' => '4.4.90.51.00.00.00', 'descricao' => 'Obras']);
        Receita::create([
            'orcamento_id' => $orcamento->id, 'natureza_receita' => '1.7.2.1',
            'descricao' => 'CFEM', 'fonte_recurso' => '1708', 'valor' => 100000000, 'eh_deducao' => false,
        ]);
        LoaPreenchimento::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $sub->id,
            'loa_acao_id' => $acao->id, 'natureza_id' => $natureza->id, 'fonte_id' => $fonte->id,
            'valor' => 100000,
        ]);

        $saldo = app(ObrasConsultaService::class)->saldoFonte($orcamento->id, '1708');

        $this->assertSame(10000000, $saldo['alocado_desenvolvimento_centavos']);
        $this->assertSame(5000000, $saldo['saldo_desenvolvimento_centavos']);
        $this->assertSame(0, $saldo['alocado_obras_centavos']);
    }

    public function test_saldo_fonte_inexistente_retorna_null(): void
    {
        $orcamento = Orcamento::create([
            'ano' => 2031, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);

        $this->assertNull(app(ObrasConsultaService::class)->saldoFonte($orcamento->id, '9999'));
    }
}
