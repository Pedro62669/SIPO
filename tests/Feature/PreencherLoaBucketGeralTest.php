<?php

namespace Tests\Feature;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Livewire\Usuario\PreencherLoa;
use App\Models\Acao;
use App\Models\FonteRecurso;
use App\Models\LoaAcao;
use App\Models\LoaPreenchimento;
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

/**
 * Quando a fonte mistura o bucket coringa 'geral' com uma classificação de
 * cota própria, o consumo da cota própria não pode ser debitado também do
 * pool 'geral' — senão o saldo do coringa fica artificialmente negativo.
 */
class PreencherLoaBucketGeralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    /**
     * @return array{user: User, orcamento: Orcamento, loaAcao: LoaAcao, subunidade: Subunidade, fonte: FonteRecurso, custeio: Natureza}
     */
    private function cenarioGeralMaisPessoal(): array
    {
        $unidade = Unidade::create(['codigo' => 6, 'descricao' => 'Secretaria de Saúde']);
        $subunidade = Subunidade::create([
            'unidade_id' => $unidade->id, 'codigo' => 1, 'descricao' => 'FUNDO', 'is_fundo' => true,
        ]);

        $orcamento = Orcamento::create([
            'ano' => 2030, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);

        $programa = Programa::create(['codigo' => 1, 'descricao' => 'Programa']);
        $acaoOriginal = Acao::create(['programa_id' => $programa->id, 'codigo' => 1, 'descricao' => 'Ação']);
        $fonte = FonteRecurso::create(['codigo' => '1500', 'descricao' => 'Recursos não Vinculados']);
        $pessoal = Natureza::create(['codigo' => '3.1.90.11.00.00.00', 'descricao' => 'Vencimentos']);
        $custeio = Natureza::create(['codigo' => '3.3.90.30.00.00.00', 'descricao' => 'Material de Consumo']);

        $loaAcao = LoaAcao::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id,
            'acao_original_id' => $acaoOriginal->id,
            'nome' => 'Ação de teste',
        ]);

        // Pool coringa de R$ 100.000 + cota dedicada de Pessoal de R$ 500.000.
        ParametrizacaoSecretaria::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id, 'fonte_id' => $fonte->id,
            'classificacao' => 'geral', 'valor_liberado' => 100_000_00,
        ]);
        ParametrizacaoSecretaria::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id, 'fonte_id' => $fonte->id,
            'classificacao' => 'pessoal', 'valor_liberado' => 500_000_00,
        ]);

        // Pessoal esgota a própria cota; custeio já usou R$ 40.000 do coringa.
        LoaPreenchimento::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id, 'loa_acao_id' => $loaAcao->id,
            'natureza_id' => $pessoal->id, 'fonte_id' => $fonte->id, 'valor' => 500_000,
        ]);
        LoaPreenchimento::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id,
            'subunidade_id' => $subunidade->id, 'loa_acao_id' => $loaAcao->id,
            'natureza_id' => $custeio->id, 'fonte_id' => $fonte->id, 'valor' => 40_000,
        ]);

        $principal = User::factory()->principal()->create(['unidade_id' => $unidade->id]);
        $principal->assignRole('usuario');

        return [
            'user' => $principal, 'orcamento' => $orcamento, 'loaAcao' => $loaAcao,
            'subunidade' => $subunidade, 'fonte' => $fonte, 'custeio' => $custeio,
        ];
    }

    public function test_cota_propria_de_pessoal_nao_consome_o_pool_geral(): void
    {
        $c = $this->cenarioGeralMaisPessoal();
        $novaAcao = LoaAcao::create([
            'orcamento_id' => $c['orcamento']->id,
            'unidade_id' => $c['user']->unidade_id,
            'subunidade_id' => $c['subunidade']->id,
            'nome' => 'Outra ação',
        ]);

        // Coringa: R$ 100.000 liberados − R$ 40.000 de custeio = R$ 60.000 livres.
        Livewire::actingAs($c['user'])
            ->test(PreencherLoa::class, ['orcamentoId' => $c['orcamento']->id])
            ->set('subunidadeId', $c['subunidade']->id)
            ->set('selectedLoaAcaoId', $novaAcao->id)
            ->set('linhaClassificacao', 'custeio')
            ->set('naturezaId', $c['custeio']->id)
            ->set('fonteId', $c['fonte']->id)
            ->set('valor', 60_000)
            ->call('saveLine')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('loa_preenchimentos', [
            'loa_acao_id' => $novaAcao->id,
            'natureza_id' => $c['custeio']->id,
            'valor' => 60_000,
        ]);
    }

    public function test_pool_geral_continua_limitado_ao_proprio_valor(): void
    {
        $c = $this->cenarioGeralMaisPessoal();
        $novaAcao = LoaAcao::create([
            'orcamento_id' => $c['orcamento']->id,
            'unidade_id' => $c['user']->unidade_id,
            'subunidade_id' => $c['subunidade']->id,
            'nome' => 'Outra ação',
        ]);

        // R$ 60.001 estoura em R$ 1 o saldo do coringa.
        Livewire::actingAs($c['user'])
            ->test(PreencherLoa::class, ['orcamentoId' => $c['orcamento']->id])
            ->set('subunidadeId', $c['subunidade']->id)
            ->set('selectedLoaAcaoId', $novaAcao->id)
            ->set('linhaClassificacao', 'custeio')
            ->set('naturezaId', $c['custeio']->id)
            ->set('fonteId', $c['fonte']->id)
            ->set('valor', 60_001)
            ->call('saveLine')
            ->assertHasErrors('valor');
    }
}
