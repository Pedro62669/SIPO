<?php

namespace App\Http\Middleware;

use App\Models\Orcamento;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloqueia o acesso a rotas administrativas que editam um Orcamento
 * cujo flag `is_historico` está marcado, redirecionando para a tela
 * de consulta histórica com mensagem padronizada.
 *
 * Espera que a rota tenha o parâmetro {orcamento} com route-model binding.
 */
class EnsureOrcamentoEditavel
{
    public function handle(Request $request, Closure $next): Response
    {
        $orcamento = $request->route('orcamento');

        if ($orcamento instanceof Orcamento && $orcamento->is_historico) {
            return redirect()
                ->route('admin.loa-historica.consultar')
                ->with('status', 'LOAs anteriores são somente para consulta.');
        }

        return $next($request);
    }
}
