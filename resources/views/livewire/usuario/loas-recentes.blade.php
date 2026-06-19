<div>
    <x-flash-messages />

    <p class="text-sm text-gray-500 mb-4">
        LOAs criadas e preenchidas no sistema para a sua secretaria. Clique em <strong>Abrir</strong> para preencher
        (quando o prazo estiver vigente) ou consultar os valores lançados.
    </p>

    @if ($orcamentos->isEmpty())
        <p class="text-sm text-gray-500">Nenhuma LOA recente disponível para a sua secretaria.</p>
    @else
        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left font-medium text-gray-600">Ano</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-600">Tipo</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-600">Status</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-600">Prazo</th>
                        <th class="px-4 py-2 text-right font-medium text-gray-600">Total liberado</th>
                        <th class="px-4 py-2 text-right font-medium text-gray-600">Total preenchido</th>
                        <th class="px-4 py-2 text-right font-medium text-gray-600 w-24">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @foreach ($orcamentos as $orcamento)
                        @php
                            $liberadoCent = (int) ($liberadoPorOrcamento[$orcamento->id] ?? 0);
                            $preenchidoCent = (int) ($preenchidoPorOrcamento[$orcamento->id] ?? 0) * 100;
                            $prazo = $orcamento->prazoFinalParaUnidade($unidadeId);
                        @endphp
                        <tr wire:key="loa-recente-{{ $orcamento->id }}">
                            <td class="px-4 py-2 font-medium text-gray-900">{{ $orcamento->ano }}</td>
                            <td class="px-4 py-2 text-gray-700">{{ $orcamento->tipo->value }}</td>
                            <td class="px-4 py-2"><x-orcamento-status-badge :orcamento="$orcamento" /></td>
                            <td class="px-4 py-2 text-gray-700">{{ $prazo?->format('d/m/Y') ?? '—' }}</td>
                            <td class="px-4 py-2 text-right whitespace-nowrap text-gray-900">
                                R$ {{ number_format($liberadoCent / 100, 2, ',', '.') }}
                            </td>
                            <td class="px-4 py-2 text-right whitespace-nowrap text-gray-900">
                                R$ {{ number_format($preenchidoCent / 100, 2, ',', '.') }}
                            </td>
                            <td class="px-4 py-2 text-right whitespace-nowrap">
                                <a href="{{ route('usuario.loa.preencher', $orcamento) }}" wire:navigate
                                    class="text-blue-600 hover:text-blue-800 text-xs font-medium mr-3">
                                    Abrir
                                </a>
                                <a href="{{ route('usuario.loas-recentes.imprimir', ['orcamento_id' => $orcamento->id]) }}"
                                    target="_blank"
                                    class="text-gray-600 hover:text-gray-800 text-xs font-medium">
                                    Imprimir
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $orcamentos->links() }}
        </div>
    @endif
</div>
