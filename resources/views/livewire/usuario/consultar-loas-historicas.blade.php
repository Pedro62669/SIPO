<div>
    {{-- Filtros --}}
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">LOA / Ano</label>
                <select wire:model.live="orcamento_id"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <option value="">— selecione —</option>
                    @foreach ($orcamentosHistoricos as $orc)
                        <option value="{{ $orc->id }}">LOA {{ $orc->ano }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Buscar</label>
                <input wire:model.live.debounce.400ms="busca" type="text"
                    placeholder="Ação, natureza, programa..."
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    {{ ! $orcamento_id ? 'disabled' : '' }}>
            </div>
        </div>
        @if ($orcamento_id)
            <div class="mt-4 flex justify-end">
                <a href="{{ route('usuario.loa-historica.imprimir', array_filter([
                    'orcamento_id' => $orcamento_id,
                    'busca' => $busca !== '' ? $busca : null,
                ])) }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-gray-800 rounded-md hover:bg-gray-900">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Imprimir LOA (todas as linhas)
                </a>
            </div>
        @endif
    </div>

    @if (! $orcamento_id)
        <div class="text-center py-16 text-gray-400">
            <svg class="mx-auto h-12 w-12 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-sm">Selecione uma LOA para visualizar os dados.</p>
            @if ($orcamentosHistoricos->isEmpty())
                <p class="text-xs mt-2 text-gray-400">Nenhuma LOA histórica disponível no momento.</p>
            @endif
        </div>
    @else
        {{-- Totalizadores --}}
        @if ($totais)
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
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
                    <p class="text-xs text-gray-500 uppercase">Pago</p>
                    <p class="text-lg font-bold text-teal-700">R$ {{ number_format(($totais->total_pago ?? 0) / 100, 2, ',', '.') }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Saldo da Dotação</p>
                    @php $saldoDot = ($totais->total_saldo_dotacao ?? 0); @endphp
                    <p class="text-lg font-bold {{ $saldoDot >= 0 ? 'text-gray-800' : 'text-red-600' }}">
                        R$ {{ number_format($saldoDot / 100, 2, ',', '.') }}
                    </p>
                </div>
            </div>
        @endif

        <div class="mb-6">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-semibold text-gray-900">Parametrização da sua secretaria</h3>
                <span class="text-xs text-gray-500">{{ $parametrizacoes->count() }} registros</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Total liberado</p>
                    <p class="text-lg font-bold text-blue-700">R$ {{ number_format(($paramTotais['total_liberado'] ?? 0) / 100, 2, ',', '.') }}</p>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <p class="text-xs text-gray-500 uppercase">Saldo vs. Empenhado</p>
                    @php $saldoVsEmpenhado = $paramTotais['saldo_vs_empenhado'] ?? null; @endphp
                    <p class="text-lg font-bold {{ $saldoVsEmpenhado >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                        R$ {{ number_format($saldoVsEmpenhado / 100, 2, ',', '.') }}
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left font-medium text-gray-600">Subunidade</th>
                            <th class="px-4 py-2 text-left font-medium text-gray-600">Fonte</th>
                            <th class="px-4 py-2 text-left font-medium text-gray-600">Classificação</th>
                            <th class="px-4 py-2 text-right font-medium text-gray-600">% ant.</th>
                            <th class="px-4 py-2 text-right font-medium text-gray-600">Valor liberado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($parametrizacoes as $p)
                            <tr>
                                <td class="px-4 py-2">{{ $p->subunidade?->rotulo ?? '—' }}</td>
                                <td class="px-4 py-2">{{ $p->fonte?->codigo }} — {{ $p->fonte?->descricao }}</td>
                                <td class="px-4 py-2">{{ $p->classificacao->label() }}</td>
                                <td class="px-4 py-2 text-right">{{ $p->percentual_anterior !== null ? number_format((float) $p->percentual_anterior, 2, ',', '.') : '—' }}</td>
                                <td class="px-4 py-2 text-right font-medium">R$ {{ number_format($p->valor_liberado / 100, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-gray-500">Nenhuma parametrização histórica importada.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Tabela --}}
        <div class="rounded-lg border border-gray-200 overflow-x-auto">
            <style>
                .loa-table-user tr.row-selected td { background-color: #bfdbfe !important; }
            </style>
            <table class="min-w-full divide-y divide-gray-200 text-xs whitespace-nowrap loa-table-user">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Subunidade</th>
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
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($despesas as $d)
                        @php
                            $creditosAdicionais = $d->total_creditos_adicionais ?: ($d->credito_suplementar + $d->credito_especial);
                            $totalPago = $d->total_pago ?: $d->pago;
                            $saldoALiquidar = $d->saldo_a_liquidar ?: ($d->empenhado - $d->liquidado);
                            $saldoDisponivel = $d->saldo_disponivel;
                        @endphp
                        <tr class="{{ $loop->even ? 'bg-gray-200' : 'bg-white' }} hover:bg-blue-100 cursor-pointer" onclick="this.classList.toggle('row-selected')">
                            <td class="px-3 py-1.5 text-gray-600">{{ $d->subunidade?->rotulo }}</td>
                            <td class="px-3 py-1.5 text-gray-600">{{ $d->programa?->descricao }}</td>
                            <td class="px-3 py-1.5 text-gray-600">
                                <span class="font-mono text-gray-400">{{ $d->acao?->codigo }}</span>
                                {{ $d->acao?->descricao }}
                            </td>
                            <td class="px-3 py-1.5 font-mono text-gray-600">{{ $d->numero_despesa }}</td>
                            <td class="px-3 py-1.5 font-mono text-gray-600" title="{{ $d->natureza?->descricao }}">{{ $d->natureza?->codigo }}</td>
                            <td class="px-3 py-1.5 font-mono text-gray-600">{{ $d->fonte?->codigo }}</td>
                            <td class="px-3 py-1.5 text-right text-gray-700">{{ number_format($d->valor_inicial / 100, 2, ',', '.') }}</td>
                            <td class="px-3 py-1.5 text-right text-purple-700">{{ number_format($creditosAdicionais / 100, 2, ',', '.') }}</td>
                            <td class="px-3 py-1.5 text-right text-orange-700">{{ number_format($d->reducao_creditos / 100, 2, ',', '.') }}</td>
                            <td class="px-3 py-1.5 text-right text-indigo-700">{{ number_format($d->dotacao_atualizada / 100, 2, ',', '.') }}</td>
                            <td class="px-3 py-1.5 text-right text-blue-700">{{ number_format($d->empenhado / 100, 2, ',', '.') }}</td>
                            <td class="px-3 py-1.5 text-right text-green-700">{{ number_format($d->liquidado / 100, 2, ',', '.') }}</td>
                            <td class="px-3 py-1.5 text-right text-teal-800 font-medium">{{ number_format($totalPago / 100, 2, ',', '.') }}</td>
                            <td class="px-3 py-1.5 text-right text-gray-700">{{ number_format($saldoALiquidar / 100, 2, ',', '.') }}</td>
                            <td class="px-3 py-1.5 text-right font-medium {{ $saldoDisponivel >= 0 ? 'text-gray-700' : 'text-red-600' }}">
                                {{ number_format($saldoDisponivel / 100, 2, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="15" class="px-3 py-8 text-center text-gray-400 text-sm">Nenhum registro encontrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $despesas->links() }}
        </div>
    @endif
</div>
