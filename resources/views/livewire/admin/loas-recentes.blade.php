<div>
    <x-flash-messages />

    {{-- Filtros --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">LOA</label>
            <select wire:model.live="orcamentoId"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                <option value="">Selecione…</option>
                @foreach ($orcamentos as $o)
                    <option value="{{ $o->id }}">{{ $o->tipo->value }} {{ $o->ano }} — {{ $o->status->value }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Secretaria</label>
            <select wire:model.live="filtroUnidadeId"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm"
                @disabled(! $orcamentoId)>
                <option value="">Todas as secretarias</option>
                @foreach ($unidadesFiltro as $u)
                    <option value="{{ $u->id }}">{{ $u->codigo }} — {{ $u->descricao }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            @if ($orcamentoId)
                <a href="{{ route('admin.loas-recentes.imprimir', array_filter(['orcamento_id' => $orcamentoId, 'unidade_id' => $filtroUnidadeId])) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    Imprimir / PDF
                </a>
            @endif
        </div>
    </div>

    @if (! $orcamentoId)
        <p class="text-sm text-gray-500">Selecione uma LOA para ver os dados preenchidos.</p>
    @elseif ($linhas->isEmpty())
        <p class="text-sm text-gray-500">Nenhum dado preenchido para esta LOA{{ $filtroUnidadeId ? ' nesta secretaria' : '' }}.</p>
    @else
        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Secretaria</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Subunidade</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Programa</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Ação</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Natureza</th>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Fonte</th>
                        <th class="px-3 py-2 text-right font-semibold text-gray-600">Preenchido</th>
                        <th class="px-3 py-2 text-right font-semibold text-gray-600">Valor final</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @foreach ($linhas as $linha)
                        @php
                            $preenchido = (int) ($linha->corte?->valor_original ?? $linha->valor);
                            $final = (int) $linha->valor;
                            $programa = $linha->loaAcao?->acaoOriginal?->programa;
                            $acaoCodigo = $linha->loaAcao?->acaoOriginal?->codigo;
                        @endphp
                        <tr wire:key="linha-{{ $linha->id }}">
                            <td class="px-3 py-2 text-gray-800">
                                {{ $linha->unidade ? trim($linha->unidade->codigo.' — '.$linha->unidade->descricao) : '—' }}
                            </td>
                            <td class="px-3 py-2 text-gray-700">{{ $linha->subunidade?->rotulo ?? '—' }}</td>
                            <td class="px-3 py-2 text-gray-700">
                                {{ $programa ? trim($programa->codigo.' — '.$programa->descricao) : '—' }}
                            </td>
                            <td class="px-3 py-2 text-gray-700">
                                {{ $acaoCodigo ? $acaoCodigo.' — ' : '' }}{{ $linha->loaAcao?->nome ?? '—' }}
                            </td>
                            <td class="px-3 py-2 text-gray-700">
                                {{ $linha->natureza ? trim($linha->natureza->codigo.' — '.$linha->natureza->descricao) : '—' }}
                            </td>
                            <td class="px-3 py-2 text-gray-700">
                                {{ $linha->fonte ? trim($linha->fonte->codigo.' — '.$linha->fonte->descricao) : '—' }}
                            </td>
                            <td class="px-3 py-2 text-right whitespace-nowrap text-gray-900">
                                R$ {{ number_format($preenchido, 2, ',', '.') }}
                            </td>
                            <td @class([
                                'px-3 py-2 text-right whitespace-nowrap font-medium',
                                'text-red-700' => $final < $preenchido,
                                'text-emerald-700' => $final > $preenchido,
                                'text-gray-900' => $final === $preenchido,
                            ])>
                                R$ {{ number_format($final, 2, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="6" class="px-3 py-2 text-right font-semibold text-gray-700">Totais</td>
                        <td class="px-3 py-2 text-right font-semibold text-gray-900 whitespace-nowrap">
                            R$ {{ number_format($totalPreenchido, 2, ',', '.') }}
                        </td>
                        <td class="px-3 py-2 text-right font-semibold text-gray-900 whitespace-nowrap">
                            R$ {{ number_format($totalFinal, 2, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-4">
            {{ $linhas->links() }}
        </div>
    @endif
</div>
