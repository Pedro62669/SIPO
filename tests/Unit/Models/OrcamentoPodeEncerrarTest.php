<?php

namespace Tests\Unit\Models;

use App\Enums\EnvioOrcamentoStatus;
use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Enums\ParametrizacaoClassificacao;
use App\Models\EnvioOrcamento;
use App\Models\FonteRecurso;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Unidade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OrcamentoPodeEncerrarTest extends TestCase
{
    use RefreshDatabase;

    private function unidade(int $codigo): Unidade
    {
        return Unidade::create(['codigo' => $codigo, 'descricao' => "U{$codigo}"]);
    }

    private function orcamento(array $attrs = []): Orcamento
    {
        return Orcamento::create(array_merge([
            'ano' => 2030,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30),
            'is_historico' => false,
        ], $attrs));
    }

    private function envolver(Orcamento $orcamento, Unidade $unidade): void
    {
        $fonte = FonteRecurso::firstOrCreate(
            ['codigo' => '1500'],
            ['descricao' => 'Fonte 1500'],
        );

        ParametrizacaoSecretaria::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidade->id,
            'fonte_id' => $fonte->id,
            'classificacao' => ParametrizacaoClassificacao::Custeio,
            'valor_liberado' => 100_000_00,
        ]);
    }

    private function enviar(Orcamento $orcamento, Unidade $unidade): void
    {
        EnvioOrcamento::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidade->id,
            'status' => EnvioOrcamentoStatus::Enviado,
            'enviado_em' => now(),
        ]);
    }

    public function test_orcamento_finalizado_nao_pode_ser_encerrado_de_novo(): void
    {
        $orcamento = $this->orcamento(['status' => OrcamentoStatus::Finalizado]);
        $this->assertFalse($orcamento->podeEncerrar());
    }

    public function test_orcamento_historico_nao_pode_ser_encerrado(): void
    {
        $orcamento = $this->orcamento(['is_historico' => true]);
        $this->assertFalse($orcamento->podeEncerrar());
    }

    public function test_sem_secretarias_envolvidas_e_dentro_do_prazo_nao_pode_encerrar(): void
    {
        $orcamento = $this->orcamento();
        $this->assertFalse($orcamento->podeEncerrar());
    }

    public function test_prazo_expirado_permite_encerrar_mesmo_sem_envios(): void
    {
        $orcamento = $this->orcamento(['prazo_preenchimento' => Carbon::today()->subDay()]);
        $unidade = $this->unidade(1);
        $this->envolver($orcamento, $unidade);

        $this->assertTrue($orcamento->fresh()->podeEncerrar());
    }

    public function test_envolvidas_com_envio_pendente_dentro_do_prazo_nao_pode_encerrar(): void
    {
        $orcamento = $this->orcamento();
        $a = $this->unidade(1);
        $b = $this->unidade(2);
        $this->envolver($orcamento, $a);
        $this->envolver($orcamento, $b);
        $this->enviar($orcamento, $a);

        $this->assertFalse($orcamento->fresh()->podeEncerrar());
        $this->assertSame(1, $orcamento->fresh()->unidadesPendentesEnvioIds()->count());
    }

    public function test_todas_envolvidas_enviadas_permite_encerrar_dentro_do_prazo(): void
    {
        $orcamento = $this->orcamento();
        $a = $this->unidade(1);
        $b = $this->unidade(2);
        $this->envolver($orcamento, $a);
        $this->envolver($orcamento, $b);
        $this->enviar($orcamento, $a);
        $this->enviar($orcamento, $b);

        $this->assertTrue($orcamento->fresh()->podeEncerrar());
    }
}
