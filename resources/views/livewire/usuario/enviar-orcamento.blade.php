@php
    use App\Enums\EnvioOrcamentoStatus;
    use App\Enums\ParametrizacaoClassificacao;

    $jaEnviado = $envio?->status === EnvioOrcamentoStatus::Enviado;
    $podeReenviar = $jaEnviado && $podeEditar;

    $classificacaoLabel = fn (string $key) => ParametrizacaoClassificacao::labelFor($key);
@endphp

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


        @if (!$podeEditar && $envio?->status !== EnvioOrcamentoStatus::Enviado)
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
                            O envio desta LOA não está mais disponível.
                        @endif
                        O envio só será possível após a abertura de uma nova LOA ou prorrogação do prazo.
                    </p>
                </div>
            </div>
        @endif

        <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-900">Resumo para envio</h3>
            <p class="text-sm text-gray-600 mt-1">
                {{ $unidade->descricao }} · LOA {{ $orcamento->ano }}
            </p>
            @if ($jaEnviado)
                <p class="mt-3 text-sm text-emerald-700 font-medium">
                    Orçamento já enviado em {{ $envio->enviado_em?->format('d/m/Y H:i') ?? '—' }}.
                </p>
                @if ($podeReenviar)
                    <div class="mt-3 rounded-md bg-blue-50 border border-blue-200 p-3 text-sm text-blue-900 flex items-start gap-2">
                        <svg class="w-5 h-5 text-blue-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <div>
                            <p class="font-semibold">Orçamento reaberto para nova submissão</p>
                            <p class="mt-0.5">
                                Este orçamento foi enviado anteriormente, mas o prazo de envio foi prorrogado pelo administrador.
                                Ao clicar em <strong>Reenviar orçamento</strong>, a submissão anterior será sobrescrita com os valores atualmente preenchidos
                                e a data de envio passará a ser a deste novo envio.
                            </p>
                        </div>
                    </div>
                @endif
            @endif
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <div>
                    <h4 class="font-medium text-gray-900">Valores por classificação e fonte</h4>
                    <p class="text-xs text-gray-400 mt-0.5">Clique em uma classificação para expandir o detalhamento por fonte.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200">
                            <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Classificação / Fonte</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide w-44">Liberado</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide w-44">Preenchido</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide w-44">Diferença</th>
                        </tr>
                    </thead>

                    @forelse ($rows as $row)
                        <tbody x-data="{ open: false }" class="group">
                            {{-- Linha da classificação (clicável) --}}
                            <tr @click="open = !open"
                                class="cursor-pointer border-b border-gray-100 transition-colors duration-150"
                                :class="open ? 'bg-indigo-50 border-indigo-100' : 'hover:bg-gray-50'">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="flex items-center justify-center w-5 h-5 rounded-full bg-white border border-gray-200 shrink-0 shadow-sm transition-colors duration-150"
                                            :class="open ? 'border-indigo-300 bg-indigo-50' : ''">
                                            <svg class="w-3 h-3 text-gray-400 transition-transform duration-200"
                                                :class="open ? 'rotate-90 text-indigo-500' : ''"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                            </svg>
                                        </span>
                                        <span class="font-semibold text-gray-900">{{ $classificacaoLabel($row['classificacao']) }}</span>
                                        @if ($row['fontes']->count() > 0)
                                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium transition-colors duration-150"
                                                :class="open ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500'">
                                                {{ $row['fontes']->count() }} {{ $row['fontes']->count() === 1 ? 'fonte' : 'fontes' }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-right font-medium text-gray-800 tabular-nums">
                                    R$ {{ number_format($row['liberado_centavos'] / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-medium text-gray-800 tabular-nums">
                                    R$ {{ number_format($row['preenchido_centavos'] / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-semibold tabular-nums
                                    @if ($row['diferenca_centavos'] < 0) text-red-600
                                    @elseif ($row['diferenca_centavos'] > 0) text-emerald-600
                                    @else text-gray-500 @endif">
                                    R$ {{ number_format($row['diferenca_centavos'] / 100, 2, ',', '.') }}
                                </td>
                            </tr>

                            {{-- Sub-linhas por fonte --}}
                            @foreach ($row['fontes'] as $fonte)
                                <tr x-show="open" x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0"
                                    x-transition:enter-end="opacity-100"
                                    x-transition:leave="transition ease-in duration-100"
                                    x-transition:leave-start="opacity-100"
                                    x-transition:leave-end="opacity-0"
                                    class="border-b border-indigo-50 bg-indigo-50/30 last:border-b-0">
                                    <td class="px-5 py-2.5 pl-14">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-0.5 h-5 rounded-full bg-indigo-200 shrink-0"></div>
                                            <span class="inline-flex items-center rounded px-1.5 py-0.5 font-mono text-xs font-semibold bg-white border border-gray-200 text-indigo-700 shrink-0">
                                                {{ $fonte['codigo'] }}
                                            </span>
                                            <span class="text-gray-600 text-sm truncate">{{ \Illuminate\Support\Str::limit($fonte['descricao'], 60) }}</span>
                                            @if ($fonte['liberado_centavos'] === 0 && $fonte['preenchido_centavos'] > 0)
                                                <span class="shrink-0 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-red-50 text-red-600 border border-red-200">
                                                    sem saldo
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-2.5 text-right text-sm text-gray-500 tabular-nums">
                                        R$ {{ number_format($fonte['liberado_centavos'] / 100, 2, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-2.5 text-right text-sm text-gray-500 tabular-nums">
                                        R$ {{ number_format($fonte['preenchido_centavos'] / 100, 2, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-2.5 text-right text-sm font-medium tabular-nums
                                        @if ($fonte['diferenca_centavos'] < 0) text-red-500
                                        @elseif ($fonte['diferenca_centavos'] > 0) text-emerald-500
                                        @else text-gray-400 @endif">
                                        R$ {{ number_format($fonte['diferenca_centavos'] / 100, 2, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @empty
                        <tbody>
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-gray-400">
                                    Não há dados de parametrização ou preenchimento para exibir.
                                </td>
                            </tr>
                        </tbody>
                    @endforelse

                    @if ($rows->isNotEmpty())
                        <tfoot>
                            <tr class="border-t-2 border-gray-200 bg-gray-50">
                                <td class="px-5 py-4 pl-14 font-bold text-gray-900">Total geral</td>
                                <td class="px-5 py-4 text-right font-bold text-gray-900 tabular-nums">
                                    R$ {{ number_format($totalLiberadoCentavos / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-bold text-gray-900 tabular-nums">
                                    R$ {{ number_format($totalPreenchidoCentavos / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-bold tabular-nums
                                    @if ($totalLiberadoCentavos - $totalPreenchidoCentavos < 0) text-red-600
                                    @elseif ($totalLiberadoCentavos - $totalPreenchidoCentavos > 0) text-emerald-600
                                    @else text-gray-900 @endif">
                                    R$ {{ number_format(($totalLiberadoCentavos - $totalPreenchidoCentavos) / 100, 2, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        {{-- Detalhamento por fundo / subunidade --}}
        @if ($rowsPorFundo->contains(fn ($r) => $r['subunidade_id'] !== null))
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-6">
                <div class="px-6 py-4 border-b border-gray-100 flex items-start justify-between gap-4">
                    <div>
                        <h4 class="font-medium text-gray-900">Valores por fundo</h4>
                        <p class="text-xs text-gray-400 mt-0.5">Quanto está dividido para cada fundo/subunidade. Clique para ver o detalhamento por classificação e fonte.</p>
                    </div>
                    <a href="{{ route('usuario.loa.imprimir-fundos', ['orcamento' => $orcamento->id]) }}" target="_blank" rel="noopener"
                        class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                        Imprimir
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200">
                                <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide">Fundo / Subunidade</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide w-44">Liberado</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide w-44">Preenchido</th>
                                <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wide w-44">Diferença</th>
                            </tr>
                        </thead>

                        @foreach ($rowsPorFundo as $fundo)
                            <tbody x-data="{ open: false }" class="group">
                                {{-- Linha do fundo (clicável) --}}
                                <tr @click="open = !open"
                                    class="cursor-pointer border-b border-gray-100 transition-colors duration-150"
                                    :class="open ? 'bg-indigo-50 border-indigo-100' : 'hover:bg-gray-50'">
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex items-center justify-center w-5 h-5 rounded-full bg-white border border-gray-200 shrink-0 shadow-sm transition-colors duration-150"
                                                :class="open ? 'border-indigo-300 bg-indigo-50' : ''">
                                                <svg class="w-3 h-3 text-gray-400 transition-transform duration-200"
                                                    :class="open ? 'rotate-90 text-indigo-500' : ''"
                                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </span>
                                            <span class="font-semibold text-gray-900">{{ $fundo['label'] }}</span>
                                            @if ($fundo['is_fundo'])
                                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium bg-emerald-100 text-emerald-700">fundo</span>
                                            @endif
                                            @if ($fundo['detalhes']->count() > 0)
                                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium transition-colors duration-150"
                                                    :class="open ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-500'">
                                                    {{ $fundo['detalhes']->count() }} {{ $fundo['detalhes']->count() === 1 ? 'linha' : 'linhas' }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-right font-medium text-gray-800 tabular-nums">
                                        R$ {{ number_format($fundo['liberado_centavos'] / 100, 2, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-4 text-right font-medium text-gray-800 tabular-nums">
                                        R$ {{ number_format($fundo['preenchido_centavos'] / 100, 2, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-4 text-right font-semibold tabular-nums
                                        @if ($fundo['diferenca_centavos'] < 0) text-red-600
                                        @elseif ($fundo['diferenca_centavos'] > 0) text-emerald-600
                                        @else text-gray-500 @endif">
                                        R$ {{ number_format($fundo['diferenca_centavos'] / 100, 2, ',', '.') }}
                                    </td>
                                </tr>

                                {{-- Sub-linhas por classificação/fonte --}}
                                @foreach ($fundo['detalhes'] as $det)
                                    <tr x-show="open" x-cloak
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0"
                                        x-transition:enter-end="opacity-100"
                                        class="border-b border-indigo-50 bg-indigo-50/30 last:border-b-0">
                                        <td class="px-5 py-2.5 pl-14">
                                            <div class="flex items-center gap-2.5">
                                                <div class="w-0.5 h-5 rounded-full bg-indigo-200 shrink-0"></div>
                                                <span class="text-gray-700 text-sm font-medium shrink-0">{{ $classificacaoLabel($det['classificacao']) }}</span>
                                                <span class="inline-flex items-center rounded px-1.5 py-0.5 font-mono text-xs font-semibold bg-white border border-gray-200 text-indigo-700 shrink-0">
                                                    {{ $det['fonte_codigo'] }}
                                                </span>
                                                <span class="text-gray-500 text-xs truncate">{{ \Illuminate\Support\Str::limit($det['fonte_descricao'], 40) }}</span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-2.5 text-right text-sm text-gray-500 tabular-nums">
                                            R$ {{ number_format($det['liberado_centavos'] / 100, 2, ',', '.') }}
                                        </td>
                                        <td class="px-5 py-2.5 text-right text-sm text-gray-500 tabular-nums">
                                            R$ {{ number_format($det['preenchido_centavos'] / 100, 2, ',', '.') }}
                                        </td>
                                        <td class="px-5 py-2.5 text-right text-sm font-medium tabular-nums
                                            @if ($det['diferenca_centavos'] < 0) text-red-500
                                            @elseif ($det['diferenca_centavos'] > 0) text-emerald-500
                                            @else text-gray-400 @endif">
                                            R$ {{ number_format($det['diferenca_centavos'] / 100, 2, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach

                        <tfoot>
                            <tr class="border-t-2 border-gray-200 bg-gray-50">
                                <td class="px-5 py-4 pl-14 font-bold text-gray-900">Total geral</td>
                                <td class="px-5 py-4 text-right font-bold text-gray-900 tabular-nums">
                                    R$ {{ number_format($totalLiberadoCentavos / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-bold text-gray-900 tabular-nums">
                                    R$ {{ number_format($totalPreenchidoCentavos / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-bold tabular-nums
                                    @if ($totalLiberadoCentavos - $totalPreenchidoCentavos < 0) text-red-600
                                    @elseif ($totalLiberadoCentavos - $totalPreenchidoCentavos > 0) text-emerald-600
                                    @else text-gray-900 @endif">
                                    R$ {{ number_format(($totalLiberadoCentavos - $totalPreenchidoCentavos) / 100, 2, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endif

        @if ((! $jaEnviado || $podeReenviar) && $pendencias->isNotEmpty())
            @php $totalPendentes = $pendencias->sum(fn ($p) => $p['acoes_pendentes']->count()); @endphp
            <div class="mb-4 rounded-md bg-amber-50 border border-amber-200 p-4">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 text-amber-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <div class="text-sm text-amber-900 flex-1">
                        <p class="font-semibold">Preenchimento incompleto</p>
                        <p class="mt-0.5 text-amber-800">
                            {{ $totalPendentes }} ação(ões) pendentes em {{ $pendencias->count() }} subunidade(s). Preencha ao menos uma linha por ação para liberar o envio.
                        </p>
                        <ul class="mt-2 space-y-1">
                            @foreach ($pendencias as $p)
                                <li x-data="{ open: false }">
                                    <button type="button" @click="open = !open"
                                        class="w-full flex items-center justify-between gap-2 text-left rounded px-2 py-1 hover:bg-amber-100/60">
                                        <span class="font-medium truncate">{{ $p['label'] }}</span>
                                        <span class="text-xs text-amber-800 whitespace-nowrap">
                                            {{ $p['acoes_pendentes']->count() }} pendente(s)
                                            <svg class="inline w-3 h-3 ml-1 transition" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </span>
                                    </button>
                                    <ul x-show="open" x-cloak class="mt-1 ml-4 list-disc list-inside text-xs text-amber-800 space-y-0.5">
                                        @foreach ($p['acoes_pendentes'] as $nome)
                                            <li>{{ $nome }}</li>
                                        @endforeach
                                    </ul>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <div class="flex justify-end">
            @php
                $botaoHabilitado = $podeEditar && $preenchimentoCompleto && (! $jaEnviado || $podeReenviar);
                $textoBotao = $jaEnviado ? 'Reenviar orçamento' : 'Enviar orçamento';
                $textoLoading = $jaEnviado ? 'Reenviando…' : 'Enviando…';
                $confirmReenvio = $jaEnviado
                    ? 'Este orçamento já foi enviado anteriormente. Confirma o reenvio? A submissão anterior será sobrescrita.'
                    : '';
            @endphp
            <button type="button"
                @if ($confirmReenvio)
                    x-on:click="$dispatch('confirmar', { mensagem: @js($confirmReenvio), acao: () => $wire.enviar(), variante: 'primario' })"
                @else
                    wire:click="enviar"
                @endif
                wire:loading.attr="disabled"
                @disabled(! $botaoHabilitado)
                title="{{ ! $preenchimentoCompleto ? 'Preencha todas as ações de todas as subunidades antes de enviar.' : '' }}"
                class="inline-flex items-center px-6 py-3 {{ $jaEnviado ? 'bg-blue-600 hover:bg-blue-700' : 'bg-brand-primary hover:bg-brand-primary-dark' }} border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest disabled:opacity-50 disabled:cursor-not-allowed">
                <span wire:loading.remove wire:target="enviar">{{ $textoBotao }}</span>
                <span wire:loading wire:target="enviar">{{ $textoLoading }}</span>
            </button>
        </div>
    @endif
</div>
