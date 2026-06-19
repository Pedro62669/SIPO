<?php

namespace Tests\Feature\Auth;

use App\Livewire\Forms\LoginForm;
use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Componente hospedeiro mínimo para exercitar o LoginForm (detecção de
 * e-mail vs. username) sem depender do layout/Vite da página de login.
 */
class LoginIdentificadorHost extends Component
{
    public LoginForm $form;

    public function entrar(): void
    {
        $this->form->authenticate();
    }

    public function render(): string
    {
        return '<div></div>';
    }
}

class LoginIdentificadorTest extends TestCase
{
    use RefreshDatabase;

    public function test_principal_loga_por_email(): void
    {
        $u = Unidade::create(['codigo' => 1, 'descricao' => 'Secretaria']);
        $principal = User::factory()->principal()->create([
            'unidade_id' => $u->id,
            'email' => 'sec@saogoncalo.mg.gov.br',
            'password' => 'segredo123',
        ]);

        Livewire::test(LoginIdentificadorHost::class)
            ->set('form.login', 'sec@saogoncalo.mg.gov.br')
            ->set('form.password', 'segredo123')
            ->call('entrar')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($principal);
    }

    public function test_fundo_loga_por_username(): void
    {
        $u = Unidade::create(['codigo' => 2, 'descricao' => 'Secretaria 2']);
        $fundo = Subunidade::create([
            'unidade_id' => $u->id, 'codigo' => 1, 'descricao' => 'FUNDO X', 'is_fundo' => true,
        ]);
        $userFundo = User::factory()->fundo($fundo)->create(['password' => 'segredo123']);

        Livewire::test(LoginIdentificadorHost::class)
            ->set('form.login', $userFundo->username)
            ->set('form.password', 'segredo123')
            ->call('entrar')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($userFundo);
    }

    public function test_credenciais_invalidas_nao_autenticam(): void
    {
        Livewire::test(LoginIdentificadorHost::class)
            ->set('form.login', 'naoexiste')
            ->set('form.password', 'senhaerrada')
            ->call('entrar')
            ->assertHasErrors('form.login');

        $this->assertGuest();
    }
}
