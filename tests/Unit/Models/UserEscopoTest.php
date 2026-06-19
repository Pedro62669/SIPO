<?php

namespace Tests\Unit\Models;

use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserEscopoTest extends TestCase
{
    use RefreshDatabase;

    private function unidade(int $codigo = 1): Unidade
    {
        return Unidade::create(['codigo' => $codigo, 'descricao' => 'Secretaria '.$codigo]);
    }

    private function sub(Unidade $u, int $codigo, string $desc, bool $fundo): Subunidade
    {
        return Subunidade::create([
            'unidade_id' => $u->id,
            'codigo' => $codigo,
            'descricao' => $desc,
            'is_fundo' => $fundo,
        ]);
    }

    public function test_principal_edita_todas_as_subunidades_inclusive_fundos(): void
    {
        $u = $this->unidade();
        $sede = $this->sub($u, 1, 'SECRETARIA X', false);
        $fundo = $this->sub($u, 2, 'FUNDO MUNICIPAL X', true);

        $principal = User::factory()->principal()->create(['unidade_id' => $u->id]);

        $editaveis = $principal->subunidadesEditaveis();

        $this->assertTrue($principal->ehPrincipal());
        $this->assertEqualsCanonicalizing([$sede->id, $fundo->id], $editaveis->pluck('id')->all());
        $this->assertFalse($principal->preencheNivelUnidade());
    }

    public function test_principal_com_apenas_fundo_tambem_edita_o_fundo(): void
    {
        $u = $this->unidade();
        // Mesmo quando a única subunidade é um fundo, o principal a edita.
        $fundo = $this->sub($u, 1, 'FUNDO MUNICIPAL X', true);

        $principal = User::factory()->principal()->create(['unidade_id' => $u->id]);

        $this->assertEquals([$fundo->id], $principal->subunidadesEditaveis()->pluck('id')->all());
        $this->assertFalse($principal->preencheNivelUnidade());
    }

    public function test_principal_de_secretaria_sem_subunidades_preenche_nivel_unidade(): void
    {
        $u = $this->unidade();
        $principal = User::factory()->principal()->create(['unidade_id' => $u->id]);

        $this->assertTrue($principal->preencheNivelUnidade());
    }

    public function test_usuario_de_fundo_edita_somente_o_proprio_fundo(): void
    {
        $u = $this->unidade();
        $this->sub($u, 1, 'SECRETARIA X', false);
        $fundo = $this->sub($u, 2, 'FUNDO MUNICIPAL X', true);

        $userFundo = User::factory()->fundo($fundo)->create();

        $this->assertFalse($userFundo->ehPrincipal());
        $this->assertFalse($userFundo->preencheNivelUnidade());
        $this->assertEquals([$fundo->id], $userFundo->subunidadesEditaveis()->pluck('id')->all());
    }
}
