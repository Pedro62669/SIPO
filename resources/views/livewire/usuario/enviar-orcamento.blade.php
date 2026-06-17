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
            <div class="px-6 py-4 border-b border-gray-100">
                <h4 class="font-medium text-gray-900">Valores por classificação</h4>
                <p class="text-xs text-gray-500 mt-1">Valores em reais (R$). Liberado e preenchido são comparados na mesma base (parametrização em centavos e LOA em reais inteiros).</p>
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
                        @forelse ($rows as $row)
                            <tr wire:key="row-{{ $row['classificacao'] }}">
                                <td class="px-4 py-3 text-gray-900">{{ $classificacaoLabel($row['classificacao']) }}</td>
                                <td class="px-4 py-3 text-right text-gray-800">
                                    R$ {{ number_format($row['liberado_centavos'] / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right text-gray-800">
                                    R$ {{ number_format($row['preenchido_centavos'] / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right font-medium @if ($row['diferenca_centavos'] < 0) text-red-600 @elseif ($row['diferenca_centavos'] > 0) text-amber-700 @else text-gray-600 @endif">
                                    R$ {{ number_format($row['diferenca_centavos'] / 100, 2, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                    Não há dados de parametrização ou preenchimento para exibir.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($rows->isNotEmpty())
                        <tfoot class="bg-gray-50 font-semibold">
                            <tr>
                                <td class="px-4 py-3 text-gray-900">Total</td>
                                <td class="px-4 py-3 text-right">R$ {{ number_format($totalLiberadoCentavos / 100, 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right">R$ {{ number_format($totalPreenchidoCentavos / 100, 2, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right @if ($totalLiberadoCentavos - $totalPreenchidoCentavos < 0) text-red-600 @else text-gray-800 @endif">
                                    R$ {{ number_format(($totalLiberadoCentavos - $totalPreenchidoCentavos) / 100, 2, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100">
                <h4 class="font-medium text-gray-900">Valores por fonte</h4>
                <p class="text-xs text-gray-500 mt-1">Fontes de recurso utilizadas no preenchimento, comparadas com o saldo liberado na parametrização.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-gray-600">Fonte</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Liberado</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Preenchido</th>
                            <th class="px-4 py-3 text-right font-medium text-gray-600">Diferença</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($fonteRows as $row)
                            <tr wire:key="fonte-row-{{ $row['fonte_id'] }}">
                                <td class="px-4 py-3 text-gray-900">
                                    <span class="font-medium">{{ $row['codigo'] }}</span>
                                    <span class="text-gray-500">— {{ $row['descricao'] }}</span>
                                    @if ($row['liberado_centavos'] === 0 && $row['preenchido_centavos'] > 0)
                                        <span class="ml-2 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-red-50 text-red-700 border border-red-200">
                                            sem saldo liberado
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right text-gray-800">
                                    R$ {{ number_format($row['liberado_centavos'] / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right text-gray-800">
                                    R$ {{ number_format($row['preenchido_centavos'] / 100, 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right font-medium @if ($row['diferenca_centavos'] < 0) text-red-600 @elseif ($row['diferenca_centavos'] > 0) text-amber-700 @else text-gray-600 @endif">
                                    R$ {{ number_format($row['diferenca_centavos'] / 100, 2, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                    Nenhuma fonte utilizada até o momento.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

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
            <button type="button" wire:click="enviar" wire:loading.attr="disabled"
                @disabled(! $botaoHabilitado)
                @if ($confirmReenvio) wire:confirm="{{ $confirmReenvio }}" @endif
                title="{{ ! $preenchimentoCompleto ? 'Preencha todas as ações de todas as subunidades antes de enviar.' : '' }}"
                class="inline-flex items-center px-6 py-3 {{ $jaEnviado ? 'bg-blue-600 hover:bg-blue-700' : 'bg-brand-primary hover:bg-brand-primary-dark' }} border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest disabled:opacity-50 disabled:cursor-not-allowed">
                <span wire:loading.remove wire:target="enviar">{{ $textoBotao }}</span>
                <span wire:loading wire:target="enviar">{{ $textoLoading }}</span>
            </button>
        </div>
    @endif
</div>
