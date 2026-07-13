<?php

namespace Tests\Feature;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Livewire\Usuario\EnviarOrcamento;
use App\Models\FonteRecurso;
use App\Models\LoaAcao;
use App\Models\LoaPreenchimento;
use App\Models\Natureza;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class EnviarOrcamentoResumoGeralTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_preenchido_de_investimento_cai_no_balde_geral_quando_a_fonte_e_geral(): void
    {
        $unidade = Unidade::create(['codigo' => 1, 'descricao' => 'SECRETARIA MUNICIPAL DE GOVERNO']);
        $sede = Subunidade::create(['unidade_id' => $unidade->id, 'codigo' => 0, 'descricao' => 'SEDE', 'is_fundo' => false]);
        $fonte = FonteRecurso::create(['codigo' => '1500', 'descricao' => 'Recursos não Vinculados de Impostos']);

        $orcamento = Orcamento::create([
            'ano' => 2029, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);

        // Fonte parametrizada como 'geral' (coringa) — não há bucket de investimento.
        ParametrizacaoSecretaria::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => null,
            'fonte_id' => $fonte->id, 'classificacao' => 'geral', 'valor_liberado' => 7190204, // R$ 71.902,04
        ]);

        // Preenchimento de Investimento (4.4.90.x) na mesma fonte.
        $natureza = Natureza::create(['codigo' => '4.4.90.61.00.00.00', 'descricao' => 'Aquisição de Imóveis']);
        $loaAcao = LoaAcao::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id,
            'subunidade_id' => $sede->id, 'nome' => 'Obras',
        ]);
        LoaPreenchimento::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $sede->id,
            'loa_acao_id' => $loaAcao->id, 'natureza_id' => $natureza->id, 'fonte_id' => $fonte->id,
            'valor' => 7897, // R$ 7.897,00
        ]);

        $principal = User::factory()->principal()->create(['unidade_id' => $unidade->id]);
        $principal->assignRole('usuario');

        $rows = collect(
            Livewire::actingAs($principal)
                ->test(EnviarOrcamento::class, ['orcamentoId' => $orcamento->id])
                ->viewData('rows')
        );

        // O preenchido de investimento é atribuído ao balde 'geral', junto do liberado.
        $geral = $rows->firstWhere('classificacao', 'geral');
        $this->assertNotNull($geral);
        $this->assertSame(7190204, $geral['liberado_centavos']);
        $this->assertSame(789700, $geral['preenchido_centavos']);
        $this->assertSame(7190204 - 789700, $geral['diferenca_centavos']);
        $this->assertGreaterThanOrEqual(0, $geral['diferenca_centavos']);

        // Não deve existir um balde 'investimento' com diferença negativa.
        $this->assertNull($rows->firstWhere('classificacao', 'investimento'));
        $rows->each(fn ($r) => $this->assertGreaterThanOrEqual(0, $r['diferenca_centavos']));
    }
}
