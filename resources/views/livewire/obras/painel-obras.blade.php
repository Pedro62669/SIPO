<div>
    <x-flash-messages />

    {{-- Alternância de base: LOA em elaboração x históricas importadas --}}
    <div class="mb-4 inline-flex rounded-lg border border-gray-200 bg-gray-50 p-1">
        <button type="button" wire:click="$set('fonte', 'elaboracao')"
            class="px-4 py-1.5 text-sm font-medium rounded-md transition {{ ! $historico ? 'bg-white text-indigo-700 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
            LOA em elaboração
        </button>
        <button type="button" wire:click="$set('fonte', 'historica')"
            class="px-4 py-1.5 text-sm font-medium rounded-md transition {{ $historico ? 'bg-white text-indigo-700 shadow-sm' : 'text-gray-500 hover:text-gray-700' }}">
            LOAs anteriores
        </button>
    </div>

    {{-- Filtros --}}
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">{{ $historico ? 'LOA / Ano' : 'Orçamento' }}</label>
                <select wire:model.live="orcamento_id"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <option value="">— selecione —</option>
                    @foreach ($orcamentos as $orc)
                        <option value="{{ $orc->id }}">LOA {{ $orc->ano }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Secretaria</label>
                <select wire:model.live="unidade_id"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    {{ ! $orcamento_id ? 'disabled' : '' }}>
                    <option value="">Todas as secretarias</option>
                    @foreach ($unidades as $u)
                        <option value="{{ $u->id }}">{{ $u->codigo }} – {{ $u->descricao }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Buscar</label>
                <input wire:model.live.debounce.400ms="busca" type="text"
                    placeholder="Obra, ação, natureza, fonte..."
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    {{ ! $orcamento_id ? 'disabled' : '' }}>
            </div>
        </div>
        @if ($orcamento_id)
            <div class="mt-4 flex justify-end">
                <a href="{{ route('obras.imprimir', array_filter([
                    'fonte' => $fonte,
                    'orcamento_id' => $orcamento_id,
                    'unidade_id' => $unidade_id,
                    'busca' => $busca !== '' ? $busca : null,
                ])) }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-gray-800 rounded-md hover:bg-gray-900">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Imprimir obras
                </a>
            </div>
        @endif
    </div>

    @if (! $orcamento_id)
        <div class="text-center py-16 text-gray-400">
            <svg class="mx-auto h-12 w-12 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-sm">Selecione um orçamento para visualizar as obras.</p>
            @if ($orcamentos->isEmpty())
                <p class="text-xs mt-2">Nenhum orçamento {{ $historico ? 'histórico importado' : 'em elaboração' }} disponível.</p>
            @endif
        </div>
    @else
        {{-- Totalizadores --}}
        @if ($historico)
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Dotação Inicial</p>
                    <p class="text-lg font-bold text-gray-800">R$ {{ number_format(($totais->total_inicial ?? 0) / 100, 2, ',', '.') }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Dotação Atualizada</p>
                    <p class="text-lg font-bold text-indigo-700">R$ {{ number_format(($totais->total_dotacao_atualizada ?? 0) / 100, 2, ',', '.') }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Empenhado</p>
                    <p class="text-lg font-bold text-blue-700">R$ {{ number_format(($totais->total_empenhado ?? 0) / 100, 2, ',', '.') }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Liquidado</p>
                    <p class="text-lg font-bold text-green-700">R$ {{ number_format(($totais->total_liquidado ?? 0) / 100, 2, ',', '.') }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Total Pago</p>
                    <p class="text-lg font-bold text-teal-700">R$ {{ number_format(($totais->total_pago ?? 0) / 100, 2, ',', '.') }}</p>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Total planejado em obras</p>
                    <p class="text-lg font-bold text-indigo-700">R$ {{ number_format(($totais->total_planejado ?? 0), 2, ',', '.') }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Linhas de obra</p>
                    <p class="text-lg font-bold text-gray-800">{{ $obras->total() }}</p>
                </div>
            </div>
        @endif

        {{-- Tabela --}}
        <div class="rounded-lg border border-gray-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs whitespace-nowrap">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Secretaria</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Subunidade</th>
                        @if ($historico)
                            <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Programa</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Ação</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Ficha</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Natureza</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Fonte</th>
                            <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Dot. Inicial</th>
                            <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Total Créd. Adicionais</th>
                            <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Redução de Créditos</th>
                            <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Dot. Atualizada</th>
                            <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Empenhado</th>
                            <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Liquidado</th>
                            <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Total Pago</th>
                            <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Saldo a Liquidar</th>
                            <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Saldo Disponível</th>
                        @else
                            <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Ação / Obra</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Natureza</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Fonte</th>
                            <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Valor planejado</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($obras as $o)
                        <tr class="{{ $loop->even ? 'bg-gray-100' : 'bg-white' }} hover:bg-blue-50">
                            <td class="px-3 py-1.5">
                                <span class="font-mono text-gray-400">{{ $o->unidade?->codigo }}</span>
                                {{ $o->unidade?->descricao }}
                            </td>
                            <td class="px-3 py-1.5 text-gray-600">{{ $o->subunidade?->rotulo }}</td>
                            @if ($historico)
                                @php
                                    $creditosAdicionais = $o->total_creditos_adicionais ?: ($o->credito_suplementar + $o->credito_especial);
                                    $totalPago = $o->total_pago ?: $o->pago;
                                    $saldoALiquidar = $o->saldo_a_liquidar ?: ($o->empenhado - $o->liquidado);
                                @endphp
                                <td class="px-3 py-1.5 text-gray-600">{{ $o->programa?->descricao }}</td>
                                <td class="px-3 py-1.5 text-gray-600">
                                    <span class="font-mono text-gray-400">{{ $o->acao?->codigo }}</span>
                                    {{ $o->acao?->descricao }}
                                </td>
                                <td class="px-3 py-1.5 font-mono text-gray-600">{{ $o->numero_despesa }}</td>
                                <td class="px-3 py-1.5 font-mono text-gray-600" title="{{ $o->natureza?->descricao }}">{{ $o->natureza?->codigo }}</td>
                                <td class="px-3 py-1.5 font-mono text-gray-600">{{ $o->fonte?->codigo }}</td>
                                <td class="px-3 py-1.5 text-right text-gray-700">{{ number_format($o->valor_inicial / 100, 2, ',', '.') }}</td>
                                <td class="px-3 py-1.5 text-right text-purple-700">{{ number_format($creditosAdicionais / 100, 2, ',', '.') }}</td>
                                <td class="px-3 py-1.5 text-right text-orange-700">{{ number_format($o->reducao_creditos / 100, 2, ',', '.') }}</td>
                                <td class="px-3 py-1.5 text-right text-indigo-700">{{ number_format($o->dotacao_atualizada / 100, 2, ',', '.') }}</td>
                                <td class="px-3 py-1.5 text-right text-blue-700">{{ number_format($o->empenhado / 100, 2, ',', '.') }}</td>
                                <td class="px-3 py-1.5 text-right text-green-700">{{ number_format($o->liquidado / 100, 2, ',', '.') }}</td>
                                <td class="px-3 py-1.5 text-right text-teal-800 font-medium">{{ number_format($totalPago / 100, 2, ',', '.') }}</td>
                                <td class="px-3 py-1.5 text-right text-gray-700">{{ number_format($saldoALiquidar / 100, 2, ',', '.') }}</td>
                                <td class="px-3 py-1.5 text-right font-medium {{ $o->saldo_disponivel >= 0 ? 'text-gray-700' : 'text-red-600' }}">
                                    {{ number_format($o->saldo_disponivel / 100, 2, ',', '.') }}
                                </td>
                            @else
                                <td class="px-3 py-1.5 text-gray-600">
                                    <div>{{ $o->loaAcao?->nome ?? $o->loaAcao?->acaoOriginal?->descricao }}</div>
                                    @if ($o->detalhamento)
                                        <div class="text-gray-400">{{ $o->detalhamento }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-1.5 font-mono text-gray-600" title="{{ $o->natureza?->descricao }}">{{ $o->natureza?->codigo }}</td>
                                <td class="px-3 py-1.5 font-mono text-gray-600">{{ $o->fonte?->codigo }}</td>
                                <td class="px-3 py-1.5 text-right text-indigo-700 font-medium">{{ number_format($o->valor, 2, ',', '.') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $historico ? 16 : 6 }}" class="px-3 py-8 text-center text-gray-400 text-sm">
                                Nenhuma obra encontrada para este orçamento.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $obras->links() }}
        </div>
    @endif
</div>
