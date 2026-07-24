<?php

namespace Tests\Feature;

use App\Enums\LoaAcaoStatus;
use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Enums\TipoAcao;
use App\Livewire\Obras\PainelObras;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class ObrasCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    /**
     * @return array{
     *   obras: User,
     *   orcamento: Orcamento,
     *   unidade: Unidade,
     *   sub: Subunidade,
     *   acao: LoaAcao,
     *   natObra: Natureza,
     *   natOutra: Natureza,
     *   fonte: FonteRecurso,
     *   linhaObra: LoaPreenchimento
     * }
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
            'tipo_acao' => TipoAcao::Obras, 'nome' => 'Pavimentação de vias', 'status' => LoaAcaoStatus::Ativa,
        ]);

        $natObra = Natureza::create(['codigo' => '4.4.90.51.00.00.00', 'descricao' => 'Obras e Instalações']);
        $natOutra = Natureza::create(['codigo' => '3.1.90.11.00.00.00', 'descricao' => 'Vencimentos']);
        $fonte = FonteRecurso::create(['codigo' => '1708', 'descricao' => 'Convenios - Outros']);
        $fonteOutra = FonteRecurso::create(['codigo' => '1500', 'descricao' => 'Recursos não Vinculados']);
        Receita::create([
            'orcamento_id' => $orcamento->id,
            'natureza_receita' => '1.7.2.1',
            'descricao' => 'CFEM',
            'fonte_recurso' => '1708',
            'valor' => 10000000, // R$ 100.000,00; cota de obras = R$ 85.000,00.
            'eh_deducao' => false,
        ]);

        $linhaObra = LoaPreenchimento::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $sub->id,
            'loa_acao_id' => $acao->id, 'natureza_id' => $natObra->id, 'fonte_id' => $fonte->id,
            'valor' => 5000, 'detalhamento' => 'Trecho centro',
        ]);

        $obras = User::create([
            'name' => 'Setor de Obras', 'email' => 'obras-crud@teste.gov.br',
            'password' => bcrypt('x'), 'active' => true, 'is_principal' => false,
        ]);
        $obras->assignRole('obras');

        return compact('obras', 'orcamento', 'unidade', 'sub', 'acao', 'natObra', 'natOutra', 'fonte', 'fonteOutra', 'linhaObra');
    }

    public function test_obras_cria_linha_com_acao_existente(): void
    {
        $c = $this->cenario();
        $natImovel = Natureza::create(['codigo' => '4.4.90.61.00.00.00', 'descricao' => 'Aquisição de Imóveis']);

        Livewire::actingAs($c['obras'])
            ->test(PainelObras::class, ['fonte' => 'elaboracao', 'orcamento_id' => $c['orcamento']->id])
            ->call('openCreateModal')
            ->set('formUnidadeId', $c['unidade']->id)
            ->set('formSubunidadeId', $c['sub']->id)
            ->set('formAcaoId', $c['acao']->id)
            ->set('formNaturezaId', $natImovel->id)
            ->set('formFonteId', $c['fonte']->id)
            ->set('formValor', 12000)
            ->set('formDetalhamento', 'Novo trecho')
            ->call('salvarObra')
            ->assertHasNoErrors()
            ->assertSet('showFormModal', false);

        $this->assertDatabaseHas('loa_preenchimentos', [
            'orcamento_id' => $c['orcamento']->id,
            'loa_acao_id' => $c['acao']->id,
            'fonte_id' => $c['fonte']->id,
            'natureza_id' => $natImovel->id,
            'valor' => 12000,
            'detalhamento' => 'Novo trecho',
        ]);
    }

    public function test_obras_rejeita_fonte_diferente_de_1708(): void
    {
        $c = $this->cenario();

        Livewire::actingAs($c['obras'])
            ->test(PainelObras::class, ['fonte' => 'elaboracao', 'orcamento_id' => $c['orcamento']->id])
            ->call('openCreateModal')
            ->set('formUnidadeId', $c['unidade']->id)
            ->set('formSubunidadeId', $c['sub']->id)
            ->set('formAcaoId', $c['acao']->id)
            ->set('formNaturezaId', $c['natObra']->id)
            ->set('formFonteId', $c['fonteOutra']->id)
            ->set('formValor', 1000)
            ->call('salvarObra')
            ->assertHasErrors(['formFonteId']);
    }

    public function test_filtro_da_elaboracao_lista_secretaria_sem_obras(): void
    {
        $c = $this->cenario();
        $semObras = Unidade::create(['codigo' => 25, 'descricao' => 'Secretaria sem obras']);

        Livewire::actingAs($c['obras'])
            ->test(PainelObras::class, ['fonte' => 'elaboracao', 'orcamento_id' => $c['orcamento']->id])
            ->assertViewHas('unidades', fn ($unidades) => $unidades->contains('id', $semObras->id));
    }

    public function test_obras_rejeita_valor_acima_da_cota_de_85_porcento(): void
    {
        $c = $this->cenario();

        Livewire::actingAs($c['obras'])
            ->test(PainelObras::class, ['fonte' => 'elaboracao', 'orcamento_id' => $c['orcamento']->id])
            ->call('openCreateModal')
            ->set('formUnidadeId', $c['unidade']->id)
            ->set('formSubunidadeId', $c['sub']->id)
            ->set('formCriarAcao', true)
            ->set('formNovaAcaoNome', 'Obra acima do limite')
            ->set('formNaturezaId', $c['natObra']->id)
            ->set('formFonteId', $c['fonte']->id)
            ->set('formValor', 80001) // Já existem R$ 5.000,00: total passaria de R$ 85.000,00.
            ->call('salvarObra')
            ->assertHasErrors(['formValor']);

        $this->assertDatabaseMissing('loa_acoes', ['nome' => 'Obra acima do limite']);
    }

    public function test_obras_cria_linha_com_nova_acao_projeto(): void
    {
        $c = $this->cenario();

        Livewire::actingAs($c['obras'])
            ->test(PainelObras::class, ['fonte' => 'elaboracao', 'orcamento_id' => $c['orcamento']->id])
            ->call('openCreateModal')
            ->set('formUnidadeId', $c['unidade']->id)
            ->set('formSubunidadeId', $c['sub']->id)
            ->set('formCriarAcao', true)
            ->set('formNovaAcaoNome', 'Construção de escola rural')
            ->set('formNaturezaId', $c['natObra']->id)
            ->set('formFonteId', $c['fonte']->id)
            ->set('formValor', 80000)
            ->call('salvarObra')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('loa_acoes', [
            'orcamento_id' => $c['orcamento']->id,
            'nome' => 'Construção de escola rural',
            'tipo_acao' => TipoAcao::Obras->value,
            'status' => LoaAcaoStatus::Nova->value,
        ]);

        $acao = LoaAcao::where('nome', 'Construção de escola rural')->first();
        $this->assertNotNull($acao);
        $this->assertDatabaseHas('loa_preenchimentos', [
            'loa_acao_id' => $acao->id,
            'valor' => 80000,
        ]);
    }

    public function test_obras_rejeita_natureza_fora_de_obras(): void
    {
        $c = $this->cenario();

        Livewire::actingAs($c['obras'])
            ->test(PainelObras::class, ['fonte' => 'elaboracao', 'orcamento_id' => $c['orcamento']->id])
            ->call('openCreateModal')
            ->set('formUnidadeId', $c['unidade']->id)
            ->set('formSubunidadeId', $c['sub']->id)
            ->set('formAcaoId', $c['acao']->id)
            ->set('formNaturezaId', $c['natOutra']->id)
            ->set('formFonteId', $c['fonte']->id)
            ->set('formValor', 1000)
            ->call('salvarObra')
            ->assertHasErrors(['formNaturezaId']);
    }

    public function test_obras_edita_linha(): void
    {
        $c = $this->cenario();

        Livewire::actingAs($c['obras'])
            ->test(PainelObras::class, ['fonte' => 'elaboracao', 'orcamento_id' => $c['orcamento']->id])
            ->call('openEditModal', $c['linhaObra']->id)
            ->set('formValor', 7500)
            ->set('formDetalhamento', 'Trecho atualizado')
            ->call('salvarObra')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('loa_preenchimentos', [
            'id' => $c['linhaObra']->id,
            'valor' => 7500,
            'detalhamento' => 'Trecho atualizado',
        ]);
    }

    public function test_obras_exclui_linha(): void
    {
        $c = $this->cenario();

        Livewire::actingAs($c['obras'])
            ->test(PainelObras::class, ['fonte' => 'elaboracao', 'orcamento_id' => $c['orcamento']->id])
            ->call('excluirObra', $c['linhaObra']->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('loa_preenchimentos', ['id' => $c['linhaObra']->id]);
    }

    public function test_obras_nao_edita_em_orcamento_finalizado(): void
    {
        $c = $this->cenario();
        $c['orcamento']->update(['status' => OrcamentoStatus::Finalizado]);

        Livewire::actingAs($c['obras'])
            ->test(PainelObras::class, ['fonte' => 'elaboracao', 'orcamento_id' => $c['orcamento']->id])
            ->call('openCreateModal')
            ->assertSet('showFormModal', false);
    }
}
