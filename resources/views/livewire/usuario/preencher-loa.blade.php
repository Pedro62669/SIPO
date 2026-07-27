<div>
    @if (!$orcamento)
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <p class="text-gray-600">Orçamento não encontrado.</p>
        </div>
    @elseif (!$unidade)
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded">
            <p class="text-yellow-800">Seu usuário não está vinculado a uma unidade.</p>
        </div>
    @else
        <x-flash-messages />

        @if ($travadoSubunidade)
            <div class="mb-4 rounded-md bg-blue-50 border border-blue-200 p-4 flex items-start gap-3">
                <svg class="w-5 h-5 text-blue-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z" />
                </svg>
                <div class="text-sm text-blue-900">
                    <p class="font-semibold">Você preenche apenas a sua parte</p>
                    <p class="mt-0.5">
                        Os valores são salvos automaticamente ao lançar. <strong>Você não envia a LOA</strong> —
                        o secretário da sua secretaria revisa o preenchimento e faz o envio final.
                        Você pode ajustar quantas vezes precisar enquanto o prazo estiver aberto.
                    </p>
                </div>
            </div>
        @endif

        @if (!$podeEditar)
            <div class="mb-4 rounded-md bg-amber-50 border border-amber-200 p-4 flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z" />
                </svg>
                <div class="text-sm text-amber-900">
                    <p class="font-semibold">Modo somente consulta</p>
                    <p class="mt-0.5">
                        @if ($prazoFinal)
                            O prazo de preenchimento encerrou em {{ $prazoFinal->format('d/m/Y') }}.
                        @else
                            O preenchimento desta LOA não está mais disponível.
                        @endif
                        Nenhuma edição é permitida até a abertura de uma nova LOA ou prorrogação do prazo.
                    </p>
                </div>
            </div>
        @endif

        {{-- Cabeçalho --}}
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
            <div class="p-6 border-b border-gray-100">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">
                            LOA {{ $orcamento->ano }}
                            <span class="text-sm font-normal text-gray-500">· {{ $orcamento->tipo->value }}</span>
                        </h3>
                        <p class="text-sm text-gray-600 mt-1">
                            Status do orçamento:
                            <span class="font-medium capitalize">{{ str_replace('_', ' ', $orcamento->status->value) }}</span>
                        </p>
                        <p class="text-sm text-gray-600">
                            Prazo:
                            {{ $orcamento->prazo_preenchimento?->format('d/m/Y') ?? 'Não definido' }}
                        </p>
                        <p class="text-sm text-gray-700 mt-2">
                            <span class="font-medium">Unidade:</span> {{ $unidade->descricao }}
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 lg:text-right">
                        <div class="rounded-lg bg-white p-3 ring-1 ring-gray-200 shadow-sm">
                            <div class="flex items-center gap-2">
                                <span class="inline-block h-2 w-2 rounded-full bg-green-600"></span>
                                <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Liberado próprio</p>
                            </div>
                            <p class="text-lg font-bold text-green-700 mt-1">R$ {{ number_format($totalLiberadoCentavos / 100, 2, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg bg-white p-3 ring-1 ring-gray-200 shadow-sm">
                            <div class="flex items-center gap-2">
                                <span class="inline-block h-2 w-2 rounded-full bg-yellow-500"></span>
                                <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Preenchido próprio</p>
                            </div>
                            <p class="text-lg font-bold text-yellow-600 mt-1">R$ {{ number_format($totalPreenchidoCentavos / 100, 2, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg bg-white p-3 ring-1 ring-gray-200 shadow-sm">
                            <div class="flex items-center gap-2">
                                <span class="inline-block h-2 w-2 rounded-full bg-blue-600"></span>
                                <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Execução</p>
                            </div>
                            <p class="text-lg font-bold text-blue-700 mt-1">{{ $percentualExecucao }}%</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($resumoOrcamentoLivre['liberado_centavos'] > 0)
            @php
                $percentualLivreBarra = min(100, max(0, $resumoOrcamentoLivre['percentual']));
            @endphp
            <div class="mb-6 rounded-lg border border-violet-200 bg-violet-50/70 p-5 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="inline-block h-2.5 w-2.5 rounded-full bg-violet-600"></span>
                            <h4 class="text-sm font-bold uppercase tracking-wide text-violet-900">
                                Orçamento livre compartilhado
                            </h4>
                        </div>
                        <p class="mt-1 text-xs text-violet-700">
                            O consumo de qualquer fundo reduz este mesmo saldo para todas as subunidades.
                        </p>
                    </div>
                    <div class="grid grid-cols-3 gap-4 text-right text-xs">
                        <div>
                            <span class="block text-violet-600">Liberado</span>
                            <strong class="text-sm text-violet-950">
                                R$ {{ number_format($resumoOrcamentoLivre['liberado_centavos'] / 100, 2, ',', '.') }}
                            </strong>
                        </div>
                        <div>
                            <span class="block text-violet-600">Gasto compartilhado</span>
                            <strong class="text-sm text-violet-950">
                                R$ {{ number_format($resumoOrcamentoLivre['consumido_centavos'] / 100, 2, ',', '.') }}
                            </strong>
                        </div>
                        <div>
                            <span class="block text-violet-600">Saldo livre</span>
                            <strong class="text-sm text-violet-950">
                                R$ {{ number_format($resumoOrcamentoLivre['saldo_centavos'] / 100, 2, ',', '.') }}
                            </strong>
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="mb-1 flex items-center justify-between text-xs font-medium text-violet-800">
                        <span>Utilização conjunta dos fundos</span>
                        <span>{{ $resumoOrcamentoLivre['percentual'] }}%</span>
                    </div>
                    <div class="h-3 overflow-hidden rounded-full bg-violet-200" role="progressbar"
                        aria-valuenow="{{ $resumoOrcamentoLivre['percentual'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full rounded-full bg-violet-600 transition-all duration-300"
                            style="width: {{ $percentualLivreBarra }}%"></div>
                    </div>
                </div>
                <div class="mt-5 border-t border-violet-200 pt-4">
                    <h5 class="mb-3 text-xs font-bold uppercase tracking-wide text-violet-900">
                        Fontes de recurso do orçamento livre
                    </h5>
                    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
                        @foreach ($resumoOrcamentoLivre['por_fonte'] as $consumoFonte)
                            <div class="rounded-md border border-violet-200 bg-white/80 p-3">
                                <p class="text-xs font-semibold text-gray-800">{{ $consumoFonte['label'] }}</p>
                                @if (!empty($consumoFonte['classificacoes']))
                                    <p class="mt-1 flex flex-wrap items-center gap-1">
                                        <span class="text-[11px] text-gray-500">Liberado para:</span>
                                        @foreach ($consumoFonte['classificacoes'] as $cls)
                                            <span class="inline-flex items-center rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-semibold text-violet-800">
                                                {{ $cls['label'] }}
                                            </span>
                                        @endforeach
                                    </p>
                                @endif
                                <div class="mt-2 grid grid-cols-3 gap-3 text-xs">
                                    <div>
                                        <span class="block text-gray-500">Liberado</span>
                                        <strong class="text-gray-800">
                                            R$ {{ number_format($consumoFonte['liberado_centavos'] / 100, 2, ',', '.') }}
                                        </strong>
                                    </div>
                                    <div>
                                        <span class="block text-gray-500">Gasto</span>
                                        <strong class="text-violet-900">
                                            R$ {{ number_format($consumoFonte['consumido_centavos'] / 100, 2, ',', '.') }}
                                        </strong>
                                    </div>
                                    <div>
                                        <span class="block text-gray-500">Saldo</span>
                                        <strong class="text-emerald-700">
                                            R$ {{ number_format($consumoFonte['saldo_centavos'] / 100, 2, ',', '.') }}
                                        </strong>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="mt-5 border-t border-violet-200 pt-4">
                    <h5 class="mb-3 text-xs font-bold uppercase tracking-wide text-violet-900">
                        Gasto do orçamento livre por fundo/subunidade
                    </h5>
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach ($resumoOrcamentoLivre['por_subunidade'] as $consumoSubunidade)
                            @php
                                $percentualSubunidadeBarra = min(100, max(0, $consumoSubunidade['percentual']));
                            @endphp
                            <div class="rounded-md border border-violet-200 bg-white/80 p-3">
                                <div class="flex items-start justify-between gap-3 text-xs">
                                    <span class="font-medium text-gray-700">{{ $consumoSubunidade['label'] }}</span>
                                    <strong class="shrink-0 text-violet-900">
                                        R$ {{ number_format($consumoSubunidade['consumido_centavos'] / 100, 2, ',', '.') }}
                                    </strong>
                                </div>
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-violet-100">
                                    <div class="h-full rounded-full bg-violet-500 transition-all duration-300"
                                        style="width: {{ $percentualSubunidadeBarra }}%"></div>
                                </div>
                                <p class="mt-1 text-right text-[11px] text-violet-600">
                                    {{ $consumoSubunidade['percentual'] }}% do orçamento livre
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- Subunidade --}}
        @if ($semSubunidade)
            <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">Subunidade</label>
                <div class="block w-full max-w-md rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800">
                    {{ $unidade->descricao }}
                </div>
            </div>
        @elseif ($travadoSubunidade)
            <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
                <label class="block text-sm font-medium text-gray-700 mb-2">Fundo</label>
                <div class="block w-full max-w-md rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-800">
                    {{ $subunidades->first()?->rotulo ?? '—' }}
                </div>
            </div>
        @else
            <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
                <label for="subunidade" class="block text-sm font-medium text-gray-700 mb-2">Subunidade</label>
                <select id="subunidade" wire:model.live="subunidadeId"
                    class="block w-full max-w-md rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring-brand-primary text-sm">
                    <option value="">Selecione...</option>
                    @foreach ($subunidades as $sub)
                        <option value="{{ $sub->id }}">{{ $sub->rotulo }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        @if (($subunidadeId || $semSubunidade) && $totalAcoes > 0)
            @php
                $percentualAcoes = $totalAcoes > 0 ? round(($acoesPreenchidas / $totalAcoes) * 100) : 0;
                $pendentes = $totalAcoes - $acoesPreenchidas;
            @endphp
            <div class="bg-white shadow-sm sm:rounded-lg p-4 mb-4" x-data="{ showPendentes: false }">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center justify-center h-9 w-9 rounded-full
                            @if ($pendentes === 0) bg-green-50 text-green-700
                            @else bg-yellow-50 text-yellow-700 @endif">
                            @if ($pendentes === 0)
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            @else
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                                </svg>
                            @endif
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-gray-900">
                                {{ $acoesPreenchidas }} de {{ $totalAcoes }} ações preenchidas
                            </p>
                            <p class="text-xs text-gray-500">
                                @if ($pendentes === 0)
                                    @if ($travadoSubunidade)
                                        ✓ Preenchimento completo e salvo. Você não precisa enviar — o secretário vai revisar e enviar.
                                    @else
                                        Todas as ações desta subunidade já possuem ao menos uma linha.
                                    @endif
                                @else
                                    {{ $pendentes }} {{ $pendentes === 1 ? 'ação ainda está' : 'ações ainda estão' }} sem nenhuma linha lançada.
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 sm:w-1/2 lg:w-1/3">
                        <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all
                                @if ($pendentes === 0) bg-green-500 @else bg-yellow-400 @endif"
                                style="width: {{ $percentualAcoes }}%"></div>
                        </div>
                        <span class="text-xs font-semibold text-gray-600 w-10 text-right">{{ $percentualAcoes }}%</span>
                    </div>
                </div>
                @if ($pendentes > 0)
                    <div class="mt-3 border-t border-gray-100 pt-3">
                        <button type="button" @click="showPendentes = !showPendentes"
                            class="inline-flex items-center gap-1 text-xs font-medium text-yellow-700 hover:text-yellow-800">
                            <span x-text="showPendentes ? 'Ocultar pendentes' : 'Ver ações pendentes'"></span>
                            <svg class="w-3.5 h-3.5 transition-transform" :class="{ 'rotate-180': showPendentes }"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <ul x-show="showPendentes" x-cloak class="mt-2 flex flex-wrap gap-2">
                            @foreach ($acoesPendentesNomes as $nomePendente)
                                <li class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-yellow-50 border border-yellow-200 text-xs text-yellow-800">
                                    <span class="h-1.5 w-1.5 rounded-full bg-yellow-500"></span>
                                    {{ $nomePendente }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        @if ($subunidadeId || $semSubunidade)
            @if ($podeEditar)
                <div class="flex items-center justify-between gap-3 mb-4">
                    <p class="text-sm text-gray-600">{{ $semSubunidade ? 'Ações da secretaria' : 'Ações da subunidade selecionada' }}</p>
                    <button type="button" wire:click="openCreateAcao"
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-brand-primary border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-brand-primary-dark">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Nova ação
                    </button>
                </div>
            @endif

            @forelse ($loaAcoes as $loaAcao)
                <div class="bg-white shadow-sm sm:rounded-lg mb-4 overflow-hidden" wire:key="loa-acao-{{ $loaAcao->id }}"
                    x-data="{ open: true }">
                    @php
                        $qtdLinhas = $preenchimentos->get($loaAcao->id, collect())->count();
                    @endphp
                    <button type="button" @click="open = !open"
                        class="w-full flex items-center justify-between gap-3 px-6 py-4 text-left bg-gray-50 hover:bg-gray-100 border-b border-gray-200 transition">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-gray-900">{{ $loaAcao->nome }}</span>
                                @if ($qtdLinhas === 0)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-yellow-50 border border-yellow-200 text-[11px] font-medium text-yellow-800">
                                        <span class="h-1.5 w-1.5 rounded-full bg-yellow-500"></span>
                                        Sem linhas
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-green-50 border border-green-200 text-[11px] font-medium text-green-800">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                        {{ $qtdLinhas }} {{ $qtdLinhas === 1 ? 'linha' : 'linhas' }}
                                    </span>
                                @endif
                            </div>
                            @if ($loaAcao->acaoOriginal?->programa)
                                <span class="block text-sm text-gray-500 mt-0.5">
                                    Programa: {{ $loaAcao->acaoOriginal->programa->codigo }}
                                    — {{ $loaAcao->acaoOriginal->programa->descricao }}
                                </span>
                            @endif
                        </div>
                        <svg class="w-5 h-5 text-gray-500 transition-transform shrink-0" :class="{ 'rotate-180': open }"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="open" x-cloak class="border-t border-gray-100">
                        <div class="p-4 sm:p-6 overflow-x-auto">
                            @php
                                $lines = $preenchimentos->get($loaAcao->id, collect());
                                $sugestoes = $sugestoesPorAcao->get($loaAcao->id, collect());
                                $sugestoesPendentes = $sugestoes->reject(function ($s) use ($lines) {
                                    return $lines->contains(fn ($l) => (int) $l->natureza_id === (int) $s->natureza_id
                                        && (int) $l->fonte_id === (int) $s->fonte_id);
                                })->values();
                                $temSugestoesPendentes = $podeEditar && $sugestoesPendentes->isNotEmpty();
                            @endphp

                            @if ($temSugestoesPendentes)
                                <div class="rounded-md bg-blue-50/60 border border-blue-200 p-3 mb-3 text-xs text-blue-900 flex items-start gap-2">
                                    <svg class="w-4 h-4 mt-0.5 shrink-0 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M12 2a10 10 0 100 20 10 10 0 000-20z"/>
                                    </svg>
                                    <p>
                                        Linhas pré-carregadas a partir da LOA anterior aparecem em <strong>azul</strong>. Informe somente os
                                        <strong>valores</strong> e clique em <strong>Lançar valores</strong>. Linhas com valor zerado são ignoradas.
                                    </p>
                                </div>
                            @endif

                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left font-medium text-gray-600">Natureza</th>
                                        <th class="px-3 py-2 text-left font-medium text-gray-600">Fonte</th>
                                        <th class="px-3 py-2 text-left font-medium text-gray-600">Detalhamento</th>
                                        <th class="px-3 py-2 text-right font-medium text-gray-600">Valor</th>
                                        <th class="px-3 py-2 text-left font-medium text-gray-600">Observação</th>
                                        <th class="px-3 py-2 text-right font-medium text-gray-600">Ações</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @forelse ($lines as $line)
                                        <tr wire:key="line-{{ $line->id }}" @class(['bg-red-50/40' => $editingLineId === $line->id])>
                                            <td class="px-3 py-2 text-gray-800">
                                                {{ $line->natureza?->codigo }} — {{ Str::limit($line->natureza?->descricao ?? '—', 40) }}
                                            </td>
                                            <td class="px-3 py-2 text-gray-800">
                                                {{ $line->fonte?->codigo }} — {{ Str::limit($line->fonte?->descricao ?? '—', 35) }}
                                            </td>
                                            <td class="px-3 py-2 text-gray-600">{{ $line->detalhamento ?? '—' }}</td>
                                            <td class="px-3 py-2 text-right font-medium text-gray-900">
                                                @if ($editingLineId === $line->id)
                                                    <input type="text" inputmode="numeric"
                                                        x-data="{
                                                            display: '',
                                                            format(value) {
                                                                const amount = Number(value || 0);
                                                                return amount > 0 ? 'R$ ' + amount.toLocaleString('pt-BR') : '';
                                                            },
                                                            update(value) {
                                                                const digits = String(value).replace(/\D/g, '').slice(0, 12);
                                                                const amount = digits ? parseInt(digits, 10) : 0;
                                                                this.display = this.format(amount);
                                                                $wire.set('editingValor', amount, false);
                                                            },
                                                        }"
                                                        x-init="display = format($wire.editingValor)"
                                                        x-model="display"
                                                        x-on:input="update($event.target.value)"
                                                        placeholder="R$ 0"
                                                        class="w-36 rounded-md border-gray-300 text-sm text-right @error('editingValor') border-red-500 @enderror">
                                                    @error('editingValor')
                                                        <p class="mt-1 text-xs text-red-600 text-left">{{ $message }}</p>
                                                    @enderror
                                                @else
                                                    R$ {{ number_format($line->valor, 0, ',', '.') }}
                                                @endif
                                            </td>
                                            <td class="px-3 py-2 text-gray-600 max-w-xs">
                                                @if ($editingLineId === $line->id)
                                                    <textarea wire:model="editingObservacao" rows="2"
                                                        class="w-full rounded-md border-gray-300 text-sm"></textarea>
                                                @else
                                                    {{ $line->observacao ?? '—' }}
                                                @endif
                                            </td>
                                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                                @if (!$podeEditar)
                                                    <span class="text-xs text-gray-400">—</span>
                                                @elseif ($editingLineId === $line->id)
                                                    <button type="button" wire:click="saveEdit"
                                                        class="text-green-600 hover:text-green-800 text-xs font-medium mr-2">Salvar</button>
                                                    <button type="button" wire:click="cancelEdit"
                                                        class="text-gray-500 hover:text-gray-700 text-xs">Cancelar</button>
                                                @else
                                                    <button type="button" wire:click="startEdit({{ $line->id }})"
                                                        class="text-blue-600 hover:text-blue-800 text-xs font-medium mr-2">Editar</button>
                                                    <button type="button" wire:click="deleteLine({{ $line->id }})"
                                                        wire:confirm="Excluir esta linha?"
                                                        class="text-red-600 hover:text-red-800 text-xs font-medium">Excluir</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        @if (! $temSugestoesPendentes)
                                            <tr>
                                                <td colspan="6" class="px-3 py-6 text-center text-gray-500">
                                                    Nenhuma linha lançada. Use &quot;Adicionar linha&quot;.
                                                </td>
                                            </tr>
                                        @endif
                                    @endforelse

                                    @foreach ($sugestoesPendentes as $s)
                                        @php
                                            $clsLinha = $classificacaoPorNatureza[$s->natureza_id] ?? null;
                                            $fontesValidasLinha = $clsLinha ? $fontesParametrizadas->get($clsLinha, collect()) : collect();
                                            $semFonteParametrizada = $fontesValidasLinha->isEmpty();
                                            $fonteSelecionadaId = (int) ($sugestaoFontes[$loaAcao->id][$s->id] ?? $s->fonte_id);
                                            $selecaoInvalida = ! $fontesValidasLinha->contains('id', $fonteSelecionadaId);
                                            // Garante que a fonte atualmente selecionada apareça como opção do select.
                                            $opcoesFonte = ($s->fonte && ! $fontesValidasLinha->contains('id', $s->fonte->id))
                                                ? $fontesValidasLinha->concat([$s->fonte])
                                                : $fontesValidasLinha;
                                        @endphp
                                        <tr wire:key="sug-{{ $loaAcao->id }}-{{ $s->id }}"
                                            @class([
                                                'bg-blue-50/40' => ! $selecaoInvalida,
                                                'bg-red-50 ring-1 ring-inset ring-red-300' => $selecaoInvalida,
                                            ])>
                                            <td class="px-3 py-2 text-gray-800">
                                                {{ $s->natureza?->codigo }} — {{ Str::limit($s->natureza?->descricao ?? '—', 40) }}
                                            </td>
                                            <td class="px-3 py-2 text-gray-800">
                                                @if ($podeEditar && ! $semFonteParametrizada)
                                                    <select wire:model.live="sugestaoFontes.{{ $loaAcao->id }}.{{ $s->id }}"
                                                        @class([
                                                            'w-full max-w-xs rounded-md text-xs',
                                                            'border-red-400 focus:border-red-500 focus:ring-red-500' => $selecaoInvalida,
                                                            'border-gray-300' => ! $selecaoInvalida,
                                                        ])>
                                                        @foreach ($opcoesFonte as $f)
                                                            <option value="{{ $f->id }}">{{ $f->codigo }} — {{ Str::limit($f->descricao, 30) }}</option>
                                                        @endforeach
                                                    </select>
                                                    @if ($selecaoInvalida)
                                                        <p class="mt-1 flex items-center gap-1 text-xs font-semibold text-red-700">
                                                            <svg class="h-3.5 w-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm-.75-9.75a.75.75 0 011.5 0v3.5a.75.75 0 01-1.5 0v-3.5zm.75 6a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
                                                            </svg>
                                                            Fonte não parametrizada. Escolha uma fonte da lista para lançar.
                                                        </p>
                                                    @else
                                                        <p class="mt-1 text-[11px] text-gray-400">Apenas fontes parametrizadas para esta classificação.</p>
                                                    @endif
                                                @elseif ($podeEditar)
                                                    <p class="text-gray-700">{{ $s->fonte?->codigo }} — {{ Str::limit($s->fonte?->descricao ?? '—', 35) }}</p>
                                                    <p class="mt-1 flex items-start gap-1 text-xs font-semibold text-red-700">
                                                        <svg class="h-3.5 w-3.5 shrink-0 mt-px" fill="currentColor" viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm-.75-9.75a.75.75 0 011.5 0v3.5a.75.75 0 01-1.5 0v-3.5zm.75 6a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
                                                        </svg>
                                                        Nenhuma fonte parametrizada para esta classificação. Solicite a parametrização ao administrador.
                                                    </p>
                                                @else
                                                    {{ $s->fonte?->codigo }} — {{ Str::limit($s->fonte?->descricao ?? '—', 35) }}
                                                @endif
                                            </td>
                                            <td class="px-3 py-2 text-gray-500 text-xs">
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-medium">
                                                    LOA anterior
                                                </span>
                                                <span class="ml-1 text-gray-500">R$ {{ number_format(($s->valor_inicial ?? 0) / 100, 2, ',', '.') }}</span>
                                            </td>
                                            <td class="px-3 py-2 text-right">
                                                <input type="text" inputmode="numeric"
                                                    x-data="{
                                                        display: '',
                                                        format(value) {
                                                            const amount = Number(value || 0);
                                                            return amount > 0 ? 'R$ ' + amount.toLocaleString('pt-BR') : '';
                                                        },
                                                        update(value) {
                                                            const digits = String(value).replace(/\D/g, '').slice(0, 12);
                                                            const amount = digits ? parseInt(digits, 10) : 0;
                                                            this.display = this.format(amount);
                                                            $wire.set('sugestaoValores.{{ $loaAcao->id }}.{{ $s->id }}', amount, false);
                                                        },
                                                    }"
                                                    x-init="display = format($wire.get('sugestaoValores.{{ $loaAcao->id }}.{{ $s->id }}'))"
                                                    x-model="display"
                                                    x-on:input="update($event.target.value)"
                                                    placeholder="R$ 0"
                                                    class="w-36 rounded-md border-gray-300 text-sm text-right">
                                            </td>
                                            <td class="px-3 py-2 text-gray-400 text-xs italic">—</td>
                                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                                @if ($podeEditar)
                                                    <button type="button"
                                                        wire:click="dispensarSugestao({{ $loaAcao->id }}, {{ $s->id }})"
                                                        wire:confirm="Remover esta sugestão da lista? Você não precisará lançar esta natureza nesta ação."
                                                        class="text-red-600 hover:text-red-800 text-xs font-medium">
                                                        Não utilizar
                                                    </button>
                                                @else
                                                    <span class="text-xs text-gray-400">aguardando lançamento</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                                    <tr>
                                        <td colspan="3" class="px-3 py-2 text-right text-xs font-semibold uppercase tracking-wide text-gray-600">
                                            Total preenchido nesta ação
                                        </td>
                                        <td class="px-3 py-2 text-right font-bold text-gray-900">
                                            R$ {{ number_format($lines->sum('valor'), 0, ',', '.') }}
                                        </td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            </table>

                            @if ($podeEditar)
                                @error('sugestaoValores.' . $loaAcao->id)
                                    <div class="mt-3 flex items-start gap-2 rounded-md bg-red-50 border border-red-300 px-4 py-3">
                                        <svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm-.75-9.75a.75.75 0 011.5 0v3.5a.75.75 0 01-1.5 0v-3.5zm.75 6a.75.75 0 100-1.5.75.75 0 000 1.5z" clip-rule="evenodd"/>
                                        </svg>
                                        <p class="text-sm font-medium text-red-700">{{ $message }}</p>
                                    </div>
                                @enderror

                                @php $dispensadas = $dispensadasPorAcao->get($loaAcao->id, collect()); @endphp
                                @if ($dispensadas->isNotEmpty())
                                    <div class="mt-3" x-data="{ open: false }">
                                        <button type="button" @click="open = !open"
                                            class="inline-flex items-center gap-1 text-xs font-medium text-gray-500 hover:text-gray-700">
                                            <svg class="w-3.5 h-3.5 transition-transform" :class="open ? 'rotate-90' : ''"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                            </svg>
                                            {{ $dispensadas->count() }} {{ $dispensadas->count() === 1 ? 'linha removida' : 'linhas removidas' }} — restaurar
                                        </button>
                                        <div x-show="open" x-cloak class="mt-2 rounded-md border border-gray-200 divide-y divide-gray-100 overflow-hidden">
                                            @foreach ($dispensadas as $d)
                                                <div wire:key="dispensada-{{ $d->id }}" class="flex items-center justify-between gap-3 px-3 py-2 bg-gray-50/60">
                                                    <div class="min-w-0">
                                                        <p class="text-sm text-gray-700 truncate">
                                                            {{ $d->natureza?->codigo }} — {{ Str::limit($d->natureza?->descricao ?? '—', 40) }}
                                                        </p>
                                                        <p class="text-xs text-gray-400 truncate">
                                                            {{ $d->fonte?->codigo }} — {{ Str::limit($d->fonte?->descricao ?? '—', 35) }}
                                                        </p>
                                                    </div>
                                                    <button type="button"
                                                        wire:click="restaurarSugestao({{ $loaAcao->id }}, {{ $d->id }})"
                                                        class="shrink-0 inline-flex items-center gap-1 text-brand-primary hover:text-brand-primary-dark text-xs font-semibold">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                        </svg>
                                                        Restaurar
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <div class="flex justify-end gap-2 mt-3">
                                    <button type="button" wire:click="openAddLine({{ $loaAcao->id }})"
                                        class="inline-flex items-center px-3 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50">
                                        Adicionar linha avulsa
                                    </button>
                                    @if ($temSugestoesPendentes)
                                        <button type="button" wire:click="salvarSugestoes({{ $loaAcao->id }})"
                                            class="inline-flex items-center px-3 py-2 bg-brand-primary border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-brand-primary-dark">
                                            Lançar valores
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white shadow-sm sm:rounded-lg p-8 text-center text-gray-500">
                    Nenhuma ação da LOA {{ $semSubunidade ? 'para esta secretaria' : 'para esta subunidade' }}. Importe despesas ou cadastre ações em Metas e Ações.
                </div>
            @endforelse

            @if (method_exists($loaAcoes, 'hasPages') && $loaAcoes->hasPages())
                <div class="bg-white shadow-sm sm:rounded-lg p-4 mt-2">
                    {{ $loaAcoes->links() }}
                </div>
            @endif
        @endif
    @endif

    {{-- Modal nova ação --}}
    @if ($showCreateAcao)
        @php
            $tipoLabel = fn (?\App\Enums\TipoAcao $t) => match ($t) {
                \App\Enums\TipoAcao::OperacoesEspeciais => 'Op. especiais',
                \App\Enums\TipoAcao::Obras => 'Projeto',
                \App\Enums\TipoAcao::Atividade => 'Atividade',
                default => '—',
            };
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div class="fixed inset-0 bg-gray-500/75 transition-opacity" wire:click="closeCreateAcao"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative bg-white rounded-lg shadow-xl max-w-lg w-full p-6" @click.stop>
                    <h4 class="text-lg font-semibold text-gray-900 mb-4">Nova ação</h4>
                    <form wire:submit="saveNewAcao" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nome</label>
                            <input type="text" wire:model="newAcaoNome"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring-brand-primary text-sm">
                            @error('newAcaoNome')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Tipo</label>
                            <select wire:model="newAcaoTipo"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring-brand-primary text-sm">
                                @foreach ($tiposAcao as $tipo)
                                    <option value="{{ $tipo->value }}">{{ $tipoLabel($tipo) }}</option>
                                @endforeach
                            </select>
                            @error('newAcaoTipo')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        @error('subunidadeId')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" wire:click="closeCreateAcao"
                                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="px-4 py-2 text-sm font-medium text-white bg-brand-primary border border-transparent rounded-md hover:bg-brand-primary-dark">
                                Criar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal nova linha --}}
    @if ($showAddLine)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div class="fixed inset-0 bg-gray-500/75 transition-opacity" wire:click="closeAddLine"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative bg-white rounded-lg shadow-xl max-w-lg w-full p-6" @click.stop>
                    <h4 class="text-lg font-semibold text-gray-900 mb-4">Nova linha de despesa</h4>
                    <form wire:submit="saveLine" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Classificação</label>
                            <select wire:model.live="linhaClassificacao"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring-brand-primary text-sm">
                                <option value="">Selecione a classificação...</option>
                                @foreach ($classificacoesNovaLinha as $classificacao)
                                    <option value="{{ $classificacao->value }}">{{ $classificacao->label() }}</option>
                                @endforeach
                            </select>
                            @error('linhaClassificacao')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Natureza</label>
                            <select wire:model="naturezaId"
                                @disabled($linhaClassificacao === '')
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring-brand-primary text-sm disabled:bg-gray-100 disabled:text-gray-500">
                                <option value="">
                                    {{ $linhaClassificacao === '' ? 'Selecione a classificação primeiro...' : 'Selecione a natureza...' }}
                                </option>
                                @foreach ($naturezasNovaLinha as $n)
                                    <option value="{{ $n->id }}">{{ $n->codigo }} — {{ $n->descricao }}</option>
                                @endforeach
                            </select>
                            @if ($linhaClassificacao !== '' && $naturezasNovaLinha->isEmpty())
                                <p class="mt-1 text-xs text-amber-700">Nenhuma natureza cadastrada para esta classificação.</p>
                            @endif
                            @error('naturezaId')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Fonte</label>
                            <select wire:model.live="fonteId"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring-brand-primary text-sm">
                                <option value="">Selecione...</option>
                                @foreach ($fontes as $f)
                                    <option value="{{ $f->id }}">{{ $f->codigo }} — {{ $f->descricao }}</option>
                                @endforeach
                            </select>
                            @error('fonteId')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                            @if ($saldoDisponivelModalCentavos !== null)
                                @php $saldoReais = $saldoDisponivelModalCentavos / 100; @endphp
                                <p class="mt-1 text-xs font-medium {{ $saldoReais > 0 ? 'text-green-700' : 'text-red-600' }}">
                                    Saldo disponível ({{ collect(\App\Enums\ParametrizacaoClassificacao::cases())->firstWhere('value', $linhaClassificacao)?->label() ?? $linhaClassificacao }}):
                                    R$ {{ number_format($saldoReais, 2, ',', '.') }}
                                </p>
                            @endif
                            @if (!empty($classificacoesLivreFonteModal) && ($saldoDisponivelModalCentavos === null || $saldoDisponivelModalCentavos <= 0))
                                <p class="mt-1 flex flex-wrap items-center gap-1 rounded-md bg-violet-50 px-2 py-1 text-xs text-violet-800">
                                    <span>Esta fonte tem orçamento livre para:</span>
                                    @foreach ($classificacoesLivreFonteModal as $cls)
                                        <span class="inline-flex items-center rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-semibold text-violet-800">{{ $cls['label'] }}</span>
                                    @endforeach
                                </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Detalhamento</label>
                            <input type="text" wire:model="detalhamento"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring-brand-primary text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Valor (R$)</label>
                            <input type="text" inputmode="numeric"
                                x-data="{
                                    display: '',
                                    format(value) {
                                        const amount = Number(value || 0);
                                        return amount > 0 ? 'R$ ' + amount.toLocaleString('pt-BR') : '';
                                    },
                                    update(value) {
                                        const digits = String(value).replace(/\D/g, '').slice(0, 12);
                                        const amount = digits ? parseInt(digits, 10) : 0;
                                        this.display = this.format(amount);
                                        $wire.set('valor', amount, false);
                                    },
                                }"
                                x-init="display = format($wire.valor)"
                                x-model="display"
                                x-on:input="update($event.target.value)"
                                placeholder="R$ 0"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring-brand-primary text-sm">
                            @error('valor')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Observação</label>
                            <textarea wire:model="observacao" rows="3"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-brand-primary focus:ring-brand-primary text-sm"></textarea>
                        </div>
                        @error('selectedLoaAcaoId')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" wire:click="closeAddLine"
                                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="px-4 py-2 text-sm font-medium text-white bg-brand-primary border border-transparent rounded-md hover:bg-brand-primary-dark">
                                Salvar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
