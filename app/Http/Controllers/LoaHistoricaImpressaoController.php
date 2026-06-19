<?php

namespace App\Http\Controllers;

use App\Services\LoaHistoricaConsultaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoaHistoricaImpressaoController extends Controller
{
    public function __construct(
        private LoaHistoricaConsultaService $consulta
    ) {}

    public function admin(Request $request): View
    {
        $validated = $request->validate([
            'orcamento_id' => ['required', 'integer', 'exists:orcamentos,id'],
            'unidade_id' => ['nullable', 'integer', 'exists:unidades,id'],
            'busca' => ['nullable', 'string', 'max:255'],
        ]);

        $unidadeId = isset($validated['unidade_id']) ? (int) $validated['unidade_id'] : null;

        return $this->renderImpressao(
            orcamentoId: (int) $validated['orcamento_id'],
            unidadeId: $unidadeId,
            busca: $validated['busca'] ?? '',
            mostrarSecretaria: $unidadeId === null,
        );
    }

    public function usuario(Request $request): View
    {
        $unidadeId = auth()->user()?->unidade_id;
        if (! $unidadeId) {
            abort(403, 'Usuário sem unidade vinculada.');
        }

        $validated = $request->validate([
            'orcamento_id' => ['required', 'integer', 'exists:orcamentos,id'],
            'busca' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->renderImpressao(
            orcamentoId: (int) $validated['orcamento_id'],
            unidadeId: $unidadeId,
            busca: $validated['busca'] ?? '',
            mostrarSecretaria: false,
        );
    }

    private function renderImpressao(
        int $orcamentoId,
        ?int $unidadeId,
        string $busca,
        bool $mostrarSecretaria,
    ): View {
        $orcamento = $this->consulta->orcamentoHistorico($orcamentoId);
        $query = $this->consulta->despesasQuery($orcamentoId, $unidadeId, $busca);
        $despesas = $query
            ->orderBy('unidade_id')
            ->orderBy('subunidade_id')
            ->orderBy('acao_id')
            ->get();

        $meta = $this->consulta->totaisEParametrizacao($orcamentoId, $unidadeId, $query);

        return view('impressao.loa-historica', [
            'orcamento' => $orcamento,
            'unidade' => $this->consulta->unidadeFiltrada($unidadeId),
            'busca' => $busca,
            'despesas' => $despesas,
            'totais' => $meta['totais'],
            'paramTotais' => $meta['paramTotais'],
            'parametrizacoes' => $meta['parametrizacoes'],
            'mostrarSecretaria' => $mostrarSecretaria,
        ]);
    }
}
