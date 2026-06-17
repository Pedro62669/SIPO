<?php

namespace Tests\Feature\Middleware;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Http\Middleware\EnsureOrcamentoEditavel;
use App\Models\Orcamento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class EnsureOrcamentoEditavelTest extends TestCase
{
    use RefreshDatabase;

    private function executar(Orcamento $orcamento)
    {
        $request = Request::create('/admin/orcamento/'.$orcamento->id.'/parametrizacao', 'GET');

        $route = new Route(['GET'], '/admin/orcamento/{orcamento}/parametrizacao', fn () => null);
        $route->bind($request);
        $route->setParameter('orcamento', $orcamento);
        $request->setRouteResolver(fn () => $route);

        $middleware = new EnsureOrcamentoEditavel;

        return $middleware->handle($request, fn () => new Response('ok'));
    }

    public function test_orcamento_nao_historico_passa_pelo_middleware(): void
    {
        $orcamento = Orcamento::create([
            'ano' => 2030,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Aberto,
            'prazo_preenchimento' => Carbon::today()->addDays(10),
            'is_historico' => false,
        ]);

        $resposta = $this->executar($orcamento);

        $this->assertSame(200, $resposta->getStatusCode());
        $this->assertSame('ok', $resposta->getContent());
    }

    public function test_orcamento_historico_redireciona_para_consulta_historica(): void
    {
        $orcamento = Orcamento::create([
            'ano' => 2010,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Aberto,
            'is_historico' => true,
        ]);

        $resposta = $this->executar($orcamento);

        $this->assertInstanceOf(RedirectResponse::class, $resposta);
        $this->assertStringContainsString('loa-historica/consultar', $resposta->getTargetUrl());
        $this->assertSame(
            'LOAs anteriores são somente para consulta.',
            $resposta->getSession()->get('status')
        );
    }
}
