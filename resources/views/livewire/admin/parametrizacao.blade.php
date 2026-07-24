<div class="space-y-6" x-data="{ tab: @entangle('activeTab') }" x-cloak>
    <x-flash-messages class="" />


    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">
                Orçamento {{ $orcamento->tipo->value }} {{ $orcamento->ano }}
            </h3>
            <p class="mt-1 text-sm text-gray-500">
                Status: <span class="font-medium text-gray-700">{{ $orcamento->status->value }}</span>
                @if ($orcamento->prazo_preenchimento)
                    · Prazo geral: {{ $orcamento->prazo_preenchimento->format('d/m/Y') }}
                @endif
            </p>
        </div>

        {{-- Abas --}}
        <div class="border-b border-gray-200 px-6">
            <nav class="-mb-px flex flex-wrap gap-2 sm:gap-6" aria-label="Seções">
                <button type="button" @click="tab = 'fontes'"
                    :class="tab === 'fontes'
                        ? 'border-blue-500 text-blue-600'
                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition">
                    Fontes
                </button>
                <button type="button" @click="tab = 'receitas'"
                    :class="tab === 'receitas'
                        ? 'border-blue-500 text-blue-600'
                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition">
                    Receitas
                </button>
                <button type="button" @click="tab = 'valores'"
                    :class="tab === 'valores'
                        ? 'border-blue-500 text-blue-600'
                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition">
                    Valores por Secretaria
                </button>
                <button type="button" @click="tab = 'prazos'"
                    :class="tab === 'prazos'
                        ? 'border-blue-500 text-blue-600'
                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition">
                    Prazos
                </button>
                <button type="button" @click="tab = 'liberar'"
                    :class="tab === 'liberar'
                        ? 'border-blue-500 text-blue-600'
                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
                    class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition">
                    Liberar
                </button>
            </nav>
        </div>

        <div class="p-6 space-y-8">
            {{-- Tab Fontes --}}
            <div x-show="tab === 'fontes'" x-transition.opacity class="space-y-8">
                <section>
                    <h4 class="text-base font-semibold text-gray-900 mb-4">Regras de substituição de fonte</h4>
                    <p class="text-sm text-gray-500 mb-4">Define para qual código de fonte cada fonte de origem deve ser mapeada neste orçamento.</p>

                    <form wire:submit="addRegraFonte" class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-end mb-6">
                        <div class="sm:col-span-3">
                            <label class="block text-sm font-medium text-gray-700">Fonte origem</label>
                            <input type="text" wire:model="fonteOrigem" maxlength="10"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm"
                                placeholder="Ex.: 1500">
                            @error('fonteOrigem') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-sm font-medium text-gray-700">Fonte destino</label>
                            <input type="text" wire:model="fonteDestino" maxlength="10"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm"
                                placeholder="Ex.: 1600">
                            @error('fonteDestino') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit"
                                class="w-full sm:w-auto inline-flex justify-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                                Adicionar
                            </button>
                        </div>
                    </form>

                    <div class="overflow-x-auto rounded-lg border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Origem</th>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Destino</th>
                                    <th class="px-4 py-2 text-right font-medium text-gray-600 w-24">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($regrasFonte as $regra)
                                    <tr wire:key="regra-{{ $regra->id }}">
                                        <td class="px-4 py-2 font-mono">{{ $regra->fonte_origem }}</td>
                                        <td class="px-4 py-2 font-mono">{{ $regra->fonte_destino }}</td>
                                        <td class="px-4 py-2 text-right">
                                            <button type="button" wire:click="deleteRegraFonte({{ $regra->id }})"
                                                wire:confirm="Remover esta regra?"
                                                class="text-red-600 hover:text-red-800 text-xs font-medium">
                                                Excluir
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-4 py-6 text-center text-gray-500">Nenhuma regra cadastrada.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section>
                    <h4 class="text-base font-semibold text-gray-900 mb-4">Restrições de faixa de fonte por secretaria</h4>
                    <p class="text-sm text-gray-500 mb-4">Limita o intervalo de códigos de fonte utilizável por unidade (e opcionalmente subunidade).</p>

                    <form wire:submit="addRestricaoFonte" class="space-y-4 mb-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Fonte (início)</label>
                                <input type="text" wire:model="restricaoFonteInicio" maxlength="10"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                @error('restricaoFonteInicio') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Fonte (fim)</label>
                                <input type="text" wire:model="restricaoFonteFim" maxlength="10"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                @error('restricaoFonteFim') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <label class="block text-sm font-medium text-gray-700">Secretarias (uma ou várias)</label>
                                <div class="text-xs">
                                    <button type="button" wire:click="selecionarTodasUnidadesRestricao"
                                        class="text-blue-600 hover:text-blue-800 font-medium">Selecionar todas</button>
                                    <span class="text-gray-300 mx-1">|</span>
                                    <button type="button" wire:click="limparUnidadesRestricao"
                                        class="text-gray-500 hover:text-gray-700 font-medium">Limpar</button>
                                </div>
                            </div>
                            <div class="mt-1 max-h-48 overflow-y-auto rounded-md border border-gray-300 bg-white p-2 grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-1">
                                @foreach ($unidades as $u)
                                    <label class="flex items-center gap-2 text-sm text-gray-700 py-0.5 cursor-pointer">
                                        <input type="checkbox" value="{{ $u->id }}" wire:model.live="restricaoUnidadeIds"
                                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <span>{{ $u->codigo }} — {{ $u->descricao }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p class="text-xs text-gray-400 mt-1">{{ count($restricaoUnidadeIds) }} selecionada(s)</p>
                            @error('restricaoUnidadeIds') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Subunidade</label>
                                <select wire:model="restricaoSubunidadeId"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm disabled:bg-gray-100 disabled:text-gray-400"
                                    @disabled(count($restricaoUnidadeIds) !== 1)>
                                    <option value="">Todas as subunidades</option>
                                    @if (count($restricaoUnidadeIds) === 1)
                                        <option value="" disabled class="text-gray-400">— ou selecione uma específica —</option>
                                        @foreach ($subunidadesRestricao as $s)
                                            <option value="{{ $s->id }}">{{ $s->rotulo }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                @if (count($restricaoUnidadeIds) > 1)
                                    <p class="text-xs text-gray-400 mt-1">Com múltiplas secretarias, a restrição vale para todas as subunidades de cada uma.</p>
                                @endif
                                @error('restricaoSubunidadeId') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                            </div>
                            <div class="flex justify-end">
                                <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                                    Adicionar restrição
                                </button>
                            </div>
                        </div>
                    </form>

                    <div class="overflow-x-auto rounded-lg border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Intervalo</th>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Unidade</th>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Subunidade</th>
                                    <th class="px-4 py-2 text-right font-medium text-gray-600 w-24">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($restricoesFonte as $r)
                                    <tr wire:key="rest-{{ $r->id }}">
                                        <td class="px-4 py-2 font-mono">{{ $r->fonte_recurso_inicio }} → {{ $r->fonte_recurso_fim }}</td>
                                        <td class="px-4 py-2">{{ $r->unidade?->codigo }} — {{ $r->unidade?->descricao }}</td>
                                        <td class="px-4 py-2">
                                            @if ($r->subunidade)
                                                {{ $r->subunidade->rotulo }}
                                            @else
                                                <span class="text-gray-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2 text-right">
                                            <button type="button" wire:click="deleteRestricaoFonte({{ $r->id }})"
                                                wire:confirm="Remover esta restrição?"
                                                class="text-red-600 hover:text-red-800 text-xs font-medium">
                                                Excluir
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-gray-500">Nenhuma restrição cadastrada.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {{-- Tab Receitas --}}
            <div x-show="tab === 'receitas'" x-transition.opacity>
                <livewire:admin.receitas-orcamento :orcamento-id="$orcamento->id" :embedded="true" wire:key="receitas-{{ $orcamento->id }}" />
            </div>

            {{-- Tab Valores --}}
            <div x-show="tab === 'valores'" x-transition.opacity class="space-y-8">
                <section>
                    <h4 class="text-base font-semibold text-gray-900 mb-2">Valores liberados por secretaria</h4>
                    <p class="text-sm text-gray-500 mb-4">
                        Os valores liberados são limitados pela <strong>receita importada na etapa do orçamento</strong>, por <strong>fonte de recurso</strong> (após as regras de substituição na aba Fontes).
                        Informe o valor em <strong>centavos</strong> (mesma base da receita no banco). Ex.: R$ 1.234,56 → <span class="font-mono">123456</span>.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <p class="text-xs text-gray-500 uppercase">Receita total importada</p>
                            <p class="text-lg font-semibold text-gray-900">R$ {{ number_format($totReceitaCentavos / 100, 2, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border border-gray-200 bg-blue-50/50 p-4">
                            <p class="text-xs text-blue-800 uppercase">Total já liberado</p>
                            <p class="text-lg font-semibold text-blue-900">R$ {{ number_format($totLiberadoCentavos / 100, 2, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg border p-4 @if ($totLiberadoCentavos > $totReceitaCentavos) border-red-200 bg-red-50 @else border-emerald-200 bg-emerald-50/50 @endif">
                            <p class="text-xs uppercase @if ($totLiberadoCentavos > $totReceitaCentavos) text-red-800 @else text-emerald-800 @endif">Saldo global</p>
                            <p class="text-lg font-semibold @if ($totLiberadoCentavos > $totReceitaCentavos) text-red-800 @else text-emerald-900 @endif">
                                R$ {{ number_format(($totReceitaCentavos - $totLiberadoCentavos) / 100, 2, ',', '.') }}
                            </p>
                        </div>
                    </div>

                    @if ($totReceitaCentavos === 0)
                        <div class="rounded-md bg-amber-50 border border-amber-200 p-4 text-amber-900 text-sm mb-6">
                            Nenhuma receita importada para este orçamento. Importe a planilha de receitas em <strong>Novo orçamento</strong> antes de liberar valores; caso contrário o teto por fonte será R$ 0,00.
                        </div>
                    @endif

                    @php
                        $fontesVisiveis = $fontes->filter(function ($f) use ($receitaPorFonte) {
                            $pf = $receitaPorFonte[$f->id] ?? ['receita_centavos' => 0, 'liberado_centavos' => 0, 'saldo_centavos' => 0];

                            return $pf['receita_centavos'] > 0 || $pf['liberado_centavos'] > 0 || $pf['saldo_centavos'] > 0;
                        })->values();
                    @endphp

                    <div class="overflow-x-auto rounded-lg border border-gray-200 mb-6">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Fonte</th>
                                    <th class="px-4 py-2 text-right font-medium text-gray-600">Receita importada</th>
                                    <th class="px-4 py-2 text-right font-medium text-gray-600">Já liberado</th>
                                    <th class="px-4 py-2 text-right font-medium text-gray-600">Saldo</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($fontesVisiveis as $f)
                                    @php
                                        $pf = $receitaPorFonte[$f->id] ?? ['receita_centavos' => 0, 'liberado_centavos' => 0, 'saldo_centavos' => 0];
                                    @endphp
                                    <tr wire:key="ref-fonte-{{ $f->id }}">
                                        <td class="px-4 py-2 font-mono text-xs">{{ $f->codigo }} — {{ \Illuminate\Support\Str::limit($f->descricao, 36) }}</td>
                                        <td class="px-4 py-2 text-right">R$ {{ number_format($pf['receita_centavos'] / 100, 2, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-right">R$ {{ number_format($pf['liberado_centavos'] / 100, 2, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-right font-medium @if ($pf['saldo_centavos'] <= 0 && $pf['receita_centavos'] > 0) text-amber-700 @elseif ($pf['saldo_centavos'] < 0) text-red-700 @else text-emerald-800 @endif">
                                            R$ {{ number_format($pf['saldo_centavos'] / 100, 2, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-gray-500">
                                            Nenhuma fonte com receita importada ou saldo disponível.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($editingParametrizacaoId)
                        <div class="rounded-md bg-blue-50 border border-blue-200 p-4 text-blue-900 text-sm mb-6">
                            Editando parametrização existente. Salve as alterações ou cancele para voltar ao cadastro de uma nova parametrização.
                        </div>
                    @endif

                    <form wire:submit="addParametrizacao" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Secretaria (unidade)</label>
                            <select wire:model.live="paramUnidadeId"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                <option value="">Selecione…</option>
                                @foreach ($unidades as $u)
                                    <option value="{{ $u->id }}">{{ $u->codigo }} — {{ $u->descricao }}</option>
                                @endforeach
                            </select>
                            @error('paramUnidadeId') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            @php
                                $unidadeTemSub = $subunidadesParam->isNotEmpty();
                                $unidadeTemMultiplasSub = $subunidadesParam->count() > 1;
                            @endphp
                            <label class="block text-sm font-medium text-gray-700">
                                Subunidade
                                @if ($unidadeTemSub)
                                    <span class="text-red-500">*</span>
                                @endif
                            </label>
                            <select wire:model.live="paramSubunidadeId"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm"
                                @disabled(! $paramUnidadeId)>
                                @if ($unidadeTemSub)
                                    <option value="">Selecione a subunidade…</option>
                                @else
                                    <option value="">Nenhuma</option>
                                @endif
                                @if ($unidadeTemMultiplasSub)
                                    <option value="{{ \App\Livewire\Admin\Parametrizacao::ORCAMENTO_LIVRE }}">
                                        ORÇAMENTO LIVRE — compartilhado por todas as subunidades
                                    </option>
                                @endif
                                @foreach ($subunidadesParam as $s)
                                    <option value="{{ $s->id }}">{{ $s->rotulo }}</option>
                                @endforeach
                            </select>
                            @if ($paramSubunidadeId === \App\Livewire\Admin\Parametrizacao::ORCAMENTO_LIVRE)
                                <p class="mt-1 text-xs font-medium text-emerald-700">
                                    Saldo único compartilhado: o uso de qualquer subunidade reduz o valor disponível para todas.
                                </p>
                            @elseif ($unidadeTemSub)
                                <p class="mt-1 text-xs text-gray-500">Esta secretaria tem subunidades — selecione uma para o valor não ficar órfão.</p>
                            @endif
                            @error('paramSubunidadeId') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div class="md:col-span-2 lg:col-span-3">
                            <label class="block text-sm font-medium text-gray-700">Fonte de recurso</label>
                            <select wire:model.live="paramFonteId"
                                class="mt-1 block w-full max-w-xl rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                <option value="">Selecione…</option>
                                @foreach ($fontesParametrizacao as $f)
                                    <option value="{{ $f->id }}">{{ $f->codigo }} — {{ $f->descricao }}</option>
                                @endforeach
                            </select>
                            @error('paramFonteId') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                            @if ($paramUnidadeId && $fontesParametrizacao->isEmpty())
                                <p class="mt-2 text-xs text-amber-700">
                                    Nenhuma fonte permitida para a secretaria selecionada.
                                </p>
                            @endif
                            @if ($paramFonteId && isset($receitaPorFonte[(int) $paramFonteId]))
                                @php $pf = $receitaPorFonte[(int) $paramFonteId]; @endphp
                                <p class="mt-2 text-xs text-gray-600 space-y-0.5">
                                    <span class="block">Receita importada (após regras): <strong>R$ {{ number_format($pf['receita_centavos'] / 100, 2, ',', '.') }}</strong></span>
                                    <span class="block">Já liberado nesta fonte: <strong>R$ {{ number_format($pf['liberado_centavos'] / 100, 2, ',', '.') }}</strong></span>
                                    <span class="block text-emerald-800">Disponível para novo lançamento: <strong>R$ {{ number_format($pf['saldo_centavos'] / 100, 2, ',', '.') }}</strong></span>
                                </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Classificação</label>
                            <select wire:model.live="paramClassificacao"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                @foreach (\App\Enums\ParametrizacaoClassificacao::cases() as $classificacao)
                                    <option value="{{ $classificacao->value }}">{{ $classificacao->label() }}</option>
                                @endforeach
                            </select>
                            @error('paramClassificacao') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Valor exercício anterior</label>
                            <input type="text" readonly
                                value="{{ $paramValorExercicioAnteriorCentavos > 0 ? 'R$ '.number_format($paramValorExercicioAnteriorCentavos / 100, 2, ',', '.') : '—' }}"
                                class="mt-1 block w-full rounded-md border-gray-200 bg-gray-50 text-gray-800 shadow-sm text-sm cursor-default">
                            @if ($paramExercicioAnteriorAnoReferencia && $paramValorExercicioAnteriorCentavos > 0)
                                <p class="mt-1 text-xs text-gray-600">
                                    Referência: LOA {{ $orcamento->tipo->value }} {{ $paramExercicioAnteriorAnoReferencia }}
                                    @if ($paramExercicioAnteriorOrigem === 'despesas')
                                        (soma das despesas importadas).
                                    @else
                                        (valor liberado na parametrização).
                                    @endif
                                </p>
                            @elseif ($paramUnidadeId && $paramFonteId)
                                <p class="mt-1 text-xs text-amber-700">
                                    Nenhum valor encontrado na LOA anterior para esta combinação.
                                </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">% exercício anterior</label>
                            <input type="number" step="0.01" min="0" wire:model.live="paramPercentualAnterior"
                                placeholder="Ex: 5"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                            @error('paramPercentualAnterior') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                            @if ($paramValorExercicioAnteriorCentavos > 0)
                                <p class="mt-1 text-xs text-gray-600">
                                    Valor liberado = valor anterior + percentual
                                    (ex.: R$ {{ number_format($paramValorExercicioAnteriorCentavos / 100, 2, ',', '.') }} + {{ $paramPercentualAnterior ?? 0 }}%).
                                </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Valor liberado</label>
                            <input type="text" inputmode="numeric"
                                x-data="{
                                    display: '',
                                    format(value) {
                                        const amount = Number(value || 0) / 100;
                                        return amount > 0 ? amount.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }) : '';
                                    },
                                    update(value) {
                                        const digits = String(value).replace(/\D/g, '').slice(0, 14);
                                        const amount = digits ? parseInt(digits, 10) : 0;
                                        this.display = this.format(amount);
                                        $wire.set('paramValorLiberado', amount, false);
                                    },
                                }"
                                x-init="display = format($wire.paramValorLiberado)"
                                x-effect="display = format($wire.paramValorLiberado)"
                                x-model="display"
                                x-on:input="update($event.target.value)"
                                placeholder="R$ 0,00"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                            @error('paramValorLiberado') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div class="md:col-span-2 lg:col-span-3 flex flex-wrap justify-end gap-2">
                            @if ($editingParametrizacaoId)
                                <button type="button" wire:click="cancelEditParametrizacao"
                                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50 transition">
                                    Cancelar edição
                                </button>
                            @endif
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                                {{ $editingParametrizacaoId ? 'Salvar alterações' : 'Adicionar parametrização' }}
                            </button>
                        </div>
                    </form>

                    <div class="overflow-x-auto rounded-lg border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Unidade</th>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Subunidade</th>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Fonte</th>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Classificação</th>
                                    <th class="px-4 py-2 text-right font-medium text-gray-600">% ant.</th>
                                    <th class="px-4 py-2 text-right font-medium text-gray-600">Valor liberado</th>
                                    <th class="px-4 py-2 text-right font-medium text-gray-600 w-32">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($parametrizacoes as $p)
                                    <tr wire:key="param-{{ $p->id }}">
                                        <td class="px-4 py-2">{{ $p->unidade?->codigo }} — {{ $p->unidade?->descricao }}</td>
                                        <td class="px-4 py-2">
                                            @if ($p->subunidade)
                                                {{ $p->subunidade->rotulo }}
                                            @elseif ($p->unidade?->subunidades->count() > 1)
                                                <span class="font-medium text-emerald-700">ORÇAMENTO LIVRE</span>
                                            @else
                                                <span class="text-gray-500">Unidade inteira</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2">{{ $p->fonte?->codigo }} — {{ $p->fonte?->descricao }}</td>
                                        <td class="px-4 py-2">{{ $p->classificacao->label() }}</td>
                                        <td class="px-4 py-2 text-right">
                                            {{ $p->percentual_anterior !== null ? number_format((float) $p->percentual_anterior, 2, ',', '.') : '—' }}
                                        </td>
                                        <td class="px-4 py-2 text-right whitespace-nowrap font-medium">
                                            R$ {{ number_format($p->valor_liberado / 100, 2, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-2 text-right whitespace-nowrap">
                                            <button type="button" wire:click="editParametrizacao({{ $p->id }})"
                                                class="text-blue-600 hover:text-blue-800 text-xs font-medium mr-3">
                                                Editar
                                            </button>
                                            <button type="button" wire:click="deleteParametrizacao({{ $p->id }})"
                                                wire:confirm="Remover esta parametrização?"
                                                class="text-red-600 hover:text-red-800 text-xs font-medium">
                                                Excluir
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">Nenhum registro.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {{-- Tab Prazos --}}
            <div x-show="tab === 'prazos'" x-transition.opacity class="space-y-6">
                <section>
                    <h4 class="text-base font-semibold text-gray-900 mb-2">Prazo estendido por secretaria</h4>
                    <p class="text-sm text-gray-500 mb-4">Define uma data limite adicional para uma unidade específica (deve ser posterior a hoje).</p>

                    <form wire:submit="addPrazo" class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end mb-6 max-w-3xl">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Secretaria</label>
                            <select wire:model="prazoUnidadeId"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                <option value="">Selecione…</option>
                                @foreach ($unidades as $u)
                                    <option value="{{ $u->id }}">{{ $u->codigo }} — {{ $u->descricao }}</option>
                                @endforeach
                            </select>
                            @error('prazoUnidadeId') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Prazo estendido</label>
                            <input type="date" wire:model="prazoEstendido"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                            @error('prazoEstendido') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div class="md:col-span-2">
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                                Salvar prazo
                            </button>
                        </div>
                    </form>

                    <div class="overflow-x-auto rounded-lg border border-gray-200 max-w-3xl">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Unidade</th>
                                    <th class="px-4 py-2 text-left font-medium text-gray-600">Prazo estendido</th>
                                    <th class="px-4 py-2 text-right font-medium text-gray-600 w-24">Ações</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($prazos as $pz)
                                    <tr wire:key="prazo-{{ $pz->id }}">
                                        <td class="px-4 py-2">{{ $pz->unidade?->codigo }} — {{ $pz->unidade?->descricao }}</td>
                                        <td class="px-4 py-2">{{ $pz->prazo_estendido->format('d/m/Y') }}</td>
                                        <td class="px-4 py-2 text-right">
                                            <button type="button" wire:click="deletePrazo({{ $pz->id }})"
                                                wire:confirm="Remover este prazo?"
                                                class="text-red-600 hover:text-red-800 text-xs font-medium">
                                                Excluir
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-4 py-6 text-center text-gray-500">Nenhum prazo estendido.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            {{-- Tab Liberar --}}
            <div x-show="tab === 'liberar'" x-transition.opacity class="space-y-6">
                @if ($jaLiberado)
                    <div class="rounded-md bg-amber-50 border border-amber-200 p-4 text-amber-900 text-sm flex gap-3 items-start">
                        <svg class="h-5 w-5 flex-shrink-0 mt-0.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div>
                            <p class="font-medium">LOA já liberada anteriormente</p>
                            <p class="mt-1 text-amber-800">
                                Este orçamento já está com status <strong>aberto</strong>. Secretarias parametrizadas antes ou depois desta tela já podem preencher.
                                Se uma secretaria foi adicionada após a liberação inicial e precisa de prazo estendido, use o painel
                                <em>"Re-liberar para uma secretaria específica"</em> abaixo.
                            </p>
                        </div>
                    </div>
                @endif

                <section>
                    <h4 class="text-base font-semibold text-gray-900">Liberar para preenchimento</h4>
                    <p class="text-sm text-gray-600 max-w-2xl mt-1">
                        Ao confirmar, o orçamento fica com status <strong>aberto</strong> para que as secretarias possam preencher conforme os parâmetros definidos.
                        Revise regras de fonte, restrições, valores e prazos antes de liberar.
                    </p>
                    <div class="pt-3">
                        <button type="button" wire:click="liberarPreenchimento"
                            wire:confirm="{{ $jaLiberado ? 'O orçamento já está aberto. Confirma re-aplicar a liberação geral?' : 'Confirma a liberação do orçamento para preenchimento pelas secretarias?' }}"
                            class="inline-flex items-center px-6 py-3 bg-green-600 border border-transparent rounded-md font-semibold text-sm text-white uppercase tracking-wide hover:bg-green-700 transition shadow-sm">
                            {{ $jaLiberado ? 'Reaplicar liberação geral' : 'Liberar orçamento para preenchimento' }}
                        </button>
                    </div>
                </section>

                <section class="border-t border-gray-200 pt-6">
                    <h4 class="text-base font-semibold text-gray-900">Re-liberar para uma secretaria específica</h4>
                    <p class="text-sm text-gray-600 max-w-3xl mt-1">
                        Use esta opção quando uma secretaria foi parametrizada após a liberação inicial, ou quando precisa de um novo prazo
                        antes do prazo geral expirar. Ao confirmar, o orçamento é mantido aberto e um prazo estendido é registrado para a secretaria selecionada.
                    </p>

                    <form wire:submit="reliberarParaUnidade" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end mt-4 max-w-4xl">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Secretaria parametrizada</label>
                            <select wire:model="reliberarUnidadeId"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                                <option value="">Selecione…</option>
                                @foreach ($unidadesParametrizadas as $up)
                                    <option value="{{ $up['unidade_id'] }}">
                                        {{ $up['unidade']?->codigo }} — {{ $up['unidade']?->descricao }}
                                    </option>
                                @endforeach
                            </select>
                            @error('reliberarUnidadeId') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Novo prazo</label>
                            <input type="date" wire:model="reliberarPrazo"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
                            @error('reliberarPrazo') <span class="text-red-600 text-xs">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <button type="submit"
                                @disabled($unidadesParametrizadas->isEmpty())
                                class="w-full md:w-auto inline-flex justify-center items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                Re-liberar para esta secretaria
                            </button>
                        </div>
                    </form>

                    @if ($unidadesParametrizadas->isEmpty())
                        <p class="mt-4 text-sm text-gray-500">
                            Nenhuma secretaria parametrizada ainda. Cadastre valores em <em>"Valores por Secretaria"</em> antes de re-liberar.
                        </p>
                    @else
                        <div class="overflow-x-auto rounded-lg border border-gray-200 mt-6 max-w-4xl">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left font-medium text-gray-600">Secretaria</th>
                                        <th class="px-4 py-2 text-right font-medium text-gray-600">Total liberado</th>
                                        <th class="px-4 py-2 text-left font-medium text-gray-600">Prazo estendido</th>
                                        <th class="px-4 py-2 text-left font-medium text-gray-600">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    @foreach ($unidadesParametrizadas as $up)
                                        <tr wire:key="up-liberar-{{ $up['unidade_id'] }}">
                                            <td class="px-4 py-2">{{ $up['unidade']?->codigo }} — {{ $up['unidade']?->descricao }}</td>
                                            <td class="px-4 py-2 text-right font-medium whitespace-nowrap">
                                                R$ {{ number_format($up['total_liberado'] / 100, 2, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-2">
                                                @if ($up['prazo_estendido'])
                                                    {{ \Carbon\Carbon::parse($up['prazo_estendido'])->format('d/m/Y') }}
                                                @else
                                                    <span class="text-gray-400">—</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2">
                                                @if ($up['pode_editar'])
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                        Pode preencher
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                        Prazo expirado
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>
</div>
