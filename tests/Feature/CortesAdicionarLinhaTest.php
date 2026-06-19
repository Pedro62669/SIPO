<?php

namespace Tests\Feature;

use App\Enums\LoaAcaoStatus;
use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Livewire\Admin\CortesOrcamento;
use App\Models\FonteRecurso;
use App\Models\LoaAcao;
use App\Models\Natureza;
use App\Models\Orcamento;
use App\Models\Subunidade;
use App\Models\Unidade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class CortesAdicionarLinhaTest extends TestCase
{
    use RefreshDatabase;

    private function cenario(): array
    {
        $unidade = Unidade::create(['codigo' => 6, 'descricao' => 'Saúde']);
        $sub = Subunidade::create(['unidade_id' => $unidade->id, 'codigo' => 1, 'descricao' => 'FUNDO MUNICIPAL DE SAUDE', 'is_fundo' => true]);
        $orcamento = Orcamento::create([
            'ano' => 2030, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);
        $acao = LoaAcao::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $sub->id,
            'tipo_acao' => '2', 'nome' => 'Construção de UBS', 'status' => LoaAcaoStatus::Ativa,
        ]);
        $natureza = Natureza::create(['codigo' => '4.4.90.51', 'descricao' => 'Obras e Instalações']); // 4.4.* => investimento
        $fonte = FonteRecurso::create(['codigo' => '1500', 'descricao' => 'Recursos não Vinculados']);

        return compact('unidade', 'sub', 'orcamento', 'acao', 'natureza', 'fonte');
    }

    public function test_admin_adiciona_linha_de_loa(): void
    {
        ['unidade' => $u, 'sub' => $sub, 'orcamento' => $o, 'acao' => $acao, 'natureza' => $nat, 'fonte' => $fonte] = $this->cenario();

        Livewire::test(CortesOrcamento::class, ['orcamentoId' => $o->id])
            ->call('openAddLineModal')
            ->set('novaLinhaUnidadeId', $u->id)
            ->set('novaLinhaSubunidadeId', $sub->id)
            ->set('novaLinhaAcaoId', $acao->id)
            ->set('novaLinhaClassificacao', 'investimento')
            ->set('novaLinhaNaturezaId', $nat->id)
            ->set('novaLinhaFonteId', $fonte->id)
            ->set('novaLinhaValor', 5000)
            ->set('novaLinhaDetalhamento', 'Linha esquecida')
            ->call('salvarNovaLinha')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('loa_preenchimentos', [
            'orcamento_id' => $o->id,
            'unidade_id' => $u->id,
            'subunidade_id' => $sub->id,
            'loa_acao_id' => $acao->id,
            'natureza_id' => $nat->id,
            'fonte_id' => $fonte->id,
            'valor' => 5000,
        ]);
    }

    public function test_nao_permite_natureza_fora_da_classificacao(): void
    {
        ['unidade' => $u, 'sub' => $sub, 'orcamento' => $o, 'acao' => $acao, 'natureza' => $nat, 'fonte' => $fonte] = $this->cenario();

        Livewire::test(CortesOrcamento::class, ['orcamentoId' => $o->id])
            ->call('openAddLineModal')
            ->set('novaLinhaUnidadeId', $u->id)
            ->set('novaLinhaSubunidadeId', $sub->id)
            ->set('novaLinhaAcaoId', $acao->id)
            ->set('novaLinhaClassificacao', 'pessoal') // natureza é 4.4 (investimento)
            ->set('novaLinhaNaturezaId', $nat->id)
            ->set('novaLinhaFonteId', $fonte->id)
            ->set('novaLinhaValor', 5000)
            ->call('salvarNovaLinha')
            ->assertHasErrors('novaLinhaNaturezaId');

        $this->assertDatabaseCount('loa_preenchimentos', 0);
    }

    public function test_nao_duplica_natureza_e_fonte_na_mesma_acao(): void
    {
        ['unidade' => $u, 'sub' => $sub, 'orcamento' => $o, 'acao' => $acao, 'natureza' => $nat, 'fonte' => $fonte] = $this->cenario();

        $criar = fn () => Livewire::test(CortesOrcamento::class, ['orcamentoId' => $o->id])
            ->call('openAddLineModal')
            ->set('novaLinhaUnidadeId', $u->id)
            ->set('novaLinhaSubunidadeId', $sub->id)
            ->set('novaLinhaAcaoId', $acao->id)
            ->set('novaLinhaClassificacao', 'investimento')
            ->set('novaLinhaNaturezaId', $nat->id)
            ->set('novaLinhaFonteId', $fonte->id)
            ->set('novaLinhaValor', 5000)
            ->call('salvarNovaLinha');

        $criar()->assertHasNoErrors();
        $criar()->assertHasErrors('novaLinhaNaturezaId');

        $this->assertDatabaseCount('loa_preenchimentos', 1);
    }
}
