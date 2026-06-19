<?php

namespace Tests\Feature;

use App\Livewire\Admin\GerenciarUsuarios;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GerenciarUsuariosBuscaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_busca_filtra_por_nome_email_e_username(): void
    {
        $u = Unidade::create(['codigo' => 1, 'descricao' => 'Sec']);

        $fernanda = User::factory()->principal()->create([
            'unidade_id' => $u->id, 'name' => 'Fernanda Mendes dos Santos', 'email' => 'fernanda@x.gov',
        ]);
        $fernanda->assignRole('usuario');

        $gislaine = User::factory()->principal()->create([
            'unidade_id' => $u->id, 'name' => 'Gislaine', 'email' => 'gislaine.smct@x.gov',
        ]);
        $gislaine->assignRole('usuario');

        Livewire::test(GerenciarUsuarios::class)
            ->assertSee('Fernanda Mendes dos Santos')
            ->assertSee('Gislaine')
            ->set('search', 'fernanda')
            ->assertSee('Fernanda Mendes dos Santos')
            ->assertDontSee('Gislaine');
    }

    public function test_busca_por_nome_da_secretaria_e_do_fundo(): void
    {
        $esporte = Unidade::create(['codigo' => 8, 'descricao' => 'SECRETARIA MUN DE ESPORTES, LAZER E TURI']);
        $fazenda = Unidade::create(['codigo' => 4, 'descricao' => 'SECRETARIA MUNICIPAL DE FAZENDA']);
        $fundo = \App\Models\Subunidade::create([
            'unidade_id' => $esporte->id, 'codigo' => 1, 'descricao' => 'FUNDO MUNICIPAL DE ESPORTE E LAZER', 'is_fundo' => true,
        ]);

        $joceline = User::factory()->principal()->create([
            'unidade_id' => $esporte->id, 'name' => 'Joceline Maria Keles', 'email' => 'jokeles@x.gov',
        ]);
        $joceline->assignRole('usuario');

        $julio = User::factory()->principal()->create([
            'unidade_id' => $fazenda->id, 'name' => 'Júlio Couto', 'email' => 'fazenda@x.gov',
        ]);
        $julio->assignRole('usuario');

        $userFundo = User::factory()->fundo($fundo)->create(['name' => 'Fulano do Fundo']);
        $userFundo->assignRole('usuario');

        // Busca pelo nome da secretaria encontra o usuário, mesmo sem casar nome/login.
        Livewire::test(GerenciarUsuarios::class)
            ->set('search', 'esporte')
            ->assertSee('Joceline Maria Keles')
            ->assertSee('Fulano do Fundo')   // fundo é da secretaria de esporte
            ->assertDontSee('Júlio Couto');
    }

    public function test_filtro_por_secretaria(): void
    {
        $esporte = Unidade::create(['codigo' => 8, 'descricao' => 'Esporte']);
        $fazenda = Unidade::create(['codigo' => 4, 'descricao' => 'Fazenda']);

        $joceline = User::factory()->principal()->create([
            'unidade_id' => $esporte->id, 'name' => 'Joceline Maria Keles', 'email' => 'jokeles@x.gov',
        ]);
        $joceline->assignRole('usuario');

        $julio = User::factory()->principal()->create([
            'unidade_id' => $fazenda->id, 'name' => 'Júlio Couto', 'email' => 'fazenda@x.gov',
        ]);
        $julio->assignRole('usuario');

        Livewire::test(GerenciarUsuarios::class)
            ->assertSee('Joceline Maria Keles')
            ->assertSee('Júlio Couto')
            ->set('filtroUnidadeId', $esporte->id)
            ->assertSee('Joceline Maria Keles')
            ->assertDontSee('Júlio Couto');
    }

    public function test_busca_reseta_paginacao_e_encontra_em_paginas_posteriores(): void
    {
        $u = Unidade::create(['codigo' => 1, 'descricao' => 'Sec']);

        // Enche várias páginas (paginação de 10) com nomes que não casam com a busca.
        for ($i = 1; $i <= 25; $i++) {
            User::factory()->principal()->create([
                'unidade_id' => $u->id, 'name' => 'Servidor '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'email' => "servidor{$i}@x.gov",
            ])->assignRole('usuario');
        }

        $alvo = User::factory()->principal()->create([
            'unidade_id' => $u->id, 'name' => 'Gislaine', 'email' => 'gislaine.smct@x.gov',
        ]);
        $alvo->assignRole('usuario');

        Livewire::test(GerenciarUsuarios::class)
            ->call('gotoPage', 3)       // simula estar numa página posterior
            ->set('search', 'gislaine') // updatedSearch deve voltar para a página 1
            ->assertSee('Gislaine');
    }
}
