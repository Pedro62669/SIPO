<?php

namespace Tests\Feature;

use App\Enums\LoaAcaoStatus;
use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Livewire\Obras\CortesObras;
use App\Models\FonteRecurso;
use App\Models\LoaAcao;
use App\Models\LoaPreenchimento;
use App\Models\Natureza;
use App\Models\Orcamento;
use App\Models\Receita;
use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class ObrasCortesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    /**
     * Cenário: um orçamento em elaboração com uma linha de obra (natureza de
     * obras) e uma linha fora de obras (pessoal), ambas na mesma secretaria.
     *
     * @return array{obras: User, orcamento: Orcamento, linhaObra: LoaPreenchimento, linhaOutra: LoaPreenchimento}
     */
    private function cenario(): array
    {
        $unidade = Unidade::create(['codigo' => 11, 'descricao' => 'Agricultura']);
        $sub = Subunidade::create(['unidade_id' => $unidade->id, 'codigo' => 1, 'descricao' => 'SEDE', 'is_fundo' => false]);

        $orcamento = Orcamento::create([
            'ano' => 2030, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);

        $acao = LoaAcao::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $sub->id,
            'tipo_acao' => '1', 'nome' => 'Pavimentação de vias', 'status' => LoaAcaoStatus::Ativa,
        ]);

        // Natureza de obras (uma das do painel) e uma fora de obras.
        $natObra = Natureza::create(['codigo' => '4.4.90.51.00.00.00', 'descricao' => 'Obras e Instalações']);
        $natOutra = Natureza::create(['codigo' => '3.1.90.11.00.00.00', 'descricao' => 'Vencimentos']);
        $fonte = FonteRecurso::create(['codigo' => '1500', 'descricao' => 'Recursos não Vinculados']);

        $linhaObra = LoaPreenchimento::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $sub->id,
            'loa_acao_id' => $acao->id, 'natureza_id' => $natObra->id, 'fonte_id' => $fonte->id, 'valor' => 5000,
        ]);
        $linhaOutra = LoaPreenchimento::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $sub->id,
            'loa_acao_id' => $acao->id, 'natureza_id' => $natOutra->id, 'fonte_id' => $fonte->id, 'valor' => 8000,
        ]);

        $obras = User::create([
            'name' => 'Setor de Obras', 'email' => 'obras@teste.gov.br',
            'password' => bcrypt('x'), 'active' => true, 'is_principal' => false,
        ]);
        $obras->assignRole('obras');

        return compact('obras', 'orcamento', 'linhaObra', 'linhaOutra');
    }

    public function test_obras_aplica_corte_em_linha_de_obra(): void
    {
        ['obras' => $obras, 'orcamento' => $o, 'linhaObra' => $linha] = $this->cenario();

        Livewire::actingAs($obras)->test(CortesObras::class, ['orcamentoId' => $o->id])
            ->call('openCorteModal', $linha->id, 'corte')
            ->assertSet('cortePreenchimentoId', $linha->id)
            ->set('corteNovoValor', 3000)
            ->call('aplicarCorte')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('loa_preenchimentos', ['id' => $linha->id, 'valor' => 3000]);
        $this->assertDatabaseHas('cortes', [
            'loa_preenchimento_id' => $linha->id,
            'tipo' => 'corte',
            'valor_original' => 5000,
            'valor_cortado' => 3000,
        ]);
    }

    public function test_obras_aplica_aditivo_em_linha_de_obra(): void
    {
        ['obras' => $obras, 'orcamento' => $o, 'linhaObra' => $linha] = $this->cenario();

        Livewire::actingAs($obras)->test(CortesObras::class, ['orcamentoId' => $o->id])
            ->call('openCorteModal', $linha->id, 'aditivo')
            ->set('corteNovoValor', 9000)
            ->call('aplicarCorte')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('loa_preenchimentos', ['id' => $linha->id, 'valor' => 9000]);
        $this->assertDatabaseHas('cortes', ['loa_preenchimento_id' => $linha->id, 'tipo' => 'aditivo']);
    }

    public function test_obras_bloqueia_aditivo_que_ultrapassa_cota_de_85_porcento_da_1708(): void
    {
        ['obras' => $obras, 'orcamento' => $o, 'linhaObra' => $linha] = $this->cenario();
        $fonte1708 = FonteRecurso::create(['codigo' => '1708', 'descricao' => 'CFEM']);
        $linha->update(['fonte_id' => $fonte1708->id]);
        Receita::create([
            'orcamento_id' => $o->id,
            'natureza_receita' => '1.7.2.1',
            'descricao' => 'CFEM',
            'fonte_recurso' => '1708',
            'valor' => 1000000, // R$ 10.000,00; limite de obras = R$ 8.500,00.
            'eh_deducao' => false,
        ]);

        Livewire::actingAs($obras)->test(CortesObras::class, ['orcamentoId' => $o->id])
            ->call('openCorteModal', $linha->id, 'aditivo')
            ->set('corteNovoValor', 9000)
            ->call('aplicarCorte')
            ->assertHasErrors(['corteNovoValor']);

        $this->assertDatabaseHas('loa_preenchimentos', ['id' => $linha->id, 'valor' => 5000]);
    }

    public function test_obras_nao_corta_linha_fora_de_obras(): void
    {
        ['obras' => $obras, 'orcamento' => $o, 'linhaOutra' => $outra] = $this->cenario();

        // Mesmo forçando o id de uma linha que não é obra, o escopo de natureza barra.
        $this->expectException(ModelNotFoundException::class);

        Livewire::actingAs($obras)->test(CortesObras::class, ['orcamentoId' => $o->id])
            ->set('cortePreenchimentoId', $outra->id)
            ->set('corteTipo', 'corte')
            ->set('corteNovoValor', 100)
            ->call('aplicarCorte');
    }

    public function test_linha_fora_de_obras_nao_aparece_na_listagem(): void
    {
        ['obras' => $obras, 'orcamento' => $o, 'linhaObra' => $linha, 'linhaOutra' => $outra] = $this->cenario();

        Livewire::actingAs($obras)->test(CortesObras::class, ['orcamentoId' => $o->id])
            ->assertSee('Pavimentação de vias')
            ->assertViewHas('linhas', fn ($linhas) => $linhas->pluck('id')->contains($linha->id)
                && ! $linhas->pluck('id')->contains($outra->id));
    }
}
