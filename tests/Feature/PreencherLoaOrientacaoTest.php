<?php

namespace Tests\Feature;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Livewire\Usuario\PreencherLoa;
use App\Models\Orcamento;
use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class PreencherLoaOrientacaoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function cenario(): array
    {
        $unidade = Unidade::create(['codigo' => 9, 'descricao' => 'Trabalho']);
        $fundo = Subunidade::create([
            'unidade_id' => $unidade->id, 'codigo' => 1, 'descricao' => 'FUNDO MUNICIPAL DE HABITACAO', 'is_fundo' => true,
        ]);
        $orcamento = Orcamento::create([
            'ano' => 2030, 'tipo' => OrcamentoTipo::LOA, 'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30), 'is_historico' => false,
        ]);

        return [$unidade, $fundo, $orcamento];
    }

    public function test_fundo_ve_aviso_de_orientacao(): void
    {
        [$unidade, $fundo, $orcamento] = $this->cenario();
        $userFundo = User::factory()->fundo($fundo)->create();
        $userFundo->assignRole('usuario');

        Livewire::actingAs($userFundo)
            ->test(PreencherLoa::class, ['orcamentoId' => $orcamento->id])
            ->assertSee('Você preenche apenas a sua parte');
    }

    public function test_principal_nao_ve_aviso_de_fundo(): void
    {
        [$unidade, $fundo, $orcamento] = $this->cenario();
        $principal = User::factory()->principal()->create(['unidade_id' => $unidade->id]);
        $principal->assignRole('usuario');

        Livewire::actingAs($principal)
            ->test(PreencherLoa::class, ['orcamentoId' => $orcamento->id])
            ->assertDontSee('Você preenche apenas a sua parte');
    }
}
