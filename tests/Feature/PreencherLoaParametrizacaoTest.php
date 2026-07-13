<?php

namespace Tests\Feature;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Livewire\Usuario\PreencherLoa;
use App\Models\Acao;
use App\Models\DespesaImportada;
use App\Models\FonteRecurso;
use App\Models\LoaAcao;
use App\Models\LoaSugestaoDispensada;
use App\Models\Natureza;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Programa;
use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class PreencherLoaParametrizacaoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    /**
     * Monta um cenário mínimo com uma ação da LOA e uma despesa sugerida
     * (natureza + fonte), retornando os ids necessários para o teste.
     *
     * @return array{user: User, orcamento: Orcamento, loaAcao: LoaAcao, despesa: DespesaImportada}
     */
    private function cenarioComSugestao(): array
    {
        $unidade = Unidade::create(['codigo' => 9, 'descricao' => 'Secretaria']);
        $subunidade = Subunidade::create([
            'unidade_id' => $unidade->id, 'codigo' => 1, 'descricao' => 'SEDE', 'is_fundo' => false,
        ]);

        $orcamento = Orcamento::create([
            'ano' => 2030, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);

        $programa = Programa::create(['codigo' => 1, 'descricao' => 'Programa']);
        $acaoOriginal = Acao::create(['programa_id' => $programa->id, 'codigo' => 1, 'descricao' => 'Ação']);
        $natureza = Natureza::create(['codigo' => '3.1.90.11.00.00.00', 'descricao' => 'Vencimentos']);
        $fonte = FonteRecurso::create(['codigo' => '1500', 'descricao' => 'Recursos não Vinculados']);

        $loaAcao = LoaAcao::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id,
            'acao_original_id' => $acaoOriginal->id,
            'nome' => 'Ação de teste',
        ]);

        $despesa = DespesaImportada::create([
            'orcamento_id' => $orcamento->id,
            'ano' => 2029,
            'natureza_id' => $natureza->id,
            'fonte_id' => $fonte->id,
            'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id,
            'programa_id' => $programa->id,
            'acao_id' => $acaoOriginal->id,
            'valor_inicial' => 50000,
        ]);

        $principal = User::factory()->principal()->create(['unidade_id' => $unidade->id]);
        $principal->assignRole('usuario');

        return [
            'user' => $principal,
            'orcamento' => $orcamento,
            'loaAcao' => $loaAcao,
            'despesa' => $despesa,
            'subunidade' => $subunidade,
            'fonte' => $fonte,
        ];
    }

    public function test_sinaliza_fonte_errada_quando_nao_ha_parametrizacao(): void
    {
        $c = $this->cenarioComSugestao();

        // Sem ParametrizacaoSecretaria para a fonte/classificação: motivo "fonte".
        Livewire::actingAs($c['user'])
            ->test(PreencherLoa::class, ['orcamentoId' => $c['orcamento']->id])
            ->set("sugestaoValores.{$c['loaAcao']->id}.{$c['despesa']->id}", 1000)
            ->call('salvarSugestoes', $c['loaAcao']->id)
            ->assertHasErrors("sugestaoValores.{$c['loaAcao']->id}")
            ->assertSet("sugestoesSemParametrizacao.{$c['loaAcao']->id}.{$c['despesa']->id}", 'fonte');
    }

    public function test_sinaliza_falta_de_valor_quando_parametrizacao_zerada(): void
    {
        $c = $this->cenarioComSugestao();

        // Parametrização existe, mas com valor liberado zero: motivo "valor".
        ParametrizacaoSecretaria::create([
            'orcamento_id' => $c['orcamento']->id,
            'unidade_id' => $c['user']->unidade_id,
            'subunidade_id' => $c['subunidade']->id,
            'fonte_id' => $c['fonte']->id,
            'classificacao' => 'pessoal',
            'valor_liberado' => 0,
        ]);

        Livewire::actingAs($c['user'])
            ->test(PreencherLoa::class, ['orcamentoId' => $c['orcamento']->id])
            ->set("sugestaoValores.{$c['loaAcao']->id}.{$c['despesa']->id}", 1000)
            ->call('salvarSugestoes', $c['loaAcao']->id)
            ->assertHasErrors("sugestaoValores.{$c['loaAcao']->id}")
            ->assertSet("sugestoesSemParametrizacao.{$c['loaAcao']->id}.{$c['despesa']->id}", 'valor');
    }

    /**
     * Cenário com LOA histórica: a despesa do orçamento anterior vira sugestão
     * pré-carregada, exibida na tela e passível de ser dispensada/restaurada.
     *
     * @return array{user: User, orcamento: Orcamento, loaAcao: LoaAcao, despesa: DespesaImportada, natureza: Natureza, fonte: FonteRecurso, subunidade: Subunidade}
     */
    private function cenarioComHistorico(): array
    {
        $unidade = Unidade::create(['codigo' => 9, 'descricao' => 'Secretaria']);
        $subunidade = Subunidade::create([
            'unidade_id' => $unidade->id, 'codigo' => 1, 'descricao' => 'SEDE', 'is_fundo' => false,
        ]);

        $orcamento = Orcamento::create([
            'ano' => 2030, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);
        $historico = Orcamento::create([
            'ano' => 2029, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Finalizado,
            'is_historico' => true,
        ]);

        $programa = Programa::create(['codigo' => 1, 'descricao' => 'Programa']);
        $acaoOriginal = Acao::create(['programa_id' => $programa->id, 'codigo' => 1, 'descricao' => 'Ação']);
        $natureza = Natureza::create(['codigo' => '3.1.90.11.00.00.00', 'descricao' => 'Vencimentos']);
        $fonte = FonteRecurso::create(['codigo' => '1500', 'descricao' => 'Recursos não Vinculados']);

        $loaAcao = LoaAcao::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id,
            'acao_original_id' => $acaoOriginal->id,
            'nome' => 'Ação de teste',
        ]);

        $despesa = DespesaImportada::create([
            'orcamento_id' => $historico->id,
            'ano' => 2029,
            'natureza_id' => $natureza->id,
            'fonte_id' => $fonte->id,
            'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id,
            'programa_id' => $programa->id,
            'acao_id' => $acaoOriginal->id,
            'valor_inicial' => 50000,
        ]);

        $principal = User::factory()->principal()->create(['unidade_id' => $unidade->id]);
        $principal->assignRole('usuario');

        return [
            'user' => $principal,
            'orcamento' => $orcamento,
            'loaAcao' => $loaAcao,
            'despesa' => $despesa,
            'natureza' => $natureza,
            'fonte' => $fonte,
            'subunidade' => $subunidade,
        ];
    }

    public function test_mostra_aviso_quando_nao_ha_fonte_parametrizada(): void
    {
        // cenarioComHistorico não cria parametrização: nenhuma fonte válida para a
        // classificação, então a sugestão exibe o aviso e o lançamento é bloqueado.
        $c = $this->cenarioComHistorico();

        Livewire::actingAs($c['user'])
            ->test(PreencherLoa::class, ['orcamentoId' => $c['orcamento']->id])
            ->assertSee('Nenhuma fonte parametrizada para esta classificação')
            ->set("sugestaoValores.{$c['loaAcao']->id}.{$c['despesa']->id}", 1000)
            ->call('salvarSugestoes', $c['loaAcao']->id)
            ->assertHasErrors("sugestaoValores.{$c['loaAcao']->id}")
            ->assertSet("sugestoesSemParametrizacao.{$c['loaAcao']->id}.{$c['despesa']->id}", 'fonte');
    }

    public function test_dropdown_oferece_apenas_fontes_parametrizadas(): void
    {
        $c = $this->cenarioComHistorico();

        // Fonte parametrizada (pessoal) que deve ser oferecida no select.
        $fonteNova = FonteRecurso::create(['codigo' => '1502', 'descricao' => 'Fonte parametrizada']);
        ParametrizacaoSecretaria::create([
            'orcamento_id' => $c['orcamento']->id,
            'unidade_id' => $c['user']->unidade_id,
            'subunidade_id' => $c['subunidade']->id,
            'fonte_id' => $fonteNova->id,
            'classificacao' => 'pessoal',
            'valor_liberado' => 500000,
        ]);

        // A fonte original (1500) não é parametrizada, então a linha inicia
        // pedindo para escolher uma fonte válida — e a 1502 é oferecida no select.
        Livewire::actingAs($c['user'])
            ->test(PreencherLoa::class, ['orcamentoId' => $c['orcamento']->id])
            ->assertSee('1502')
            ->assertSee('Escolha uma fonte da lista para lançar')
            ->assertDontSee('Nenhuma fonte parametrizada para esta classificação');
    }

    public function test_escolher_fonte_valida_no_dropdown_permite_lancar(): void
    {
        $c = $this->cenarioComHistorico();

        $fonteNova = FonteRecurso::create(['codigo' => '1502', 'descricao' => 'Fonte parametrizada']);
        ParametrizacaoSecretaria::create([
            'orcamento_id' => $c['orcamento']->id,
            'unidade_id' => $c['user']->unidade_id,
            'subunidade_id' => $c['subunidade']->id,
            'fonte_id' => $fonteNova->id,
            'classificacao' => 'pessoal',
            'valor_liberado' => 500000,
        ]);

        // Ao escolher a fonte válida no select, o lançamento passa.
        Livewire::actingAs($c['user'])
            ->test(PreencherLoa::class, ['orcamentoId' => $c['orcamento']->id])
            ->set("sugestaoFontes.{$c['loaAcao']->id}.{$c['despesa']->id}", $fonteNova->id)
            ->set("sugestaoValores.{$c['loaAcao']->id}.{$c['despesa']->id}", 1000)
            ->call('salvarSugestoes', $c['loaAcao']->id)
            ->assertHasNoErrors("sugestaoValores.{$c['loaAcao']->id}");

        $this->assertDatabaseHas('loa_preenchimentos', [
            'loa_acao_id' => $c['loaAcao']->id,
            'natureza_id' => $c['natureza']->id,
            'fonte_id' => $fonteNova->id,
            'valor' => 1000,
        ]);
    }

    public function test_restaura_sugestao_dispensada(): void
    {
        $c = $this->cenarioComHistorico();

        $component = Livewire::actingAs($c['user'])
            ->test(PreencherLoa::class, ['orcamentoId' => $c['orcamento']->id]);

        // A sugestão da LOA anterior aparece inicialmente.
        $component->assertSee($c['natureza']->codigo);

        // Ao dispensar, some da lista e vira registro de dispensa.
        $component->call('dispensarSugestao', $c['loaAcao']->id, $c['despesa']->id);
        $this->assertDatabaseHas('loa_sugestoes_dispensadas', [
            'orcamento_id' => $c['orcamento']->id,
            'loa_acao_id' => $c['loaAcao']->id,
        ]);

        // Restaurar apaga o registro de dispensa e a linha volta a aparecer.
        $dispensada = LoaSugestaoDispensada::firstOrFail();
        $component->call('restaurarSugestao', $c['loaAcao']->id, $dispensada->id)
            ->assertSee($c['natureza']->codigo);

        $this->assertDatabaseMissing('loa_sugestoes_dispensadas', ['id' => $dispensada->id]);
    }

    public function test_trocar_fonte_da_sugestao_lanca_com_fonte_nova(): void
    {
        $c = $this->cenarioComHistorico();

        // Fonte nova, parametrizada para a classificação da natureza (pessoal).
        $fonteNova = FonteRecurso::create(['codigo' => '1501', 'descricao' => 'Outros Recursos não Vinculados']);
        ParametrizacaoSecretaria::create([
            'orcamento_id' => $c['orcamento']->id,
            'unidade_id' => $c['user']->unidade_id,
            'subunidade_id' => $c['subunidade']->id,
            'fonte_id' => $fonteNova->id,
            'classificacao' => 'pessoal',
            'valor_liberado' => 500000,
        ]);

        Livewire::actingAs($c['user'])
            ->test(PreencherLoa::class, ['orcamentoId' => $c['orcamento']->id])
            ->set("sugestaoValores.{$c['loaAcao']->id}.{$c['despesa']->id}", 1000)
            ->set("sugestaoFontes.{$c['loaAcao']->id}.{$c['despesa']->id}", $fonteNova->id)
            ->call('salvarSugestoes', $c['loaAcao']->id)
            ->assertHasNoErrors("sugestaoValores.{$c['loaAcao']->id}");

        // Linha criada com a fonte nova (não a original).
        $this->assertDatabaseHas('loa_preenchimentos', [
            'loa_acao_id' => $c['loaAcao']->id,
            'natureza_id' => $c['natureza']->id,
            'fonte_id' => $fonteNova->id,
            'valor' => 1000,
        ]);
        $this->assertDatabaseMissing('loa_preenchimentos', [
            'loa_acao_id' => $c['loaAcao']->id,
            'fonte_id' => $c['fonte']->id,
        ]);

        // A sugestão original (fonte antiga) é dispensada para não reaparecer.
        $this->assertDatabaseHas('loa_sugestoes_dispensadas', [
            'loa_acao_id' => $c['loaAcao']->id,
            'natureza_id' => $c['natureza']->id,
            'fonte_id' => $c['fonte']->id,
        ]);
    }

    public function test_parametrizacao_geral_cobre_qualquer_classificacao(): void
    {
        // Cenário de Investimento (4.4.90.x) com a fonte parametrizada como 'geral'
        // (coringa). A linha deve ser lançável mesmo sem parametrização específica
        // de "investimento".
        $unidade = Unidade::create(['codigo' => 9, 'descricao' => 'Secretaria']);
        $subunidade = Subunidade::create([
            'unidade_id' => $unidade->id, 'codigo' => 1, 'descricao' => 'SEDE', 'is_fundo' => false,
        ]);
        $orcamento = Orcamento::create([
            'ano' => 2030, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);
        $historico = Orcamento::create([
            'ano' => 2029, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Finalizado,
            'is_historico' => true,
        ]);

        $programa = Programa::create(['codigo' => 1, 'descricao' => 'Programa']);
        $acaoOriginal = Acao::create(['programa_id' => $programa->id, 'codigo' => 1, 'descricao' => 'Ação']);
        $natureza = Natureza::create(['codigo' => '4.4.90.61.00.00.00', 'descricao' => 'Aquisição de Imóveis']);
        $fonte = FonteRecurso::create(['codigo' => '1500', 'descricao' => 'Recursos não Vinculados']);

        $loaAcao = LoaAcao::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id, 'acao_original_id' => $acaoOriginal->id, 'nome' => 'Obras',
        ]);
        $despesa = DespesaImportada::create([
            'orcamento_id' => $historico->id, 'ano' => 2029,
            'natureza_id' => $natureza->id, 'fonte_id' => $fonte->id,
            'unidade_id' => $unidade->id, 'subunidade_id' => $subunidade->id,
            'programa_id' => $programa->id, 'acao_id' => $acaoOriginal->id, 'valor_inicial' => 50000,
        ]);

        ParametrizacaoSecretaria::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id, 'fonte_id' => $fonte->id,
            'classificacao' => 'geral', 'valor_liberado' => 500000,
        ]);

        $principal = User::factory()->principal()->create(['unidade_id' => $unidade->id]);
        $principal->assignRole('usuario');

        Livewire::actingAs($principal)
            ->test(PreencherLoa::class, ['orcamentoId' => $orcamento->id])
            ->assertDontSee('Nenhuma fonte parametrizada para esta classificação')
            ->set("sugestaoValores.{$loaAcao->id}.{$despesa->id}", 1000)
            ->call('salvarSugestoes', $loaAcao->id)
            ->assertHasNoErrors("sugestaoValores.{$loaAcao->id}");

        $this->assertDatabaseHas('loa_preenchimentos', [
            'loa_acao_id' => $loaAcao->id,
            'natureza_id' => $natureza->id,
            'fonte_id' => $fonte->id,
            'valor' => 1000,
        ]);
    }

    public function test_nao_sinaliza_quando_ha_parametrizacao(): void
    {
        $c = $this->cenarioComSugestao();

        ParametrizacaoSecretaria::create([
            'orcamento_id' => $c['orcamento']->id,
            'unidade_id' => $c['user']->unidade_id,
            'subunidade_id' => $c['subunidade']->id,
            'fonte_id' => $c['fonte']->id,
            'classificacao' => 'pessoal',
            'valor_liberado' => 500000,
        ]);

        Livewire::actingAs($c['user'])
            ->test(PreencherLoa::class, ['orcamentoId' => $c['orcamento']->id])
            ->set("sugestaoValores.{$c['loaAcao']->id}.{$c['despesa']->id}", 1000)
            ->call('salvarSugestoes', $c['loaAcao']->id)
            ->assertHasNoErrors("sugestaoValores.{$c['loaAcao']->id}")
            ->assertSet('sugestoesSemParametrizacao', []);
    }
}
