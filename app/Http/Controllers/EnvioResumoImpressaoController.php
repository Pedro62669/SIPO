<?php

namespace App\Http\Controllers;

use App\Models\Orcamento;
use App\Services\EnvioResumoService;
use Illuminate\View\View;

class EnvioResumoImpressaoController extends Controller
{
    /**
     * Tela de impressão do resumo "Valores por fundo" da secretaria logada.
     * Restrita ao usuário principal (mesma regra da tela de envio).
     */
    public function usuario(Orcamento $orcamento, EnvioResumoService $resumo): View
    {
        $user = auth()->user();
        abort_unless($user?->ehPrincipal(), 403);

        $unidadeId = $user->unidade_id;
        abort_unless($unidadeId, 403, 'Usuário sem unidade vinculada.');

        $rowsPorFundo = $resumo->valoresPorFundo($orcamento->id, (int) $unidadeId);

        return view('impressao.valores-por-fundo', [
            'orcamento' => $orcamento,
            'unidade' => $user->unidade,
            'rowsPorFundo' => $rowsPorFundo,
            'totalLiberadoCentavos' => (int) $rowsPorFundo->sum('liberado_centavos'),
            'totalPreenchidoCentavos' => (int) $rowsPorFundo->sum('preenchido_centavos'),
        ]);
    }
}
