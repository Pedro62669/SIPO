<?php

namespace App\Livewire\Usuario;

use App\Enums\LoaAcaoStatus;
use App\Enums\TipoAcao;
use App\Livewire\Concerns\EnforceLoaEditavel;
use App\Models\LoaAcao;
use App\Models\Orcamento;
use Illuminate\Validation\Rule;
use Livewire\Component;

class MetasAcoes extends Component
{
    use EnforceLoaEditavel;

    public int $orcamentoId;

    public ?int $subunidadeId = null;

    public bool $showCreateModal = false;

    public bool $showEditModal = false;

    public string $newAcaoNome = '';

    public string $newAcaoTipo = '2';

    public ?int $editingAcaoId = null;

    public string $editingNome = '';

    public string $editingTipo = '2';

    public function mount(int $orcamentoId): void
    {
        $this->orcamentoId = $orcamentoId;
        $this->aplicarEscopoSubunidade();
        $this->newAcaoTipo = TipoAcao::Atividade->value;
    }

    public function updatedSubunidadeId(): void
    {
        $this->aplicarEscopoSubunidade();
    }

    /**
     * Trava a subunidade no escopo do usuário (igual a PreencherLoa):
     * fundo fica preso na própria subunidade; principal só em subunidade
     * não-fundo (ou null = sede).
     */
    private function aplicarEscopoSubunidade(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        if (! $user->ehPrincipal()) {
            $this->subunidadeId = $user->subunidade_id;

            return;
        }

        $editaveis = $user->subunidadesEditaveis();
        if ($this->subunidadeId !== null && ! $editaveis->contains('id', $this->subunidadeId)) {
            $this->subunidadeId = null;
        }
        if ($this->subunidadeId === null && $editaveis->isNotEmpty()) {
            $this->subunidadeId = $editaveis->first()->id;
        }
    }

    public function openCreateModal(): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->closeEditModal();
        $this->reset(['newAcaoNome']);
        $this->newAcaoTipo = TipoAcao::Atividade->value;
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingAcaoId = null;
        $this->editingNome = '';
        $this->editingTipo = TipoAcao::Atividade->value;
    }

    public function saveNewAcao(): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->aplicarEscopoSubunidade();

        $rules = [
            'newAcaoNome' => 'required|string|max:255',
            'newAcaoTipo' => ['required', Rule::in(['0', '1', '2'])],
        ];

        // Só exige subunidade quando o usuário não preenche no nível da unidade (sede).
        if (! auth()->user()->preencheNivelUnidade()) {
            $rules['subunidadeId'] = ['required', Rule::exists('subunidades', 'id')->where('unidade_id', auth()->user()->unidade_id)];
        }

        $this->validate($rules);

        LoaAcao::create([
            'orcamento_id' => $this->orcamentoId,
            'unidade_id' => auth()->user()->unidade_id,
            'subunidade_id' => $this->subunidadeId,
            'acao_original_id' => null,
            'tipo_acao' => $this->newAcaoTipo,
            'nome' => $this->newAcaoNome,
            'status' => LoaAcaoStatus::Nova,
        ]);

        $this->closeCreateModal();
    }

    public function startEdit(int $id): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->closeCreateModal();
        $acao = $this->queryAcoes()->findOrFail($id);
        if ($acao->status === LoaAcaoStatus::Excluida) {
            return;
        }
        $this->editingAcaoId = $id;
        $this->editingNome = $acao->nome;
        $this->editingTipo = $acao->tipo_acao?->value ?? TipoAcao::Atividade->value;
        $this->showEditModal = true;
    }

    public function saveEdit(): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->validate([
            'editingAcaoId' => 'required|exists:loa_acoes,id',
            'editingNome' => 'required|string|max:255',
            'editingTipo' => ['required', Rule::in(['0', '1', '2'])],
        ]);

        $acao = $this->queryAcoes()->findOrFail($this->editingAcaoId);
        if ($acao->status === LoaAcaoStatus::Excluida) {
            $this->closeEditModal();

            return;
        }

        $acao->update([
            'nome_anterior' => $acao->nome,
            'nome' => $this->editingNome,
            'tipo_acao' => $this->editingTipo,
            'status' => LoaAcaoStatus::Editada,
        ]);

        $this->closeEditModal();
    }

    public function deleteAcao(int $id): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $acao = $this->queryAcoes()->findOrFail($id);
        $acao->update(['status' => LoaAcaoStatus::Excluida]);
        if ($this->editingAcaoId === $id) {
            $this->closeEditModal();
        }
    }

    public function restoreAcao(int $id): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $acao = $this->queryAcoes()->findOrFail($id);
        $acao->update([
            'status' => $acao->acao_original_id ? LoaAcaoStatus::Ativa : LoaAcaoStatus::Nova,
        ]);
    }

    private function queryAcoes()
    {
        // Garante o escopo do usuário antes de qualquer leitura/escrita por id.
        $this->aplicarEscopoSubunidade();

        return LoaAcao::where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', auth()->user()->unidade_id)
            ->where('subunidade_id', $this->subunidadeId);
    }

    public function render()
    {
        $user = auth()->user();
        $unidade = $user->unidade;
        $subunidades = $user->subunidadesEditaveis();
        $semSubunidade = $user->preencheNivelUnidade();
        $travadoSubunidade = ! $user->ehPrincipal();
        $contextoPronto = $this->subunidadeId !== null || $semSubunidade;

        $acoes = collect();
        if ($contextoPronto) {
            $acoes = LoaAcao::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidade?->id)
                ->where('subunidade_id', $this->subunidadeId)
                ->with('acaoOriginal.programa')
                ->orderBy('nome')
                ->get();
        }

        return view('livewire.usuario.metas-acoes', [
            'orcamento' => Orcamento::find($this->orcamentoId),
            'unidade' => $unidade,
            'subunidades' => $subunidades,
            'semSubunidade' => $semSubunidade,
            'travadoSubunidade' => $travadoSubunidade,
            'acoes' => $acoes,
            'tiposAcao' => TipoAcao::cases(),
            'podeEditar' => $this->podeEditarLoa(),
            'prazoFinal' => $this->prazoFinalLoa(),
        ]);
    }
}
