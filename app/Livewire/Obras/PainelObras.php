<?php

namespace App\Livewire\Obras;

use App\Services\ObrasConsultaService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class PainelObras extends Component
{
    use WithPagination;

    /** Base de dados exibida: 'elaboracao' (LOA atual) ou 'historica' (importadas). */
    #[Url]
    public string $fonte = 'elaboracao';

    #[Url]
    public ?int $orcamento_id = null;

    #[Url]
    public ?int $unidade_id = null;

    #[Url]
    public string $busca = '';

    public function mount(ObrasConsultaService $obras): void
    {
        $this->definirOrcamentoPadrao($obras);
    }

    public function updatedFonte(ObrasConsultaService $obras): void
    {
        // Ao trocar de base, o orçamento e a secretaria selecionados deixam de valer.
        $this->orcamento_id = null;
        $this->unidade_id = null;
        $this->busca = '';
        $this->resetPage();
        $this->definirOrcamentoPadrao($obras);
    }

    public function updatingOrcamentoId(): void
    {
        $this->resetPage();
        $this->unidade_id = null;
    }

    public function updatingUnidadeId(): void
    {
        $this->resetPage();
    }

    public function updatingBusca(): void
    {
        $this->resetPage();
    }

    private function ehHistorico(): bool
    {
        return $this->fonte === 'historica';
    }

    private function definirOrcamentoPadrao(ObrasConsultaService $obras): void
    {
        if ($this->orcamento_id) {
            return;
        }

        $primeiro = ($this->ehHistorico()
            ? $obras->orcamentosHistoricos()
            : $obras->orcamentosElaboracao())->first();

        $this->orcamento_id = $primeiro?->id;
    }

    public function render(ObrasConsultaService $obras)
    {
        $historico = $this->ehHistorico();

        $orcamentos = $historico
            ? $obras->orcamentosHistoricos()
            : $obras->orcamentosElaboracao();

        $unidades = $obras->unidadesComObras($historico, $this->orcamento_id);

        $query = $historico
            ? $obras->historicaQuery($this->orcamento_id, $this->unidade_id, $this->busca)
            : $obras->elaboracaoQuery($this->orcamento_id, $this->unidade_id, $this->busca);

        if ($historico) {
            $totais = (clone $query)->reorder()->selectRaw(
                'SUM(valor_inicial) as total_inicial, '.
                'SUM(dotacao_atualizada) as total_dotacao_atualizada, '.
                'SUM(empenhado) as total_empenhado, '.
                'SUM(liquidado) as total_liquidado, '.
                // total_pago é feature nova; nas LOAs históricas vem 0 → cai para `pago`.
                'SUM(CASE WHEN total_pago <> 0 THEN total_pago ELSE pago END) as total_pago'
            )->first();

            $obras_rows = $query->orderBy('unidade_id')->orderBy('subunidade_id')->orderBy('acao_id')->paginate(50);
        } else {
            $totais = (clone $query)->reorder()->selectRaw('SUM(valor) as total_planejado')->first();

            $obras_rows = $query->orderBy('unidade_id')->orderBy('subunidade_id')->orderBy('loa_acao_id')->paginate(50);
        }

        return view('livewire.obras.painel-obras', [
            'historico' => $historico,
            'orcamentos' => $orcamentos,
            'unidades' => $unidades,
            'obras' => $obras_rows,
            'totais' => $totais,
        ]);
    }
}
