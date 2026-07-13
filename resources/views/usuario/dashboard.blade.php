<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Elaboração da LOA - {{ auth()->user()->unidade?->descricao ?? 'Sem unidade' }}
            @unless (auth()->user()->ehPrincipal())
                @if (auth()->user()->subunidade)
                    <span class="text-gray-500 font-normal">/ {{ auth()->user()->subunidade->rotulo }}</span>
                @endif
            @endunless
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @php
                $unidadeIdUser = auth()->user()->unidade_id;
                $orcamentosAbertos = \App\Models\Orcamento::where('status', 'aberto')
                    ->orderByDesc('ano')
                    ->orderByDesc('id')
                    ->get()
                    // Só exibe LOAs em que a secretaria foi liberada (parametrizada)
                    // pelo admin. Sem liberação a LOA não aparece para a unidade.
                    ->filter(fn ($o) => $o->unidadeEnvolvida($unidadeIdUser))
                    ->values();
                // Prioriza a LOA que o usuário realmente pode editar (prazo válido,
                // possivelmente estendido para sua unidade). Cai para a mais recente
                // só quando nenhuma estiver editável.
                $orcamentoAberto = $orcamentosAbertos
                    ->first(fn ($o) => $o->podeEditarPorUnidade($unidadeIdUser))
                    ?? $orcamentosAbertos->first();
            @endphp

            @if($orcamentoAberto)
                @php
                    $unidadeIdAtual = auth()->user()->unidade_id;
                    $totalLiberadoCentavos = (int) \App\Models\ParametrizacaoSecretaria::where('orcamento_id', $orcamentoAberto->id)
                        ->where('unidade_id', $unidadeIdAtual)->sum('valor_liberado');
                    $totalPreenchidoReais = (int) \App\Models\LoaPreenchimento::where('orcamento_id', $orcamentoAberto->id)
                        ->where('unidade_id', $unidadeIdAtual)->sum('valor');
                    $totalPreenchidoCentavos = $totalPreenchidoReais * 100;
                    $percentual = $totalLiberadoCentavos > 0 ? round(($totalPreenchidoCentavos / $totalLiberadoCentavos) * 100) : 0;
                    $podeEditar = $orcamentoAberto->podeEditarPorUnidade($unidadeIdAtual);
                    $prazoFinal = $orcamentoAberto->prazoFinalParaUnidade($unidadeIdAtual);
                @endphp
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900">
                                    {{ $orcamentoAberto->tipo->value }} {{ $orcamentoAberto->ano }} -
                                    @if ($podeEditar)
                                        <span class="text-green-600">Aberto</span>
                                    @else
                                        <span class="text-red-600">Prazo expirado</span>
                                    @endif
                                </h3>
                                <p class="text-sm text-gray-500 mt-1">
                                    Prazo para elaboração: {{ $prazoFinal?->format('d/m/Y') ?? 'Não definido' }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm text-gray-500">Total liberado</p>
                                <p class="text-2xl font-bold text-gray-900">R$ {{ number_format($totalLiberadoCentavos / 100, 2, ',', '.') }}</p>
                                <p class="text-sm {{ $percentual > 100 ? 'text-red-500' : 'text-green-500' }}">
                                    {{ $percentual }}% executado (R$ {{ number_format($totalPreenchidoCentavos / 100, 2, ',', '.') }})
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                @unless (auth()->user()->ehPrincipal())
                    <div class="mb-6 rounded-md bg-blue-50 border border-blue-200 p-4 text-sm text-blue-900 flex items-start gap-2">
                        <svg class="w-5 h-5 text-blue-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z" />
                        </svg>
                        <p>Você preenche a sua parte da LOA. <strong>O envio é feito pelo secretário</strong>, que revisa o preenchimento antes de enviar.</p>
                    </div>
                @endunless

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <a href="{{ route('usuario.loa.preencher', $orcamentoAberto) }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow cursor-pointer">
                        <div class="p-6 text-center">
                            <svg class="h-12 w-12 text-blue-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            <h4 class="font-medium text-gray-900">Preencher LOA</h4>
                            <p class="text-xs text-gray-500 mt-1">Lançar valores por ação</p>
                        </div>
                    </a>

                    <a href="{{ route('usuario.loa.metas-acoes', $orcamentoAberto) }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow cursor-pointer">
                        <div class="p-6 text-center">
                            <svg class="h-12 w-12 text-green-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                            <h4 class="font-medium text-gray-900">Metas e Ações</h4>
                            <p class="text-xs text-gray-500 mt-1">Gerenciar ações da LOA</p>
                        </div>
                    </a>

@if (auth()->user()->ehPrincipal())
                    <a href="{{ route('usuario.loa.enviar', $orcamentoAberto) }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow cursor-pointer">
                        <div class="p-6 text-center">
                            <svg class="h-12 w-12 text-purple-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                            </svg>
                            <h4 class="font-medium text-gray-900">Enviar Orçamento</h4>
                            <p class="text-xs text-gray-500 mt-1">Submeter para aprovação</p>
                        </div>
                    </a>
                    @endif

                    <a href="{{ route('usuario.loas-recentes') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow cursor-pointer">
                        <div class="p-6 text-center">
                            <svg class="h-12 w-12 text-green-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <h4 class="font-medium text-gray-900">LOAs Recentes</h4>
                            <p class="text-xs text-gray-500 mt-1">LOAs do sistema</p>
                        </div>
                    </a>

                    <a href="{{ route('usuario.loa-historica') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow cursor-pointer">
                        <div class="p-6 text-center">
                            <svg class="h-12 w-12 text-indigo-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <h4 class="font-medium text-gray-900">LOAs Antigos</h4>
                            <p class="text-xs text-gray-500 mt-1">Consultar histórico</p>
                        </div>
                    </a>
                </div>
            @else
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
                    <p class="text-yellow-700">Nenhum orçamento aberto no momento. Aguarde a liberação pela Secretaria de Planejamento.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <a href="{{ route('usuario.loas-recentes') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow cursor-pointer">
                        <div class="p-6 text-center">
                            <svg class="h-12 w-12 text-green-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <h4 class="font-medium text-gray-900">LOAs Recentes</h4>
                            <p class="text-xs text-gray-500 mt-1">LOAs do sistema</p>
                        </div>
                    </a>

                    <a href="{{ route('usuario.loa-historica') }}" class="bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition-shadow cursor-pointer">
                        <div class="p-6 text-center">
                            <svg class="h-12 w-12 text-indigo-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <h4 class="font-medium text-gray-900">LOAs Antigos</h4>
                            <p class="text-xs text-gray-500 mt-1">Consultar histórico</p>
                        </div>
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
