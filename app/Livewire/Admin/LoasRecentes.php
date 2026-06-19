<?php

namespace App\Livewire\Admin;

use App\Models\LoaPreenchimento;
use App\Models\Orcamento;
use App\Models\Unidade;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Component;
use Livewire\WithPagination;

class LoasRecentes extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'tailwind';

    private const PER_PAGE = 50;

    public ?int $orcamentoId = null;

    public ?int $filtroUnidadeId = null;

    public function mount(): void
    {
        $this->orcamentoId = Orcamento::query()
            ->where('is_historico', false)
            ->orderByDesc('ano')
            ->orderByDesc('id')
            ->value('id');
    }

    public function updatingOrcamentoId(): void
    {
        $this->resetPage();
        $this->filtroUnidadeId = null;
    }

    public function updatingFiltroUnidadeId(): void
    {
        $this->resetPage();
    }

    /**
     * Valor preenchido pela secretaria (antes de cortes/aditivos). Quando há
     * corte, o valor original fica registrado no Corte; senão é o próprio valor.
     */
    private function valorPreenchido(LoaPreenchimento $linha): int
    {
        return (int) ($linha->corte?->valor_original ?? $linha->valor);
    }

    public function render()
    {
        $orcamentos = Orcamento::query()
            ->where('is_historico', false)
            ->orderByDesc('ano')
            ->orderByDesc('id')
            ->get();

        $linhas = $this->orcamentoId
            ? LoaPreenchimento::query()
                ->where('orcamento_id', $this->orcamentoId)
                ->when($this->filtroUnidadeId, fn ($q) => $q->where('unidade_id', $this->filtroUnidadeId))
                ->with([
                    'unidade',
                    'subunidade.unidade',
                    'natureza',
                    'fonte',
                    'loaAcao.acaoOriginal.programa',
                    'corte',
                ])
                ->orderBy('unidade_id')
                ->orderBy('subunidade_id')
                ->orderBy('loa_acao_id')
                ->orderBy('id')
                ->paginate(self::PER_PAGE)
            : new LengthAwarePaginator([], 0, self::PER_PAGE);

        // Totais de todas as linhas do filtro atual (não apenas da página).
        $todas = $this->orcamentoId
            ? LoaPreenchimento::query()
                ->where('orcamento_id', $this->orcamentoId)
                ->when($this->filtroUnidadeId, fn ($q) => $q->where('unidade_id', $this->filtroUnidadeId))
                ->with('corte')
                ->get()
            : collect();

        $totalFinal = (int) $todas->sum(fn (LoaPreenchimento $l) => (int) $l->valor);
        $totalPreenchido = (int) $todas->sum(fn (LoaPreenchimento $l) => $this->valorPreenchido($l));

        $unidadesFiltro = Unidade::query()
            ->whereIn('id', LoaPreenchimento::query()
                ->where('orcamento_id', $this->orcamentoId)
                ->select('unidade_id'))
            ->orderBy('descricao')
            ->get();

        return view('livewire.admin.loas-recentes', [
            'orcamentos' => $orcamentos,
            'linhas' => $linhas,
            'unidadesFiltro' => $unidadesFiltro,
            'totalPreenchido' => $totalPreenchido,
            'totalFinal' => $totalFinal,
        ]);
    }
}
