<?php

namespace Tests\Feature;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Models\FonteRecurso;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ImpressaoValoresPorFundoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function cenario(): array
    {
        $unidade = Unidade::create(['codigo' => 1, 'descricao' => 'SECRETARIA MUNICIPAL DE GOVERNO']);
        $fundo = Subunidade::create(['unidade_id' => $unidade->id, 'codigo' => 2, 'descricao' => 'FUNDO DEFESA CIVIL', 'is_fundo' => true]);
        $fonte = FonteRecurso::create(['codigo' => '1500', 'descricao' => 'Recursos não Vinculados de Impostos']);

        $orcamento = Orcamento::create([
            'ano' => 2029, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);

        ParametrizacaoSecretaria::create([
            'orcamento_id' => $orcamento->id, 'unidade_id' => $unidade->id, 'subunidade_id' => $fundo->id,
            'fonte_id' => $fonte->id, 'classificacao' => 'custeio', 'valor_liberado' => 400000,
        ]);

        return compact('unidade', 'fundo', 'orcamento');
    }

    public function test_principal_imprime_valores_por_fundo(): void
    {
        ['unidade' => $unidade, 'orcamento' => $orcamento] = $this->cenario();

        $principal = User::factory()->principal()->create(['unidade_id' => $unidade->id]);
        $principal->assignRole('usuario');

        $this->actingAs($principal)
            ->get("/usuario/loa/{$orcamento->id}/imprimir-fundos")
            ->assertOk()
            ->assertSee('Valores por Fundo')
            ->assertSee('FUNDO DEFESA CIVIL')
            ->assertSee('4.000,00');
    }

    public function test_usuario_de_fundo_nao_acessa_impressao(): void
    {
        ['unidade' => $unidade, 'fundo' => $fundo, 'orcamento' => $orcamento] = $this->cenario();

        $userFundo = User::factory()->fundo($fundo)->create();
        $userFundo->assignRole('usuario');

        $this->actingAs($userFundo)
            ->get("/usuario/loa/{$orcamento->id}/imprimir-fundos")
            ->assertForbidden();
    }
}
