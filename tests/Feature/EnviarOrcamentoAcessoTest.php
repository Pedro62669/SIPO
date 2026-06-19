<?php

namespace Tests\Feature;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Models\Orcamento;
use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EnviarOrcamentoAcessoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function orcamento(): Orcamento
    {
        return Orcamento::create([
            'ano' => 2030,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(30),
            'is_historico' => false,
        ]);
    }

    public function test_usuario_de_fundo_recebe_403_na_tela_de_enviar(): void
    {
        $u = Unidade::create(['codigo' => 1, 'descricao' => 'Secretaria']);
        $fundo = Subunidade::create([
            'unidade_id' => $u->id, 'codigo' => 1, 'descricao' => 'FUNDO X', 'is_fundo' => true,
        ]);
        $userFundo = User::factory()->fundo($fundo)->create();
        $userFundo->assignRole('usuario');

        $orc = $this->orcamento();

        // Caminho cru: APP_URL de teste tem subpath (/SIPO), então route() geraria
        // uma URL que não casa com a rota registrada.
        $this->actingAs($userFundo)
            ->get("/usuario/loa/{$orc->id}/enviar")
            ->assertForbidden();
    }

    public function test_principal_acessa_a_tela_de_enviar(): void
    {
        $u = Unidade::create(['codigo' => 2, 'descricao' => 'Secretaria 2']);
        $principal = User::factory()->principal()->create(['unidade_id' => $u->id]);
        $principal->assignRole('usuario');

        $orc = $this->orcamento();

        $this->actingAs($principal)
            ->get("/usuario/loa/{$orc->id}/enviar")
            ->assertOk();
    }
}
