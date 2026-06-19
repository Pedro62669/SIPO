<?php

namespace Tests\Feature;

use App\Livewire\Admin\GerenciarUsuarios;
use App\Models\Subunidade;
use App\Models\Unidade;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GerenciarUsuariosCadastroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_cria_usuario_fundo_com_email_opcional_vazio(): void
    {
        $u = Unidade::create(['codigo' => 8, 'descricao' => 'Esporte']);
        $fundo = Subunidade::create([
            'unidade_id' => $u->id, 'codigo' => 1, 'descricao' => 'FUNDO MUNICIPAL DE ESPORTE', 'is_fundo' => true,
        ]);

        Livewire::test(GerenciarUsuarios::class)
            ->call('openCreate')
            ->set('tipo', 'fundo')
            ->set('name', 'Gislaine Fundo')
            ->set('unidade_id', $u->id)
            ->set('subunidade_id', $fundo->id)
            ->set('username', 'gislaine.fundo.esportes')
            ->set('email', '') // e-mail opcional, deixado em branco
            ->set('password', 'segredo123')
            ->set('password_confirmation', 'segredo123')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'username' => 'gislaine.fundo.esportes',
            'email' => null,
            'is_principal' => false,
            'subunidade_id' => $fundo->id,
        ]);
    }

    public function test_fundo_exige_nome_de_usuario(): void
    {
        $u = Unidade::create(['codigo' => 8, 'descricao' => 'Esporte']);
        $fundo = Subunidade::create([
            'unidade_id' => $u->id, 'codigo' => 1, 'descricao' => 'FUNDO MUNICIPAL DE ESPORTE', 'is_fundo' => true,
        ]);

        Livewire::test(GerenciarUsuarios::class)
            ->call('openCreate')
            ->set('tipo', 'fundo')
            ->set('name', 'Sem Usuário')
            ->set('unidade_id', $u->id)
            ->set('subunidade_id', $fundo->id)
            ->set('username', '')
            ->set('password', 'segredo123')
            ->set('password_confirmation', 'segredo123')
            ->call('save')
            ->assertHasErrors('username');
    }
}
