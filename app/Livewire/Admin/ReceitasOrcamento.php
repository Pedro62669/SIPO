<?php

namespace App\Livewire\Admin;

use App\Models\Orcamento;
use App\Models\Receita;
use Livewire\Component;

class ReceitasOrcamento extends Component
{
    public int $orcamentoId;

    public bool $embedded = false;

    public ?int $editingId = null;

    public string $editingValor = '';

    public function mount(int $orcamentoId, bool $embedded = false): void
    {
        $this->orcamentoId = $orcamentoId;
        $this->embedded = $embedded;
    }

    public function openEdit(int $id): void
    {
        $receita = Receita::where('orcamento_id', $this->orcamentoId)->findOrFail($id);
        $this->editingId = $id;
        $this->editingValor = number_format($receita->valor / 100, 2, ',', '.');
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->editingValor = '';
        $this->resetValidation();
    }

    public function saveEdit(): void
    {
        $valorCentavos = (int) round(
            (float) str_replace(['.', ','], ['', '.'], $this->editingValor) * 100
        );

        $this->validate([
            'editingValor' => ['required'],
        ], [
            'editingValor.required' => 'Informe o valor.',
        ]);

        if ($valorCentavos < 0) {
            $this->addError('editingValor', 'O valor não pode ser negativo.');
            return;
        }

        $receita = Receita::where('orcamento_id', $this->orcamentoId)->findOrFail($this->editingId);

        // Captura o valor bruto original na primeira edição (baseline fixo).
        if (is_null($receita->valor_original)) {
            $receita->valor_original = (int) $receita->valor;
        }

        $receita->valor = $valorCentavos;
        $receita->save();

        $this->cancelEdit();
        session()->flash('status', 'Valor atualizado com sucesso.');
    }

    public function render()
    {
        $orcamento = Orcamento::find($this->orcamentoId);

        $receitas = $orcamento
            ? Receita::where('orcamento_id', $this->orcamentoId)
                ->orderBy('fonte_recurso')
                ->orderBy('natureza_receita')
                ->get()
            : collect();

        // Anexa bruto/dedução/adição/líquido a cada linha.
        $receitas->each(function ($r) {
            $bruto = (int) ($r->valor_original ?? $r->valor);
            $atual = (int) $r->valor;
            $delta = $atual - $bruto;

            $r->bruto_centavos = $bruto;
            $r->deducao_centavos = $delta < 0 ? -$delta : 0;
            $r->adicao_centavos = $delta > 0 ? $delta : 0;
            $r->liquido_centavos = $atual;
        });

        // Agrupa por fonte_recurso
        $grupos = $receitas->groupBy('fonte_recurso')
            ->map(function ($linhas, $fonte) {
                return [
                    'fonte' => $fonte,
                    'linhas' => $linhas,
                    'total_bruto_centavos' => (int) $linhas->sum('bruto_centavos'),
                    'total_deducoes_centavos' => (int) $linhas->sum('deducao_centavos'),
                    'total_adicoes_centavos' => (int) $linhas->sum('adicao_centavos'),
                    'total_liquido_centavos' => (int) $linhas->sum('liquido_centavos'),
                    'qtd' => $linhas->count(),
                ];
            })
            ->sortBy('fonte')
            ->values();

        return view('livewire.admin.receitas-orcamento', [
            'orcamento' => $orcamento,
            'grupos' => $grupos,
            'totalBrutoGeral' => (int) $receitas->sum('bruto_centavos'),
            'totalDeducoesGeral' => (int) $receitas->sum('deducao_centavos'),
            'totalAdicoesGeral' => (int) $receitas->sum('adicao_centavos'),
            'totalLiquidoGeral' => (int) $receitas->sum('liquido_centavos'),
        ]);
    }
}
