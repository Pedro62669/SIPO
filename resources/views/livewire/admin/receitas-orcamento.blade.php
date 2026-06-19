<div>
    @if (!$orcamento)
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <p class="text-gray-600">Orçamento não encontrado.</p>
        </div>
    @else
        <x-flash-messages />

        @unless ($embedded)
            <div class="bg-white shadow-sm sm:rounded-lg px-6 py-5 mb-6 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Receita Importada</h3>
                    <p class="text-sm text-gray-500 mt-1">
                        {{ $orcamento->tipo->value }} {{ $orcamento->ano }} · Valores em reais. Clique em uma fonte para expandir as linhas.
                    </p>
                </div>
                <a href="{{ route('admin.orcamento.parametrizacao', ['orcamento' => $orcamento->id]) }}" wire:navigate
                    class="text-sm font-medium text-blue-600 hover:text-blue-800 shrink-0">
                    Parametrização deste orçamento →
                </a>
            </div>
        @else
            <div class="mb-6">
                <h4 class="text-base font-semibold text-gray-900">Receita importada</h4>
                <p class="text-sm text-gray-500 mt-1">Valores em reais. Clique em uma fonte para expandir as linhas e editar valores.</p>
            </div>
        @endunless

        {{-- Cards de totais --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="rounded-lg bg-white border border-gray-200 shadow-sm p-4">
                <p class="text-xs text-gray-500 uppercase tracking-wide">Total de fontes</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">{{ $grupos->count() }}</p>
            </div>
            <div class="rounded-lg bg-white border border-gray-200 shadow-sm p-4">
                <p class="text-xs text-gray-500 uppercase tracking-wide">Total de linhas</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">{{ $grupos->sum('qtd') }}</p>
            </div>
            <div class="rounded-lg bg-emerald-50 border border-emerald-100 p-4">
                <p class="text-xs text-emerald-700 uppercase tracking-wide">Total líquido (bruto − deduções + adições)</p>
                <p class="text-2xl font-bold text-emerald-900 mt-1">
                    R$ {{ number_format($totalLiquidoGeral / 100, 2, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Tabela com acordeão por fonte --}}
        <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200">
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Fonte / Descrição</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide whitespace-nowrap">Valor bruto</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide whitespace-nowrap">Deduções</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide whitespace-nowrap">Adições</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide whitespace-nowrap">Total líquido</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide whitespace-nowrap">Ações</th>
                        </tr>
                    </thead>

                    @forelse ($grupos as $grupo)
                        <tbody x-data="{ open: false }" class="group">
                            {{-- Linha do grupo (fonte) --}}
                            <tr @click="open = !open"
                                class="cursor-pointer border-b border-gray-100 transition-colors duration-150"
                                :class="open ? 'bg-indigo-50 border-indigo-100' : 'hover:bg-gray-50'">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex items-center justify-center w-5 h-5 rounded-full bg-white border border-gray-200 shrink-0 shadow-sm transition-colors duration-150"
                                            :class="open ? 'border-indigo-300 bg-indigo-50' : ''">
                                            <svg class="w-3 h-3 text-gray-400 transition-transform duration-200"
                                                :class="open ? 'rotate-90 text-indigo-500' : ''"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                            </svg>
                                        </span>
                                        <span class="font-mono font-semibold text-gray-900">{{ $grupo['fonte'] }}</span>
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium transition-colors duration-150"
                                            :class="open ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500'">
                                            {{ $grupo['qtd'] }} {{ $grupo['qtd'] === 1 ? 'linha' : 'linhas' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right font-medium text-gray-700 tabular-nums whitespace-nowrap">
                                    R$ {{ number_format($grupo['total_bruto_centavos'] / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-right tabular-nums whitespace-nowrap {{ $grupo['total_deducoes_centavos'] > 0 ? 'text-red-600 font-medium' : 'text-gray-400' }}">
                                    @if ($grupo['total_deducoes_centavos'] > 0)
                                        − R$ {{ number_format($grupo['total_deducoes_centavos'] / 100, 2, ',', '.') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right tabular-nums whitespace-nowrap {{ $grupo['total_adicoes_centavos'] > 0 ? 'text-emerald-600 font-medium' : 'text-gray-400' }}">
                                    @if ($grupo['total_adicoes_centavos'] > 0)
                                        + R$ {{ number_format($grupo['total_adicoes_centavos'] / 100, 2, ',', '.') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right font-semibold tabular-nums whitespace-nowrap text-emerald-700">
                                    R$ {{ number_format($grupo['total_liquido_centavos'] / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-6 py-4"></td>
                            </tr>

                            {{-- Sub-linhas individuais --}}
                            @foreach ($grupo['linhas'] as $receita)
                                <tr x-show="open" x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0"
                                    x-transition:enter-end="opacity-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100"
                                    x-transition:leave-end="opacity-0"
                                    wire:key="receita-{{ $receita->id }}"
                                    class="border-b border-indigo-50 bg-indigo-50/20 last:border-b-0">
                                    <td class="px-6 py-3 pl-16">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-0.5 h-5 rounded-full bg-indigo-200 shrink-0"></div>
                                            <span class="font-mono text-xs text-indigo-600 bg-white border border-gray-200 rounded px-1.5 py-0.5 shrink-0">
                                                {{ $receita->natureza_receita }}
                                            </span>
                                            <span class="text-gray-700 text-sm">{{ $receita->descricao }}</span>
                                            @if ($receita->deducao_centavos > 0)
                                                <span class="shrink-0 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-red-50 text-red-600 border border-red-200">
                                                    ↓ dedução
                                                </span>
                                            @elseif ($receita->adicao_centavos > 0)
                                                <span class="shrink-0 inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-600 border border-emerald-200">
                                                    ↑ adição
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    @if ($editingId === $receita->id)
                                        {{-- Modo edição --}}
                                        <td colspan="4" class="px-6 py-2.5">
                                            <div class="flex items-center justify-end gap-2" @click.stop>
                                                <span class="text-xs text-gray-500">R$</span>
                                                <input type="text" wire:model="editingValor"
                                                    class="w-40 rounded-md border-gray-300 shadow-sm text-sm text-right tabular-nums
                                                        @error('editingValor') border-red-400 ring-1 ring-red-400 @enderror"
                                                    placeholder="0,00"
                                                    @keydown.enter="$wire.saveEdit()"
                                                    @keydown.escape="$wire.cancelEdit()">
                                                <button type="button" wire:click.stop="saveEdit"
                                                    class="px-3 py-1.5 rounded-md bg-emerald-600 text-white text-xs font-medium hover:bg-emerald-700">
                                                    Salvar
                                                </button>
                                                <button type="button" wire:click.stop="cancelEdit"
                                                    class="px-3 py-1.5 rounded-md bg-white border border-gray-300 text-gray-700 text-xs font-medium hover:bg-gray-50">
                                                    Cancelar
                                                </button>
                                            </div>
                                            @error('editingValor')
                                                <p class="mt-1 text-right text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        </td>
                                        <td></td>
                                    @else
                                        {{-- Modo exibição --}}
                                        <td class="px-6 py-3 text-right text-sm tabular-nums whitespace-nowrap text-gray-700">
                                            R$ {{ number_format($receita->bruto_centavos / 100, 2, ',', '.') }}
                                        </td>
                                        <td class="px-6 py-3 text-right text-sm tabular-nums whitespace-nowrap {{ $receita->deducao_centavos > 0 ? 'text-red-600' : '' }}">
                                            @if ($receita->deducao_centavos > 0)
                                                − R$ {{ number_format($receita->deducao_centavos / 100, 2, ',', '.') }}
                                            @else
                                                <span class="text-gray-300">—</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-3 text-right text-sm tabular-nums whitespace-nowrap {{ $receita->adicao_centavos > 0 ? 'text-emerald-600' : '' }}">
                                            @if ($receita->adicao_centavos > 0)
                                                + R$ {{ number_format($receita->adicao_centavos / 100, 2, ',', '.') }}
                                            @else
                                                <span class="text-gray-300">—</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-3 text-right text-sm font-medium tabular-nums whitespace-nowrap text-gray-900">
                                            R$ {{ number_format($receita->liquido_centavos / 100, 2, ',', '.') }}
                                        </td>
                                        <td class="px-6 py-3 text-right" @click.stop>
                                            <button type="button" wire:click.stop="openEdit({{ $receita->id }})"
                                                class="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-800">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                Editar
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    @empty
                        <tbody>
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                                    Nenhuma receita importada para este orçamento.
                                </td>
                            </tr>
                        </tbody>
                    @endforelse

                    @if ($grupos->isNotEmpty())
                        <tfoot>
                            <tr class="border-t-2 border-gray-200 bg-gray-50">
                                <td class="px-6 py-4 pl-16 font-bold text-gray-900">Total geral</td>
                                <td class="px-6 py-4 text-right font-bold text-gray-900 tabular-nums whitespace-nowrap">
                                    R$ {{ number_format($totalBrutoGeral / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 text-right font-bold tabular-nums whitespace-nowrap {{ $totalDeducoesGeral > 0 ? 'text-red-600' : 'text-gray-400' }}">
                                    @if ($totalDeducoesGeral > 0)
                                        − R$ {{ number_format($totalDeducoesGeral / 100, 2, ',', '.') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right font-bold tabular-nums whitespace-nowrap {{ $totalAdicoesGeral > 0 ? 'text-emerald-600' : 'text-gray-400' }}">
                                    @if ($totalAdicoesGeral > 0)
                                        + R$ {{ number_format($totalAdicoesGeral / 100, 2, ',', '.') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right font-bold text-emerald-700 tabular-nums whitespace-nowrap">
                                    R$ {{ number_format($totalLiquidoGeral / 100, 2, ',', '.') }}
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif
</div>
