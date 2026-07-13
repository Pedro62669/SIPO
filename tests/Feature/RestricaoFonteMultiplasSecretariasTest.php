<?php

namespace Tests\Feature;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Livewire\Admin\Parametrizacao;
use App\Models\FonteUnidadeRestricao;
use App\Models\Orcamento;
use App\Models\Subunidade;
use App\Models\Unidade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class RestricaoFonteMultiplasSecretariasTest extends TestCase
{
    use RefreshDatabase;

    private function novoOrcamento(): Orcamento
    {
        return Orcamento::create([
            'ano' => 2030,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Rascunho,
            'prazo_preenchimento' => Carbon::today()->addDays(30),
            'is_historico' => false,
        ]);
    }

    public function test_adiciona_restricao_para_varias_secretarias_de_uma_vez(): void
    {
        $u1 = Unidade::create(['codigo' => 1, 'descricao' => 'A']);
        $u2 = Unidade::create(['codigo' => 2, 'descricao' => 'B']);
        $u3 = Unidade::create(['codigo' => 3, 'descricao' => 'C']);
        $o = $this->novoOrcamento();

        Livewire::test(Parametrizacao::class, ['orcamentoId' => $o->id])
            ->set('restricaoFonteInicio', '1500')
            ->set('restricaoFonteFim', '1501')
            ->set('restricaoUnidadeIds', [$u1->id, $u2->id, $u3->id])
            ->call('addRestricaoFonte')
            ->assertHasNoErrors();

        $this->assertSame(3, FonteUnidadeRestricao::where('orcamento_id', $o->id)->count());
        foreach ([$u1, $u2, $u3] as $u) {
            $this->assertTrue(
                FonteUnidadeRestricao::where('orcamento_id', $o->id)
                    ->where('unidade_id', $u->id)
                    ->whereNull('subunidade_id')
                    ->where('fonte_recurso_inicio', '1500')
                    ->where('fonte_recurso_fim', '1501')
                    ->exists()
            );
        }
    }

    public function test_uma_secretaria_permite_subunidade_especifica(): void
    {
        $u = Unidade::create(['codigo' => 6, 'descricao' => 'Saúde']);
        $sub = Subunidade::create(['unidade_id' => $u->id, 'codigo' => 1, 'descricao' => 'FUNDO MUNICIPAL DE SAUDE']);
        $o = $this->novoOrcamento();

        Livewire::test(Parametrizacao::class, ['orcamentoId' => $o->id])
            ->set('restricaoFonteInicio', '1500')
            ->set('restricaoFonteFim', '1501')
            ->set('restricaoUnidadeIds', [$u->id])
            ->set('restricaoSubunidadeId', $sub->id)
            ->call('addRestricaoFonte')
            ->assertHasNoErrors();

        $this->assertTrue(
            FonteUnidadeRestricao::where('orcamento_id', $o->id)
                ->where('unidade_id', $u->id)
                ->where('subunidade_id', $sub->id)
                ->exists()
        );
    }

    public function test_varias_secretarias_ignoram_subunidade_especifica(): void
    {
        $u1 = Unidade::create(['codigo' => 6, 'descricao' => 'Saúde']);
        $u2 = Unidade::create(['codigo' => 7, 'descricao' => 'Educação']);
        $sub = Subunidade::create(['unidade_id' => $u1->id, 'codigo' => 1, 'descricao' => 'FUNDO']);
        $o = $this->novoOrcamento();

        Livewire::test(Parametrizacao::class, ['orcamentoId' => $o->id])
            ->set('restricaoFonteInicio', '1500')
            ->set('restricaoFonteFim', '1501')
            ->set('restricaoUnidadeIds', [$u1->id, $u2->id])
            ->set('restricaoSubunidadeId', $sub->id)
            ->call('addRestricaoFonte')
            ->assertHasNoErrors();

        // Com múltiplas secretarias, a subunidade é ignorada (todas ficam null).
        $this->assertSame(2, FonteUnidadeRestricao::where('orcamento_id', $o->id)->whereNull('subunidade_id')->count());
        $this->assertSame(0, FonteUnidadeRestricao::where('orcamento_id', $o->id)->whereNotNull('subunidade_id')->count());
    }

    public function test_exige_ao_menos_uma_secretaria(): void
    {
        $o = $this->novoOrcamento();

        Livewire::test(Parametrizacao::class, ['orcamentoId' => $o->id])
            ->set('restricaoFonteInicio', '1500')
            ->set('restricaoFonteFim', '1501')
            ->set('restricaoUnidadeIds', [])
            ->call('addRestricaoFonte')
            ->assertHasErrors('restricaoUnidadeIds');

        $this->assertSame(0, FonteUnidadeRestricao::where('orcamento_id', $o->id)->count());
    }

    public function test_nao_duplica_restricao_ao_adicionar_repetido(): void
    {
        $u = Unidade::create(['codigo' => 1, 'descricao' => 'A']);
        $o = $this->novoOrcamento();

        $componente = Livewire::test(Parametrizacao::class, ['orcamentoId' => $o->id])
            ->set('restricaoFonteInicio', '1500')
            ->set('restricaoFonteFim', '1501')
            ->set('restricaoUnidadeIds', [$u->id])
            ->call('addRestricaoFonte')
            ->assertHasNoErrors();

        // Reenvia a mesma faixa/secretaria: firstOrCreate não deve duplicar.
        $componente
            ->set('restricaoFonteInicio', '1500')
            ->set('restricaoFonteFim', '1501')
            ->set('restricaoUnidadeIds', [$u->id])
            ->call('addRestricaoFonte')
            ->assertHasNoErrors();

        $this->assertSame(1, FonteUnidadeRestricao::where('orcamento_id', $o->id)->count());
    }
}
