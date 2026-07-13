<?php

namespace Tests\Feature;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Livewire\Usuario\EnviarOrcamento;
use App\Models\FonteRecurso;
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

class EnviarOrcamentoPorFundoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_mostra_valores_liberados_separados_por_fundo(): void
    {
        $unidade = Unidade::create(['codigo' => 1, 'descricao' => 'SECRETARIA MUNICIPAL DE GOVERNO']);
        $fundo = Subunidade::create(['unidade_id' => $unidade->id, 'codigo' => 2, 'descricao' => 'FUNDO DEFESA CIVIL', 'is_fundo' => true]);
        $depto = Subunidade::create(['unidade_id' => $unidade->id, 'codigo' => 3, 'descricao' => 'GUARDA CIVIL MUNICIPAL', 'is_fundo' => false]);

        $fonte = FonteRecurso::create(['codigo' => '1500', 'descricao' => 'Recursos não Vinculados de Impostos']);

        $orcamento = Orcamento::create([
            'ano' => 2029,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30),
            'is_historico' => false,
        ]);

        ParametrizacaoSecretaria::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $fundo->id,
            'fonte_id' => $fonte->id, 'classificacao' => 'custeio', 'valor_liberado' => 400000, // R$ 4.000,00
        ]);
        ParametrizacaoSecretaria::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $depto->id,
            'fonte_id' => $fonte->id, 'classificacao' => 'pessoal', 'valor_liberado' => 250000, // R$ 2.500,00
        ]);

        $principal = User::factory()->principal()->create(['unidade_id' => $unidade->id]);
        $principal->assignRole('usuario');

        $componente = Livewire::actingAs($principal)
            ->test(EnviarOrcamento::class, ['orcamentoId' => $orcamento->id]);

        $rows = collect($componente->viewData('rowsPorFundo'));

        $this->assertCount(2, $rows);

        $linhaFundo = $rows->firstWhere('subunidade_id', $fundo->id);
        $this->assertNotNull($linhaFundo);
        $this->assertTrue($linhaFundo['is_fundo']);
        $this->assertSame(400000, $linhaFundo['liberado_centavos']);

        $linhaDepto = $rows->firstWhere('subunidade_id', $depto->id);
        $this->assertNotNull($linhaDepto);
        $this->assertFalse($linhaDepto['is_fundo']);
        $this->assertSame(250000, $linhaDepto['liberado_centavos']);

        // Renderiza a seção e os rótulos dos fundos.
        $componente
            ->assertSee('Valores por fundo')
            ->assertSee('FUNDO DEFESA CIVIL')
            ->assertSee('GUARDA CIVIL MUNICIPAL')
            ->assertSee('4.000,00')
            ->assertSee('2.500,00');
    }
}
