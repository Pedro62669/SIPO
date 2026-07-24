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
            <div class="mt-4 flex flex-wrap justify-end gap-2">
                @if ($podeEditar)
                    <button type="button" wire:click="openCreateModal"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-white bg-brand-primary rounded-md hover:bg-brand-primary-dark">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Adicionar obra
                    </button>
                @endif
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

        {{-- Regra da fonte 1708: 85% para obras e 15% para Desenvolvimento Econômico --}}
        @if ($saldoFonte)
            <div class="rounded-lg border border-indigo-200 bg-indigo-50 p-4 mb-6">
                <div class="mb-4">
                    <p class="text-xs font-semibold text-indigo-700 uppercase tracking-wide">
                        Fonte {{ $saldoFonte['fonte']->codigo }} — distribuição obrigatória
                    </p>
                    <p class="text-xs text-indigo-600/80 mt-0.5">
                        85% disponíveis para obras e 15% reservados ao Fundo Municipal de Desenvolvimento Econômico.
                    </p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-md border border-indigo-100 bg-white/70 p-3">
                        <p class="text-[11px] text-gray-500 uppercase">Receita total prevista</p>
                        <p class="text-lg font-bold text-gray-800">
                            R$ {{ number_format($saldoFonte['receita_centavos'] / 100, 2, ',', '.') }}
                        </p>
                    </div>
                    <div class="rounded-md border border-emerald-200 bg-emerald-50/80 p-3">
                        <p class="text-[11px] text-emerald-700 uppercase">Obras — limite de 85%</p>
                        <p class="text-sm text-gray-600">
                            Limite: R$ {{ number_format($saldoFonte['limite_obras_centavos'] / 100, 2, ',', '.') }}
                        </p>
                        <p class="text-xs text-gray-500">
                            Alocado: R$ {{ number_format($saldoFonte['alocado_obras_centavos'] / 100, 2, ',', '.') }}
                        </p>
                        <p class="text-lg font-bold {{ $saldoFonte['saldo_obras_centavos'] >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
                            Saldo: R$ {{ number_format($saldoFonte['saldo_obras_centavos'] / 100, 2, ',', '.') }}
                        </p>
                    </div>
                    <div class="rounded-md border border-amber-200 bg-amber-50/80 p-3">
                        <p class="text-[11px] text-amber-700 uppercase">Desenvolvimento Econômico — 15%</p>
                        <p class="text-sm text-gray-600">
                            Reserva: R$ {{ number_format($saldoFonte['reserva_desenvolvimento_centavos'] / 100, 2, ',', '.') }}
                        </p>
                        <p class="text-xs text-gray-500">
                            Alocado: R$ {{ number_format($saldoFonte['alocado_desenvolvimento_centavos'] / 100, 2, ',', '.') }}
                        </p>
                        <p class="text-lg font-bold {{ $saldoFonte['saldo_desenvolvimento_centavos'] >= 0 ? 'text-amber-700' : 'text-red-600' }}">
                            A reservar: R$ {{ number_format($saldoFonte['saldo_desenvolvimento_centavos'] / 100, 2, ',', '.') }}
                        </p>
                    </div>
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
                            @if ($podeEditar)
                                <th class="px-3 py-2 text-right font-medium text-gray-500 uppercase">Ações</th>
                            @endif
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
                                @if ($podeEditar)
                                    <td class="px-3 py-1.5 text-right whitespace-nowrap">
                                        <button type="button" wire:click="openEditModal({{ $o->id }})"
                                            class="text-indigo-600 hover:text-indigo-800 font-medium text-xs mr-2">
                                            Editar
                                        </button>
                                        <button type="button"
                                            wire:click="excluirObra({{ $o->id }})"
                                            wire:confirm="Remover esta obra da LOA? Esta ação não pode ser desfeita."
                                            class="text-red-600 hover:text-red-800 font-medium text-xs">
                                            Remover
                                        </button>
                                    </td>
                                @endif
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $historico ? 16 : ($podeEditar ? 7 : 6) }}" class="px-3 py-8 text-center text-gray-400 text-sm">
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

    @if ($showFormModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div class="fixed inset-0 bg-gray-500/75" wire:click="closeFormModal"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative bg-white rounded-lg shadow-xl max-w-lg w-full p-6" @click.stop>
                    <h4 class="text-lg font-semibold text-gray-900 mb-1">
                        {{ $editandoId ? 'Editar obra na LOA' : 'Adicionar obra na LOA' }}
                    </h4>
                    <p class="text-xs text-gray-500 mb-4">
                        Natureza restrita a obras/instalações e aquisição de imóveis (4.4.x.51 / 4.4.x.61).
                    </p>
                    <form wire:submit="salvarObra" class="space-y-4">
                        @if (! $editandoId)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Secretaria</label>
                                    <select wire:model.live="formUnidadeId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                        <option value="">Selecione...</option>
                                        @foreach ($formUnidades as $u)
                                            <option value="{{ $u->id }}">{{ $u->codigo }} — {{ $u->descricao }}</option>
                                        @endforeach
                                    </select>
                                    @error('formUnidadeId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Subunidade / Fundo</label>
                                    <select wire:model.live="formSubunidadeId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm" @disabled(!$formUnidadeId)>
                                        <option value="">— Nível da secretaria (sem subunidade)</option>
                                        @foreach ($formSubunidades as $sub)
                                            <option value="{{ $sub->id }}">{{ $sub->rotulo }}</option>
                                        @endforeach
                                    </select>
                                    @error('formSubunidadeId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700 mb-2">
                                    <input type="checkbox" wire:model.live="formCriarAcao" class="rounded border-gray-300 text-indigo-600">
                                    Criar nova ação (Projeto)
                                </label>
                                @if ($formCriarAcao)
                                    <input type="text" wire:model="formNovaAcaoNome"
                                        placeholder="Nome da obra / projeto"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                    @error('formNovaAcaoNome') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                @else
                                    <select wire:model="formAcaoId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm" @disabled(!$formUnidadeId)>
                                        <option value="">Selecione a ação...</option>
                                        @foreach ($formAcoes as $a)
                                            <option value="{{ $a->id }}">{{ $a->acaoOriginal?->codigo ? $a->acaoOriginal->codigo.' — ' : '' }}{{ $a->nome }}</option>
                                        @endforeach
                                    </select>
                                    @if ($formUnidadeId && $formAcoes->isEmpty())
                                        <p class="mt-1 text-xs text-amber-600">Nenhuma ação nesta unidade/subunidade. Marque “Criar nova ação”.</p>
                                    @endif
                                    @error('formAcaoId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                @endif
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Natureza (obras)</label>
                                <select wire:model="formNaturezaId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                    <option value="">Selecione...</option>
                                    @foreach ($formNaturezas as $n)
                                        <option value="{{ $n->id }}">{{ $n->codigo }}{{ $n->descricao ? ' — '.\Illuminate\Support\Str::limit($n->descricao, 35) : '' }}</option>
                                    @endforeach
                                </select>
                                @error('formNaturezaId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Fonte (1708)</label>
                                <select wire:model="formFonteId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                    @forelse ($formFontes as $f)
                                        <option value="{{ $f->id }}">{{ $f->codigo }} — {{ \Illuminate\Support\Str::limit($f->descricao ?? '', 40) }}</option>
                                    @empty
                                        <option value="">Fonte 1708 não cadastrada</option>
                                    @endforelse
                                </select>
                                @error('formFonteId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Valor (R$)</label>
                                <input type="text" inputmode="numeric"
                                    wire:key="obra-valor-{{ $editandoId ?? 'novo' }}"
                                    x-data="{
                                        display: '',
                                        format(centavos) {
                                            const amount = Number(centavos || 0) / 100;
                                            return amount > 0
                                                ? amount.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' })
                                                : '';
                                        },
                                        update(value) {
                                            // Digitos = centavos (evita os zeros de ',00' entrarem no valor).
                                            const digits = String(value).replace(/\D/g, '').slice(0, 14);
                                            const centavos = digits ? parseInt(digits, 10) : 0;
                                            this.display = this.format(centavos);
                                            // LOA guarda reais inteiros.
                                            $wire.set('formValor', Math.floor(centavos / 100), false);
                                        },
                                    }"
                                    x-init="display = format(($wire.formValor || 0) * 100)"
                                    x-model="display"
                                    x-on:input="update($event.target.value)"
                                    placeholder="R$ 0,00"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                @error('formValor') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Detalhamento (opcional)</label>
                                <input type="text" wire:model="formDetalhamento" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                @error('formDetalhamento') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" wire:click="closeFormModal"
                                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="px-4 py-2 text-sm font-medium text-white bg-brand-primary rounded-md hover:bg-brand-primary-dark">
                                {{ $editandoId ? 'Salvar alterações' : 'Adicionar obra' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
