<?php

namespace Tests\Feature;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Livewire\Admin\Parametrizacao;
use App\Livewire\Usuario\PreencherLoa;
use App\Models\Acao;
use App\Models\DespesaImportada;
use App\Models\FonteRecurso;
use App\Models\LoaAcao;
use App\Models\LoaPreenchimento;
use App\Models\Natureza;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Programa;
use App\Models\Receita;
use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class OrcamentoLivreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_admin_libera_orcamento_livre_para_unidade_com_multiplas_subunidades(): void
    {
        [$unidade] = $this->criarUnidadeComDuasSubunidades();
        $orcamento = $this->criarOrcamento();
        $fonte = FonteRecurso::create([
            'codigo' => '1500',
            'descricao' => 'Recursos não Vinculados',
        ]);
        Receita::create([
            'orcamento_id' => $orcamento->id,
            'natureza_receita' => '1.0.0.0.00.0.0.00',
            'descricao' => 'Receita',
            'fonte_recurso' => '1500',
            'valor' => 1_000_000,
        ]);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        Livewire::actingAs($admin)
            ->test(Parametrizacao::class, ['orcamentoId' => $orcamento->id])
            ->set('paramUnidadeId', $unidade->id)
            ->assertSee('ORÇAMENTO LIVRE')
            ->set('paramSubunidadeId', Parametrizacao::ORCAMENTO_LIVRE)
            ->set('paramFonteId', $fonte->id)
            ->set('paramClassificacao', 'pessoal')
            ->set('paramValorLiberado', 100_000)
            ->call('addParametrizacao')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('parametrizacoes_secretaria', [
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidade->id,
            'subunidade_id' => null,
            'fonte_id' => $fonte->id,
            'classificacao' => 'pessoal',
            'valor_liberado' => 100_000,
        ]);
    }

    public function test_procuradoria_exibe_somente_a_subunidade_zero_sem_orcamento_livre(): void
    {
        $procuradoria = Unidade::create([
            'codigo' => 2,
            'descricao' => 'PROCURADORIA JURIDICA DO MUNICIPIO',
        ]);
        Subunidade::create([
            'unidade_id' => $procuradoria->id,
            'codigo' => 0,
            'descricao' => 'PROCURADORIA JURIDICA DO MUNICIPIO',
        ]);
        Subunidade::create([
            'unidade_id' => $procuradoria->id,
            'codigo' => 1,
            'descricao' => 'DEPTO DE PESSOAL',
        ]);
        $orcamento = $this->criarOrcamento();
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        Livewire::actingAs($admin)
            ->test(Parametrizacao::class, ['orcamentoId' => $orcamento->id])
            ->set('paramUnidadeId', $procuradoria->id)
            ->assertSee('0 — PROCURADORIA JURIDICA DO MUNICIPIO')
            ->assertDontSee('DEPTO DE PESSOAL')
            ->assertDontSee('ORÇAMENTO LIVRE');
    }

    public function test_saldo_livre_e_compartilhado_entre_as_subunidades(): void
    {
        [$unidade, $subA, $subB] = $this->criarUnidadeComDuasSubunidades();
        $orcamento = $this->criarOrcamento();
        $programa = Programa::create(['codigo' => 1, 'descricao' => 'Programa']);
        $acaoOriginal = Acao::create([
            'programa_id' => $programa->id,
            'codigo' => 1,
            'descricao' => 'Ação',
        ]);
        $natureza = Natureza::create([
            'codigo' => '3.1.90.11.00.00.00',
            'descricao' => 'Vencimentos',
        ]);
        $fonte = FonteRecurso::create([
            'codigo' => '1500',
            'descricao' => 'Recursos não Vinculados',
        ]);

        ParametrizacaoSecretaria::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidade->id,
            'subunidade_id' => null,
            'fonte_id' => $fonte->id,
            'classificacao' => 'pessoal',
            'valor_liberado' => 100_000,
        ]);

        $acaoA = $this->criarAcaoLoa($orcamento, $unidade, $subA, $acaoOriginal);
        $acaoB = $this->criarAcaoLoa($orcamento, $unidade, $subB, $acaoOriginal);
        LoaPreenchimento::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidade->id,
            'subunidade_id' => $subA->id,
            'loa_acao_id' => $acaoA->id,
            'natureza_id' => $natureza->id,
            'fonte_id' => $fonte->id,
            'valor' => 700,
        ]);
        $despesaB = DespesaImportada::create([
            'orcamento_id' => $orcamento->id,
            'ano' => $orcamento->ano,
            'natureza_id' => $natureza->id,
            'fonte_id' => $fonte->id,
            'unidade_id' => $unidade->id,
            'subunidade_id' => $subB->id,
            'programa_id' => $programa->id,
            'acao_id' => $acaoOriginal->id,
            'valor_inicial' => 50_000,
        ]);

        $principal = User::factory()->principal()->create(['unidade_id' => $unidade->id]);
        $principal->assignRole('usuario');

        Livewire::actingAs($principal)
            ->test(PreencherLoa::class, ['orcamentoId' => $orcamento->id])
            ->set('subunidadeId', $subB->id)
            ->assertSee('Orçamento livre compartilhado')
            ->assertViewHas('totalLiberadoCentavos', 0)
            ->assertViewHas('totalPreenchidoCentavos', 0)
            ->assertViewHas(
                'resumoOrcamentoLivre',
                fn (array $resumo) => $resumo['liberado_centavos'] === 100_000
                    && $resumo['consumido_centavos'] === 70_000
                    && $resumo['saldo_centavos'] === 30_000
                    && $resumo['percentual'] === 70
                    && count($resumo['por_fonte']) === 1
                    && str_starts_with($resumo['por_fonte'][0]['label'], '1500 —')
                    && $resumo['por_fonte'][0]['liberado_centavos'] === 100_000
                    && $resumo['por_fonte'][0]['consumido_centavos'] === 70_000
                    && $resumo['por_fonte'][0]['saldo_centavos'] === 30_000
                    && collect($resumo['por_subunidade'])
                        ->pluck('consumido_centavos')
                        ->sort()
                        ->values()
                        ->all() === [0, 70_000]
            )
            ->set("sugestaoValores.{$acaoB->id}.{$despesaB->id}", 400)
            ->call('salvarSugestoes', $acaoB->id)
            ->assertHasErrors("sugestaoValores.{$acaoB->id}");

        Livewire::actingAs($principal)
            ->test(PreencherLoa::class, ['orcamentoId' => $orcamento->id])
            ->set('subunidadeId', $subB->id)
            ->set("sugestaoValores.{$acaoB->id}.{$despesaB->id}", 300)
            ->call('salvarSugestoes', $acaoB->id)
            ->assertHasNoErrors("sugestaoValores.{$acaoB->id}")
            ->assertViewHas('totalLiberadoCentavos', 0)
            ->assertViewHas('totalPreenchidoCentavos', 0)
            ->assertViewHas(
                'resumoOrcamentoLivre',
                fn (array $resumo) => $resumo['consumido_centavos'] === 100_000
                    && $resumo['saldo_centavos'] === 0
                    && $resumo['percentual'] === 100
                    && $resumo['por_fonte'][0]['consumido_centavos'] === 100_000
                    && $resumo['por_fonte'][0]['saldo_centavos'] === 0
                    && collect($resumo['por_subunidade'])
                        ->pluck('consumido_centavos')
                        ->sort()
                        ->values()
                        ->all() === [30_000, 70_000]
            );

        $this->assertDatabaseHas('loa_preenchimentos', [
            'loa_acao_id' => $acaoB->id,
            'subunidade_id' => $subB->id,
            'valor' => 300,
        ]);
    }

    private function criarUnidadeComDuasSubunidades(): array
    {
        $unidade = Unidade::create(['codigo' => 16, 'descricao' => 'Cultura']);
        $subA = Subunidade::create([
            'unidade_id' => $unidade->id,
            'codigo' => 1,
            'descricao' => 'Fundo A',
            'is_fundo' => true,
        ]);
        $subB = Subunidade::create([
            'unidade_id' => $unidade->id,
            'codigo' => 2,
            'descricao' => 'Fundo B',
            'is_fundo' => true,
        ]);

        return [$unidade, $subA, $subB];
    }

    private function criarOrcamento(): Orcamento
    {
        return Orcamento::create([
            'ano' => 2031,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30),
            'is_historico' => false,
        ]);
    }

    private function criarAcaoLoa(
        Orcamento $orcamento,
        Unidade $unidade,
        Subunidade $subunidade,
        Acao $acaoOriginal
    ): LoaAcao {
        return LoaAcao::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id,
            'acao_original_id' => $acaoOriginal->id,
            'nome' => 'Ação '.$subunidade->codigo,
        ]);
    }
}
