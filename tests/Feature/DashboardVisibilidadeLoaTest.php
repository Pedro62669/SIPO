<?php

namespace Tests\Feature;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Models\FonteRecurso;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardVisibilidadeLoaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function cenario(): array
    {
        $meioAmbiente = Unidade::create(['codigo' => 10, 'descricao' => 'MEIO AMBIENTE']);
        $cienciaTec = Unidade::create(['codigo' => 11, 'descricao' => 'CIENCIA E TECNOLOGIA']);

        $orcamento = Orcamento::create([
            'ano' => 2027, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);

        $fonte = FonteRecurso::create(['codigo' => '1500', 'descricao' => 'Recursos não Vinculados']);

        // Só Meio Ambiente foi liberada (parametrizada) nesta LOA.
        ParametrizacaoSecretaria::create([
            'orcamento_id' => $orcamento->id,
            'unidade_id' => $meioAmbiente->id,
            'subunidade_id' => null,
            'fonte_id' => $fonte->id,
            'classificacao' => 'custeio',
            'valor_liberado' => 1_000_000_00,
        ]);

        return [$meioAmbiente, $cienciaTec, $orcamento];
    }

    private function usuarioPrincipal(Unidade $unidade): User
    {
        $user = User::factory()->principal()->create(['unidade_id' => $unidade->id]);
        $user->assignRole('usuario');

        return $user;
    }

    public function test_secretaria_liberada_ve_a_loa(): void
    {
        [$meioAmbiente, , $orcamento] = $this->cenario();

        $this->actingAs($this->usuarioPrincipal($meioAmbiente))
            ->get(route('usuario.dashboard'))
            ->assertOk()
            ->assertSee('LOA 2027')
            ->assertDontSee('Nenhum orçamento aberto no momento', false);
    }

    public function test_secretaria_sem_liberacao_nao_ve_a_loa(): void
    {
        [, $cienciaTec, $orcamento] = $this->cenario();

        $this->actingAs($this->usuarioPrincipal($cienciaTec))
            ->get(route('usuario.dashboard'))
            ->assertOk()
            ->assertSee('Nenhum orçamento aberto no momento')
            ->assertDontSee('LOA 2027');
    }
}
