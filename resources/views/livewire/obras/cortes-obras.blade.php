<div>
    <x-flash-messages />

    <div class="mb-6">
        <h3 class="text-lg font-semibold text-gray-900">Cortes e aditivos de Obras</h3>
        <p class="text-sm text-gray-600 mt-1">
            Ajuste os valores das linhas de obras da LOA em elaboração — de todas as secretarias, restrito às naturezas de obras.
        </p>
    </div>

    {{-- Filtros --}}
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Orçamento (em elaboração)</label>
                <select wire:model.live="orcamentoId"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <option value="">— selecione —</option>
                    @foreach ($orcamentos as $orc)
                        <option value="{{ $orc->id }}">LOA {{ $orc->ano }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Secretaria</label>
                <select wire:model.live="filtroUnidadeId"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    {{ ! $orcamentoId ? 'disabled' : '' }}>
                    <option value="">Todas as secretarias</option>
                    @foreach ($unidades as $u)
                        <option value="{{ $u->id }}">{{ $u->codigo }} – {{ $u->descricao }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <div class="rounded-lg bg-white border border-gray-200 p-3 w-full">
                    <p class="text-xs text-gray-500 uppercase tracking-wide">Total planejado em obras</p>
                    <p class="text-lg font-bold text-indigo-700 mt-0.5">R$ {{ number_format($totalPlanejado, 0, ',', '.') }}</p>
                </div>
            </div>
        </div>
    </div>

    @if (! $orcamentoId)
        <div class="text-center py-16 text-gray-400">
            <p class="text-sm">Selecione um orçamento em elaboração para ajustar as obras.</p>
            @if ($orcamentos->isEmpty())
                <p class="text-xs mt-2">Nenhum orçamento em elaboração disponível.</p>
            @endif
        </div>
    @else
        {{-- Tabela de linhas de obra --}}
        <div class="rounded-lg border border-gray-200 overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Secretaria</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Subunidade</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Ação / Obra</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Natureza</th>
                        <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase">Fonte</th>
                        <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Valor atual</th>
                        <th class="px-3 py-2 text-center font-medium text-gray-500 uppercase">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($linhas as $line)
                        <tr class="{{ $loop->even ? 'bg-gray-50' : 'bg-white' }} hover:bg-blue-50 align-top">
                            <td class="px-3 py-2">
                                <span class="font-mono text-gray-400">{{ $line->unidade?->codigo }}</span>
                                {{ $line->unidade?->descricao }}
                            </td>
                            <td class="px-3 py-2 text-gray-600">{{ $line->subunidade?->rotulo }}</td>
                            <td class="px-3 py-2 text-gray-600">
                                <div>{{ $line->loaAcao?->nome ?? $line->loaAcao?->acaoOriginal?->descricao }}</div>
                                @if ($line->detalhamento)
                                    <div class="text-gray-400">{{ $line->detalhamento }}</div>
                                @endif
                                @if ($line->corte)
                                    <span class="inline-flex items-center mt-1 rounded-full px-2 py-0.5 text-[10px] font-medium
                                        {{ $line->corte->tipo === 'aditivo' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                        {{ $line->corte->tipo === 'aditivo' ? 'Aditivo aplicado' : 'Corte aplicado' }}
                                        (de R$ {{ number_format($line->corte->valor_original, 0, ',', '.') }})
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-2 font-mono text-gray-600" title="{{ $line->natureza?->descricao }}">{{ $line->natureza?->codigo }}</td>
                            <td class="px-3 py-2 font-mono text-gray-600">{{ $line->fonte?->codigo }}</td>
                            <td class="px-3 py-2 text-right font-semibold text-gray-900 whitespace-nowrap">R$ {{ number_format($line->valor, 0, ',', '.') }}</td>
                            <td class="px-3 py-2">
                                <div class="flex justify-center gap-1">
                                    <button type="button" wire:click="openCorteModal({{ $line->id }}, 'corte')"
                                        class="px-2 py-1 text-xs font-medium text-red-700 bg-red-50 border border-red-200 rounded hover:bg-red-100">
                                        Corte
                                    </button>
                                    <button type="button" wire:click="openCorteModal({{ $line->id }}, 'aditivo')"
                                        class="px-2 py-1 text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded hover:bg-emerald-100">
                                        Aditivo
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-8 text-center text-gray-400 text-sm">
                                Nenhuma linha de obra neste orçamento.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $linhas->links() }}
        </div>

        {{-- Cortes/aditivos registrados --}}
        @if ($cortesRegistrados->isNotEmpty())
            <div class="mt-8">
                <h4 class="text-sm font-semibold text-gray-700 mb-2">Últimos ajustes registrados</h4>
                <div class="rounded-lg border border-gray-200 divide-y divide-gray-100">
                    @foreach ($cortesRegistrados as $c)
                        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 text-sm">
                            <div class="text-gray-700">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium
                                    {{ $c->tipo === 'aditivo' ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                    {{ $c->tipo === 'aditivo' ? 'Aditivo' : 'Corte' }}
                                </span>
                                <span class="ml-1">{{ $c->loaPreenchimento?->unidade?->descricao ?? 'Linha removida' }}</span>
                            </div>
                            <div class="text-gray-600 font-mono text-xs">
                                R$ {{ number_format($c->valor_original, 0, ',', '.') }}
                                → R$ {{ number_format($c->valor_cortado, 0, ',', '.') }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

    {{-- Modal de corte/aditivo --}}
    @if ($showCorteModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div class="fixed inset-0 bg-gray-500/75" wire:click="closeCorteModal"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative bg-white rounded-lg shadow-xl max-w-md w-full p-6" @click.stop>
                    @php($isAditivo = $corteTipo === 'aditivo')
                    @php($delta = (int) $corteNovoValor - (int) $corteValorAtual)
                    <h4 class="text-lg font-semibold text-gray-900 mb-4">
                        {{ $isAditivo ? 'Aplicar aditivo na obra' : 'Aplicar corte na obra' }}
                    </h4>
                    <form wire:submit="aplicarCorte" class="space-y-4">
                        <div>
                            <span class="block text-sm font-medium text-gray-700 mb-1">Tipo de alteração</span>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex items-center gap-2 rounded-md border p-2 cursor-pointer text-sm
                                    {{ !$isAditivo ? 'border-red-500 bg-red-50 text-red-700' : 'border-gray-200 text-gray-600' }}">
                                    <input type="radio" wire:model.live="corteTipo" value="corte" class="text-red-600">
                                    <span>Corte (−)</span>
                                </label>
                                <label class="flex items-center gap-2 rounded-md border p-2 cursor-pointer text-sm
                                    {{ $isAditivo ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-gray-200 text-gray-600' }}">
                                    <input type="radio" wire:model.live="corteTipo" value="aditivo" class="text-emerald-600">
                                    <span>Aditivo (+)</span>
                                </label>
                            </div>
                            @error('corteTipo')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-md border border-gray-200 bg-gray-50 p-3">
                                <p class="text-xs text-gray-500 uppercase tracking-wide">Valor anterior</p>
                                <p class="text-lg font-semibold text-gray-900 mt-1">R$ {{ number_format($corteValorAtual, 0, ',', '.') }}</p>
                            </div>
                            <div class="rounded-md border p-3 {{ $isAditivo ? 'border-emerald-200 bg-emerald-50' : 'border-red-200 bg-red-50' }}">
                                <p class="text-xs uppercase tracking-wide {{ $isAditivo ? 'text-emerald-700' : 'text-red-700' }}">Valor após alteração</p>
                                <p class="text-lg font-semibold mt-1 {{ $isAditivo ? 'text-emerald-900' : 'text-red-900' }}">R$ {{ number_format((int) $corteNovoValor, 0, ',', '.') }}</p>
                            </div>
                        </div>
                        <div>
                            <label for="corte-novo-valor" class="block text-sm font-medium text-gray-700">
                                Informe o valor após alteração (reais inteiros)
                            </label>
                            <input id="corte-novo-valor" type="number" min="0" step="1" wire:model.live="corteNovoValor"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            @if ($delta !== 0)
                                <p class="mt-1 text-xs {{ $delta > 0 ? 'text-emerald-700' : 'text-red-600' }}">
                                    Diferença: {{ $delta > 0 ? '+' : '−' }}R$ {{ number_format(abs($delta), 0, ',', '.') }}
                                </p>
                            @endif
                            @error('corteNovoValor')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="corte-justificativa" class="block text-sm font-medium text-gray-700">Justificativa (opcional)</label>
                            <textarea id="corte-justificativa" wire:model="corteJustificativa" rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm"></textarea>
                            @error('corteJustificativa')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" wire:click="closeCorteModal"
                                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="px-4 py-2 text-sm font-medium text-white rounded-md
                                    {{ $isAditivo ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-red-600 hover:bg-red-700' }}">
                                {{ $isAditivo ? 'Aplicar aditivo' : 'Aplicar corte' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
