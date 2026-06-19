<?php

namespace App\Http\Controllers;

use App\Models\LoaPreenchimento;
use App\Models\Orcamento;
use App\Models\Unidade;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoaRecenteImpressaoController extends Controller
{
    public function admin(Request $request): View
    {
        $validated = $request->validate([
            'orcamento_id' => ['required', 'integer', 'exists:orcamentos,id'],
            'unidade_id' => ['nullable', 'integer', 'exists:unidades,id'],
        ]);

        $unidadeId = isset($validated['unidade_id']) ? (int) $validated['unidade_id'] : null;

        return $this->render((int) $validated['orcamento_id'], $unidadeId, $unidadeId === null);
    }

    public function usuario(Request $request): View
    {
        $unidadeId = auth()->user()?->unidade_id;
        if (! $unidadeId) {
            abort(403, 'Usuário sem unidade vinculada.');
        }

        $validated = $request->validate([
            'orcamento_id' => ['required', 'integer', 'exists:orcamentos,id'],
        ]);

        return $this->render((int) $validated['orcamento_id'], (int) $unidadeId, false);
    }

    private function render(int $orcamentoId, ?int $unidadeId, bool $mostrarSecretaria): View
    {
        $orcamento = Orcamento::findOrFail($orcamentoId);

        $linhas = LoaPreenchimento::query()
            ->where('orcamento_id', $orcamentoId)
            ->when($unidadeId, fn ($q) => $q->where('unidade_id', $unidadeId))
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
            ->get();

        $totalFinal = (int) $linhas->sum(fn (LoaPreenchimento $l) => (int) $l->valor);
        $totalPreenchido = (int) $linhas->sum(fn (LoaPreenchimento $l) => (int) ($l->corte?->valor_original ?? $l->valor));

        return view('impressao.loa-recente', [
            'orcamento' => $orcamento,
            'unidade' => $unidadeId ? Unidade::find($unidadeId) : null,
            'linhas' => $linhas,
            'totalPreenchido' => $totalPreenchido,
            'totalFinal' => $totalFinal,
            'mostrarSecretaria' => $mostrarSecretaria,
        ]);
    }
}
