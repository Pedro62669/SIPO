@php
    use App\Enums\ParametrizacaoClassificacao;

    $classificacaoLabel = fn (string $key) => ParametrizacaoClassificacao::labelFor($key);
@endphp

<div>
    @if (!$orcamento)
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <p class="text-gray-600">Orçamento não encontrado.</p>
        </div>
    @else
        <x-flash-messages />


        <div class="mb-6 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-900">Cortes no LOA</h3>
                <p class="text-sm text-gray-600 mt-1">
                    {{ $orcamento->tipo->value }} {{ $orcamento->ano }} · Compare liberado vs preenchido e reduza valores por linha do LOA.
                </p>
            </div>
            <a href="{{ route('admin.orcamento.parametrizacao', ['orcamento' => $orcamento->id]) }}" wire:navigate
                class="text-sm font-medium text-blue-600 hover:text-blue-800 shrink-0">
                Parametrização deste orçamento →
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
            <div class="rounded-lg bg-gray-50 border border-gray-100 p-4">
                <p class="text-xs text-gray-500 uppercase tracking-wide">Total liberado</p>
                <p class="text-xl font-bold text-gray-900 mt-1">
                    R$ {{ number_format($totais['liberado_centavos'] / 100, 2, ',', '.') }}
                </p>
            </div>
            <div class="rounded-lg bg-blue-50 border border-blue-100 p-4">
                <p class="text-xs text-blue-700 uppercase tracking-wide">Total preenchido</p>
                <p class="text-xl font-bold text-blue-900 mt-1">
                    R$ {{ number_format($totais['preenchido_centavos'] / 100, 2, ',', '.') }}
                </p>
            </div>
            <div class="rounded-lg border p-4 @if ($totais['diferenca_centavos'] < 0) bg-red-50 border-red-100 @else bg-emerald-50 border-emerald-100 @endif">
                <p class="text-xs uppercase tracking-wide @if ($totais['diferenca_centavos'] < 0) text-red-700 @else text-emerald-700 @endif">
                    Saldo (liberado − preenchido)
                </p>
                <p class="text-xl font-bold mt-1 @if ($totais['diferenca_centavos'] < 0) text-red-800 @else text-emerald-900 @endif">
                    R$ {{ number_format($totais['diferenca_centavos'] / 100, 2, ',', '.') }}
                </p>
            </div>
        </div>

        @if ($totaisFonte && $fonteSelecionada)
            <div class="mb-8">
                <div class="flex items-center justify-between mb-2">
                    <h4 class="text-sm font-semibold text-gray-700">
                        Totais da fonte selecionada
                        <span class="ml-1 inline-flex items-center rounded-full bg-indigo-50 text-indigo-700 px-2 py-0.5 text-xs font-medium">
                            {{ $fonteSelecionada->codigo }} — {{ \Illuminate\Support\Str::limit($fonteSelecionada->descricao ?? '', 60) }}
                        </span>
                    </h4>
                    <button type="button" wire:click="$set('filtroFonteId', null)"
                        class="text-xs text-gray-500 hover:text-gray-700">Limpar filtro</button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="rounded-lg bg-indigo-50 border border-indigo-100 p-4">
                        <p class="text-xs text-indigo-700 uppercase tracking-wide">Receita total (fonte)</p>
                        <p class="text-xl font-bold text-indigo-900 mt-1">
                            R$ {{ number_format($totaisFonte['receita_centavos'] / 100, 2, ',', '.') }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-gray-50 border border-gray-100 p-4">
                        <p class="text-xs text-gray-500 uppercase tracking-wide">Liberado (fonte)</p>
                        <p class="text-xl font-bold text-gray-900 mt-1">
                            R$ {{ number_format($totaisFonte['liberado_centavos'] / 100, 2, ',', '.') }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-blue-50 border border-blue-100 p-4">
                        <p class="text-xs text-blue-700 uppercase tracking-wide">Preenchido (fonte)</p>
                        <p class="text-xl font-bold text-blue-900 mt-1">
                            R$ {{ number_format($totaisFonte['preenchido_centavos'] / 100, 2, ',', '.') }}
                        </p>
                    </div>
                    <div class="rounded-lg border p-4 @if ($totaisFonte['saldo_receita_centavos'] < 0) bg-red-50 border-red-100 @else bg-emerald-50 border-emerald-100 @endif">
                        <p class="text-xs uppercase tracking-wide @if ($totaisFonte['saldo_receita_centavos'] < 0) text-red-700 @else text-emerald-700 @endif">
                            Saldo (receita − preenchido)
                        </p>
                        <p class="text-xl font-bold mt-1 @if ($totaisFonte['saldo_receita_centavos'] < 0) text-red-800 @else text-emerald-900 @endif">
                            R$ {{ number_format($totaisFonte['saldo_receita_centavos'] / 100, 2, ',', '.') }}
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-gray-100">
                <h4 class="font-medium text-gray-900">Por classificação</h4>
                <p class="text-xs text-gray-500 mt-1">Mesma base do envio: parametrização em centavos e LOA em reais inteiros (×100).</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Classificação</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Liberado</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Preenchido</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Diferença</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($classificacaoRows as $row)
                            <tr wire:key="cls-{{ $row['classificacao'] }}">
                                <td class="px-4 py-3 text-gray-900">{{ $classificacaoLabel($row['classificacao']) }}</td>
                                <td class="px-4 py-3 text-right">R$ {{ number_format($row['liberado_centavos'] / 100, 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">R$ {{ number_format($row['preenchido_centavos'] / 100, 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-medium @if ($row['diferenca_centavos'] < 0) text-red-600 @elseif ($row['diferenca_centavos'] > 0) text-emerald-700 @else text-gray-600 @endif">
                                    R$ {{ number_format($row['diferenca_centavos'] / 100, 2, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500">Sem dados de parametrização ou LOA.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-gray-100">
                <h4 class="font-medium text-gray-900">Por secretaria (unidade)</h4>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Unidade</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Liberado</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Preenchido</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Diferença</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($unidadeRows as $urow)
                            <tr wire:key="u-{{ $urow['unidade']->id }}">
                                <td class="px-4 py-3 text-gray-900">{{ $urow['unidade']->descricao }}</td>
                                <td class="px-4 py-3 text-right">R$ {{ number_format($urow['liberado_centavos'] / 100, 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">R$ {{ number_format($urow['preenchido_centavos'] / 100, 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-medium @if ($urow['diferenca_centavos'] < 0) text-red-600 @elseif ($urow['diferenca_centavos'] > 0) text-emerald-700 @else text-gray-600 @endif">
                                    R$ {{ number_format($urow['diferenca_centavos'] / 100, 2, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500">Nenhuma unidade com parametrização ou LOA.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div>
                    <label for="filtro-unidade-cortes" class="block text-sm font-medium text-gray-700 mb-1">Filtrar por unidade</label>
                    <select id="filtro-unidade-cortes" wire:model.live="filtroUnidadeId"
                        class="block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Todas</option>
                        @foreach ($unidadesFiltro as $u)
                            <option value="{{ $u->id }}">{{ $u->descricao }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filtro-fonte-cortes" class="block text-sm font-medium text-gray-700 mb-1">Filtrar por fonte</label>
                    <select id="filtro-fonte-cortes" wire:model.live="filtroFonteId"
                        class="block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Todas</option>
                        @foreach ($fontesFiltro as $f)
                            <option value="{{ $f->id }}">{{ $f->codigo }} — {{ \Illuminate\Support\Str::limit($f->descricao ?? '', 60) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filtro-natureza-cortes" class="block text-sm font-medium text-gray-700 mb-1">Filtrar por natureza</label>
                    <select id="filtro-natureza-cortes" wire:model.live="filtroNaturezaId"
                        class="block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Todas</option>
                        @foreach ($naturezasFiltro as $n)
                            <option value="{{ $n->id }}">{{ $n->codigo }}{{ $n->descricao ? ' — ' . \Illuminate\Support\Str::limit($n->descricao, 40) : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filtro-classificacao-cortes" class="block text-sm font-medium text-gray-700 mb-1">Filtrar por classificação</label>
                    <select id="filtro-classificacao-cortes" wire:model.live="filtroClassificacao"
                        class="block w-full rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">Todas</option>
                        @foreach ($classificacoesFiltro as $cls)
                            <option value="{{ $cls->value }}">{{ $cls->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h4 class="font-medium text-gray-900">Linhas do LOA</h4>
                    <p class="text-xs text-gray-500 mt-1">Valores em reais inteiros (como no preenchimento). Aplique corte para reduzir o valor da linha.</p>
                </div>
                <button type="button" wire:click="openAddLineModal"
                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-brand-primary border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-brand-primary-dark whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Adicionar linha de LOA
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-3 text-left font-medium text-gray-600">ID</th>
                            <th class="px-3 py-3 text-left font-medium text-gray-600">Unidade</th>
                            <th class="px-3 py-3 text-left font-medium text-gray-600">Subunidade</th>
                            <th class="px-3 py-3 text-left font-medium text-gray-600">Ação LOA</th>
                            <th class="px-3 py-3 text-left font-medium text-gray-600">Natureza</th>
                            <th class="px-3 py-3 text-left font-medium text-gray-600">Fonte</th>
                            <th class="px-3 py-3 text-right font-medium text-gray-600 whitespace-nowrap">Valor bruto</th>
                            <th class="px-3 py-3 text-right font-medium text-gray-600 whitespace-nowrap">Deduções</th>
                            <th class="px-3 py-3 text-right font-medium text-gray-600 whitespace-nowrap">Adições</th>
                            <th class="px-3 py-3 text-right font-medium text-gray-600 whitespace-nowrap">Total líquido</th>
                            <th class="px-3 py-3 text-right font-medium text-gray-600">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($linhas as $line)
                            <tr wire:key="loa-line-{{ $line->id }}">
                                <td class="px-3 py-3 text-gray-500 font-mono text-xs">{{ $line->id }}</td>
                                <td class="px-3 py-3 text-gray-800 max-w-[12rem] truncate" title="{{ $line->unidade?->descricao }}">
                                    {{ $line->unidade?->descricao ?? '—' }}
                                </td>
                                <td class="px-3 py-3 text-gray-600 max-w-[10rem] truncate" title="{{ $line->subunidade?->rotulo }}">
                                    {{ $line->subunidade?->rotulo ?? '—' }}
                                </td>
                                <td class="px-3 py-3 text-gray-800 max-w-[14rem] truncate" title="{{ $line->loaAcao?->nome }}">
                                    {{ \Illuminate\Support\Str::limit($line->loaAcao?->nome ?? '—', 40) }}
                                </td>
                                <td class="px-3 py-3 text-gray-600 font-mono text-xs" title="{{ $line->natureza?->descricao }}">
                                    {{ $line->natureza?->codigo ?? '—' }}
                                </td>
                                <td class="px-3 py-3 text-gray-600 font-mono text-xs">{{ $line->fonte?->codigo ?? '—' }}</td>
                                @php
                                    $bruto = $line->corte ? (int) $line->corte->valor_original : (int) $line->valor;
                                    $deducao = $line->corte && $line->corte->tipo === 'corte'
                                        ? (int) $line->corte->valor_original - (int) $line->corte->valor_cortado
                                        : 0;
                                    $adicao = $line->corte && $line->corte->tipo === 'aditivo'
                                        ? (int) $line->corte->valor_cortado - (int) $line->corte->valor_original
                                        : 0;
                                @endphp
                                <td class="px-3 py-3 text-right tabular-nums whitespace-nowrap text-gray-700">
                                    R$ {{ number_format($bruto, 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3 text-right tabular-nums whitespace-nowrap {{ $deducao > 0 ? 'text-red-600' : '' }}">
                                    @if ($deducao > 0)
                                        − R$ {{ number_format($deducao, 0, ',', '.') }}
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right tabular-nums whitespace-nowrap {{ $adicao > 0 ? 'text-emerald-600' : '' }}">
                                    @if ($adicao > 0)
                                        + R$ {{ number_format($adicao, 0, ',', '.') }}
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right font-medium tabular-nums whitespace-nowrap text-gray-900">
                                    R$ {{ number_format($line->valor, 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex gap-2">
                                        @if ((int) $line->valor > 0)
                                            <button type="button" wire:click="openCorteModal({{ $line->id }}, 'corte')"
                                                class="text-red-600 hover:text-red-800 font-medium text-xs">
                                                Corte
                                            </button>
                                        @endif
                                        <button type="button" wire:click="openCorteModal({{ $line->id }}, 'aditivo')"
                                            class="text-emerald-700 hover:text-emerald-900 font-medium text-xs">
                                            Aditivo
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="px-4 py-8 text-center text-gray-500">Nenhuma linha de LOA neste orçamento.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($linhas->hasPages())
                <div class="px-4 py-3 border-t border-gray-100">
                    {{ $linhas->links() }}
                </div>
            @endif
        </div>

        @if ($cortesRegistrados->isNotEmpty())
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-6">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h4 class="font-medium text-gray-900">Registros de cortes e aditivos (últimos)</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Linha</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Unidade</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Tipo</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600">De</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600">Para</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600">Diferença</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Admin</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Atualizado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($cortesRegistrados as $corte)
                                @php($delta = (int) $corte->valor_cortado - (int) $corte->valor_original)
                                <tr wire:key="corte-{{ $corte->id }}">
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $corte->loa_preenchimento_id }}</td>
                                    <td class="px-4 py-3 text-gray-800">{{ $corte->loaPreenchimento?->unidade?->descricao ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($corte->tipo === 'aditivo')
                                            <span class="inline-flex items-center rounded-full bg-emerald-50 text-emerald-700 px-2 py-0.5 text-xs font-medium">Aditivo</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-red-50 text-red-600 px-2 py-0.5 text-xs font-medium">Corte</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">R$ {{ number_format($corte->valor_original, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-medium">R$ {{ number_format($corte->valor_cortado, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-right font-medium @if ($delta < 0) text-red-600 @elseif ($delta > 0) text-emerald-700 @else text-gray-500 @endif">
                                        {{ $delta > 0 ? '+' : ($delta < 0 ? '−' : '') }}R$ {{ number_format(abs($delta), 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $corte->admin?->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-gray-500 text-xs">{{ $corte->updated_at?->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    @if ($showCorteModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div class="fixed inset-0 bg-gray-500/75" wire:click="closeCorteModal"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative bg-white rounded-lg shadow-xl max-w-md w-full p-6" @click.stop>
                    @php($isAditivo = $corteTipo === 'aditivo')
                    @php($delta = (int) $corteNovoValor - (int) $corteValorAtual)
                    <h4 class="text-lg font-semibold text-gray-900 mb-4">
                        {{ $isAditivo ? 'Aplicar aditivo na linha' : 'Aplicar corte na linha' }}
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
                                {{ $isAditivo ? 'Confirmar aditivo' : 'Confirmar corte' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($showAddLineModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div class="fixed inset-0 bg-gray-500/75" wire:click="closeAddLineModal"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative bg-white rounded-lg shadow-xl max-w-lg w-full p-6" @click.stop>
                    <h4 class="text-lg font-semibold text-gray-900 mb-1">Adicionar linha de LOA</h4>
                    <p class="text-xs text-gray-500 mb-4">Inclui uma linha que a secretaria deixou de fora. O valor não é validado contra o saldo liberado — use com critério.</p>
                    <form wire:submit="salvarNovaLinha" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Secretaria</label>
                                <select wire:model.live="novaLinhaUnidadeId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                    <option value="">Selecione...</option>
                                    @foreach ($unidadesFiltro as $u)
                                        <option value="{{ $u->id }}">{{ $u->codigo }} — {{ $u->descricao }}</option>
                                    @endforeach
                                </select>
                                @error('novaLinhaUnidadeId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Subunidade / Fundo</label>
                                <select wire:model.live="novaLinhaSubunidadeId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm" @disabled(!$novaLinhaUnidadeId)>
                                    <option value="">— Nível da secretaria (sem subunidade)</option>
                                    @foreach ($novaLinhaSubunidades as $sub)
                                        <option value="{{ $sub->id }}">{{ $sub->rotulo }}</option>
                                    @endforeach
                                </select>
                                @error('novaLinhaSubunidadeId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Ação</label>
                            <select wire:model="novaLinhaAcaoId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm" @disabled(!$novaLinhaUnidadeId)>
                                <option value="">Selecione...</option>
                                @foreach ($novaLinhaAcoes as $a)
                                    <option value="{{ $a->id }}">{{ $a->acaoOriginal?->codigo ? $a->acaoOriginal->codigo.' — ' : '' }}{{ $a->nome }}</option>
                                @endforeach
                            </select>
                            @if ($novaLinhaUnidadeId && $novaLinhaAcoes->isEmpty())
                                <p class="mt-1 text-xs text-amber-600">Nenhuma ação ativa para esta unidade/subunidade.</p>
                            @endif
                            @error('novaLinhaAcaoId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Classificação</label>
                                <select wire:model.live="novaLinhaClassificacao" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                    <option value="">Selecione...</option>
                                    @foreach ($classificacoesNovaLinha as $cls)
                                        <option value="{{ $cls->value }}">{{ $cls->label() }}</option>
                                    @endforeach
                                </select>
                                @error('novaLinhaClassificacao') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Natureza</label>
                                <select wire:model="novaLinhaNaturezaId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm" @disabled($novaLinhaClassificacao === '')>
                                    <option value="">Selecione...</option>
                                    @foreach ($novaLinhaNaturezas as $n)
                                        <option value="{{ $n->id }}">{{ $n->codigo }}{{ $n->descricao ? ' — '.\Illuminate\Support\Str::limit($n->descricao, 35) : '' }}</option>
                                    @endforeach
                                </select>
                                @error('novaLinhaNaturezaId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Fonte</label>
                                <select wire:model="novaLinhaFonteId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                    <option value="">Selecione...</option>
                                    @foreach ($novaLinhaFontes as $f)
                                        <option value="{{ $f->id }}">{{ $f->codigo }} — {{ \Illuminate\Support\Str::limit($f->descricao ?? '', 40) }}</option>
                                    @endforeach
                                </select>
                                @error('novaLinhaFonteId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Valor (R$ inteiros)</label>
                                <input type="number" min="1" step="1" wire:model="novaLinhaValor" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                                @error('novaLinhaValor') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Detalhamento (opcional)</label>
                            <input type="text" wire:model="novaLinhaDetalhamento" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            @error('novaLinhaDetalhamento') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Justificativa (opcional)</label>
                            <textarea wire:model="novaLinhaJustificativa" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm"
                                placeholder="Ex.: linha excluída pela secretaria, necessária para..."></textarea>
                            @error('novaLinhaJustificativa') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" wire:click="closeAddLineModal"
                                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="px-4 py-2 text-sm font-medium text-white bg-brand-primary rounded-md hover:bg-brand-primary-dark">
                                Adicionar linha
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
