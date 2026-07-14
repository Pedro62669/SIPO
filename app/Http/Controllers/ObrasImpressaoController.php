<?php

namespace App\Http\Controllers;

use App\Models\Orcamento;
use App\Models\Unidade;
use App\Services\ObrasConsultaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ObrasImpressaoController extends Controller
{
    public function __construct(
        private ObrasConsultaService $obras
    ) {}

    public function imprimir(Request $request): View
    {
        $validated = $request->validate([
            'fonte' => ['nullable', 'in:elaboracao,historica'],
            'orcamento_id' => ['required', 'integer', 'exists:orcamentos,id'],
            'unidade_id' => ['nullable', 'integer', 'exists:unidades,id'],
            'busca' => ['nullable', 'string', 'max:255'],
        ]);

        $historico = ($validated['fonte'] ?? 'elaboracao') === 'historica';
        $orcamentoId = (int) $validated['orcamento_id'];
        $unidadeId = isset($validated['unidade_id']) ? (int) $validated['unidade_id'] : null;
        $busca = $validated['busca'] ?? '';

        $query = $historico
            ? $this->obras->historicaQuery($orcamentoId, $unidadeId, $busca)
            : $this->obras->elaboracaoQuery($orcamentoId, $unidadeId, $busca);

        if ($historico) {
            $obras = $query->orderBy('unidade_id')->orderBy('subunidade_id')->orderBy('acao_id')->get();
            $totais = (clone $query)->reorder()->selectRaw(
                'SUM(valor_inicial) as total_inicial, '.
                'SUM(dotacao_atualizada) as total_dotacao_atualizada, '.
                'SUM(empenhado) as total_empenhado, '.
                'SUM(liquidado) as total_liquidado, '.
                // total_pago é feature nova; nas LOAs históricas vem 0 → cai para `pago`.
                'SUM(CASE WHEN total_pago <> 0 THEN total_pago ELSE pago END) as total_pago'
            )->first();
        } else {
            $obras = $query->orderBy('unidade_id')->orderBy('subunidade_id')->orderBy('loa_acao_id')->get();
            $totais = (clone $query)->reorder()->selectRaw('SUM(valor) as total_planejado')->first();
        }

        return view('impressao.obras', [
            'historico' => $historico,
            'orcamento' => Orcamento::findOrFail($orcamentoId),
            'unidade' => $unidadeId ? Unidade::find($unidadeId) : null,
            'busca' => $busca,
            'obras' => $obras,
            'totais' => $totais,
        ]);
    }
}
