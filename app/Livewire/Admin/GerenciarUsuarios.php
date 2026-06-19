<?php

namespace App\Livewire\Admin;

use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class GerenciarUsuarios extends Component
{
    use WithPagination;

    public bool $showModal = false;

    public ?int $editingUserId = null;

    /** Tipo de login: 'principal' (e-mail) ou 'fundo' (username, escopado a uma subunidade). */
    public string $tipo = 'principal';

    public string $name = '';

    public string $email = '';

    public string $username = '';

    public string $phone = '';

    public string $nome_secretario = '';

    public ?int $unidade_id = null;

    public ?int $subunidade_id = null;

    public string $password = '';

    public string $password_confirmation = '';

    public string $search = '';

    public ?int $filtroUnidadeId = null;

    protected function rules(): array
    {
        $passwordRules = $this->editingUserId
            ? 'nullable|min:6|confirmed'
            : 'required|min:6|confirmed';

        $rules = [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'nome_secretario' => 'nullable|string|max:255',
            'unidade_id' => 'required|exists:unidades,id',
            'tipo' => ['required', Rule::in(['principal', 'fundo'])],
            'password' => $passwordRules,
        ];

        if ($this->tipo === 'fundo') {
            // Fundo: login por username; e-mail opcional; preso a uma subunidade-fundo da secretaria.
            $rules['username'] = ['required', 'string', 'max:255', Rule::unique('users', 'username')->ignore($this->editingUserId)];
            $rules['email'] = ['nullable', 'email', Rule::unique('users', 'email')->ignore($this->editingUserId)];
            $rules['subunidade_id'] = ['required', Rule::exists('subunidades', 'id')->where('unidade_id', $this->unidade_id)->where('is_fundo', true)];
        } else {
            // Principal: login por e-mail.
            $rules['email'] = ['required', 'email', Rule::unique('users', 'email')->ignore($this->editingUserId)];
        }

        return $rules;
    }

    protected $validationAttributes = [
        'name' => 'nome',
        'email' => 'e-mail',
        'username' => 'nome de usuário',
        'phone' => 'telefone',
        'nome_secretario' => 'nome do secretário',
        'unidade_id' => 'secretaria',
        'subunidade_id' => 'fundo',
        'password' => 'senha',
    ];

    public function updatedUnidadeId(): void
    {
        // Ao trocar a secretaria, a subunidade-fundo selecionada deixa de valer.
        $this->subunidade_id = null;
    }

    public function updatedSearch(): void
    {
        // Volta para a primeira página ao buscar; senão uma busca com poucos
        // resultados cai numa página inexistente e a lista aparece vazia.
        $this->resetPage();
    }

    public function updatedFiltroUnidadeId(): void
    {
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $userId): void
    {
        $user = User::findOrFail($userId);
        $this->editingUserId = $user->id;
        $this->tipo = $user->is_principal ? 'principal' : 'fundo';
        $this->name = $user->name;
        $this->email = $user->email ?? '';
        $this->username = $user->username ?? '';
        $this->phone = $user->phone ?? '';
        $this->nome_secretario = $user->nome_secretario ?? '';
        $this->unidade_id = $user->unidade_id;
        $this->subunidade_id = $user->subunidade_id;
        $this->password = '';
        $this->password_confirmation = '';
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate();

        $ehFundo = $this->tipo === 'fundo';

        $data = [
            'name' => $this->name,
            'email' => $ehFundo ? ($this->email ?: null) : $this->email,
            'username' => $ehFundo ? $this->username : null,
            'phone' => $this->phone ?: null,
            'nome_secretario' => $this->nome_secretario ?: null,
            'unidade_id' => $this->unidade_id,
            'subunidade_id' => $ehFundo ? $this->subunidade_id : null,
            'is_principal' => ! $ehFundo,
            'active' => true,
        ];

        if ($this->password) {
            $data['password'] = bcrypt($this->password);
        }

        if ($this->editingUserId) {
            $user = User::findOrFail($this->editingUserId);
            $user->update($data);
        } else {
            $user = User::create($data);
            $user->assignRole('usuario');
        }

        $this->showModal = false;
        $this->resetForm();
        session()->flash('status', $this->editingUserId ? 'Usuário atualizado.' : 'Usuário criado.');
    }

    public function toggleActive(int $userId): void
    {
        $user = User::findOrFail($userId);
        $user->update(['active' => ! $user->active]);
    }

    public function excluirUsuario(int $userId): void
    {
        if (! auth()->user()?->hasRole('admin')) {
            abort(403);
        }

        if (auth()->id() === $userId) {
            session()->flash('error', 'Não é possível excluir o próprio usuário.');

            return;
        }

        $user = User::role('usuario')->findOrFail($userId);
        $nome = $user->name;
        $user->delete();

        session()->flash('status', "Usuário \"{$nome}\" excluído com sucesso.");
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->editingUserId = null;
        $this->tipo = 'principal';
        $this->name = '';
        $this->email = '';
        $this->username = '';
        $this->phone = '';
        $this->nome_secretario = '';
        $this->unidade_id = null;
        $this->subunidade_id = null;
        $this->password = '';
        $this->password_confirmation = '';
        $this->resetValidation();
    }

    public function render()
    {
        $users = User::role('usuario')
            ->with(['unidade', 'subunidade'])
            ->when($this->filtroUnidadeId, fn ($q) => $q->where('unidade_id', $this->filtroUnidadeId))
            ->when($this->search, function ($q) {
                $termo = '%'.$this->search.'%';
                $q->where(fn ($w) => $w
                    ->where('name', 'like', $termo)
                    ->orWhere('email', 'like', $termo)
                    ->orWhere('username', 'like', $termo)
                    ->orWhereHas('unidade', fn ($u) => $u->where('descricao', 'like', $termo)->orWhere('codigo', 'like', $termo))
                    ->orWhereHas('subunidade', fn ($s) => $s->where('descricao', 'like', $termo)));
            })
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.admin.gerenciar-usuarios', [
            'users' => $users,
            'unidades' => Unidade::orderBy('codigo')->get(),
            'subunidadesFundo' => $this->unidade_id
                ? Subunidade::where('unidade_id', $this->unidade_id)->where('is_fundo', true)->orderBy('codigo')->get()
                : collect(),
        ]);
    }
}
