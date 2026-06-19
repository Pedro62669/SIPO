<?php

namespace Tests\Feature;

use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GerarLoginsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_gera_principal_por_secretaria_e_fundo_por_subunidade_fundo(): void
    {
        $u1 = Unidade::create(['codigo' => 1, 'descricao' => 'SECRETARIA DE GOVERNO']);
        Subunidade::create(['unidade_id' => $u1->id, 'codigo' => 1, 'descricao' => 'GABINETE', 'is_fundo' => false]);
        $fundo = Subunidade::create(['unidade_id' => $u1->id, 'codigo' => 2, 'descricao' => 'FUNDO X', 'is_fundo' => true]);

        Unidade::create(['codigo' => 2, 'descricao' => 'SECRETARIA DE SAUDE']);

        $this->artisan('sipo:gerar-logins --force')->assertExitCode(0);

        // Um principal por secretaria (e-mail derivado do nome, sem subunidade).
        $this->assertEquals(2, User::where('is_principal', true)->count());
        $this->assertDatabaseHas('users', [
            'unidade_id' => $u1->id,
            'is_principal' => true,
            'subunidade_id' => null,
            'email' => 'secretaria.de.governo@saogoncalo.mg.gov.br',
        ]);

        // Um login de fundo apenas para a subunidade marcada como fundo.
        $this->assertEquals(1, User::where('is_principal', false)->whereNotNull('subunidade_id')->count());
        $this->assertDatabaseHas('users', [
            'username' => 'fundo.1.2',
            'subunidade_id' => $fundo->id,
            'email' => null,
            'is_principal' => false,
        ]);

        // Todos recebem a role usuario (2 principais + 1 fundo).
        $this->assertEquals(3, User::role('usuario')->count());
    }

    public function test_comando_e_idempotente(): void
    {
        $u = Unidade::create(['codigo' => 1, 'descricao' => 'SECRETARIA X']);
        Subunidade::create(['unidade_id' => $u->id, 'codigo' => 1, 'descricao' => 'FUNDO X', 'is_fundo' => true]);

        $this->artisan('sipo:gerar-logins --force')->assertExitCode(0);
        $apos1 = User::count();

        $this->artisan('sipo:gerar-logins --force')->assertExitCode(0);
        $apos2 = User::count();

        $this->assertEquals($apos1, $apos2);
        $this->assertEquals(2, $apos2); // 1 principal + 1 fundo
    }
}
