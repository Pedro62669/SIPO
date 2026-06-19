<?php

namespace App\Livewire\Usuario;

use App\Models\LoaPreenchimento;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Component;
use Livewire\WithPagination;

class LoasRecentes extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'tailwind';

    private const PER_PAGE = 10;

    public function render()
    {
        $unidadeId = auth()->user()->unidade_id;

        // LOAs criadas no sistema (não-históricas) em que a secretaria foi
        // parametrizada (recebeu verba) ou já lançou algum preenchimento.
        $orcamentos = $unidadeId
            ? Orcamento::query()
                ->where('is_historico', false)
                ->where(function ($q) use ($unidadeId) {
                    $q->whereIn('id', ParametrizacaoSecretaria::query()->where('unidade_id', $unidadeId)->select('orcamento_id'))
                        ->orWhereIn('id', LoaPreenchimento::query()->where('unidade_id', $unidadeId)->select('orcamento_id'));
                })
                ->orderByDesc('ano')
                ->orderByDesc('id')
                ->paginate(self::PER_PAGE)
            : new LengthAwarePaginator([], 0, self::PER_PAGE);

        $orcIds = $orcamentos->getCollection()->pluck('id');

        $liberadoPorOrcamento = ParametrizacaoSecretaria::query()
            ->whereIn('orcamento_id', $orcIds)
            ->where('unidade_id', $unidadeId)
            ->groupBy('orcamento_id')
            ->selectRaw('orcamento_id, SUM(valor_liberado) as total')
            ->pluck('total', 'orcamento_id');

        $preenchidoPorOrcamento = LoaPreenchimento::query()
            ->whereIn('orcamento_id', $orcIds)
            ->where('unidade_id', $unidadeId)
            ->groupBy('orcamento_id')
            ->selectRaw('orcamento_id, SUM(valor) as total')
            ->pluck('total', 'orcamento_id');

        return view('livewire.usuario.loas-recentes', [
            'orcamentos' => $orcamentos,
            'liberadoPorOrcamento' => $liberadoPorOrcamento,
            'preenchidoPorOrcamento' => $preenchidoPorOrcamento,
            'unidadeId' => $unidadeId,
        ]);
    }
}
