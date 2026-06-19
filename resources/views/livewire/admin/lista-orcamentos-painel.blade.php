<div>
    <x-flash-messages />


    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-medium text-gray-900">Orçamentos Criados</h3>
        <a href="{{ route('admin.orcamento.novo') }}" class="text-sm font-medium text-blue-600 hover:text-blue-800">
            Criar novo
        </a>
    </div>

    @if ($orcamentos->isEmpty())
        <p class="text-sm text-gray-500">Nenhum orçamento criado até o momento.</p>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Ano</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Tipo</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Status</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Prazo</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Criado em</th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-600">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @foreach ($orcamentos as $orcamento)
                        @php
                            $podeEncerrar = $orcamento->podeEncerrar();
                            $pendentes = $orcamento->status === \App\Enums\OrcamentoStatus::Aberto
                                ? $orcamento->unidadesPendentesEnvioIds()->count()
                                : 0;
                            $totEnvolvidas = $orcamento->status === \App\Enums\OrcamentoStatus::Aberto
                                ? $orcamento->unidadesEnvolvidasIds()->count()
                                : 0;
                        @endphp
                        <tr wire:key="orcamento-{{ $orcamento->id }}">
                            <td class="px-4 py-3 text-gray-900 font-medium">{{ $orcamento->ano }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $orcamento->tipo->value }}</td>
                            <td class="px-4 py-3">
                                <x-orcamento-status-badge :orcamento="$orcamento" />
                                @if ($orcamento->status === \App\Enums\OrcamentoStatus::Aberto && $totEnvolvidas > 0)
                                    <span class="block text-[11px] text-gray-500 mt-1">
                                        {{ $totEnvolvidas - $pendentes }}/{{ $totEnvolvidas }} secretarias enviaram
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-700">{{ $orcamento->prazo_preenchimento?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $orcamento->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a href="{{ route('admin.orcamento.receitas', ['orcamento' => $orcamento->id]) }}"
                                        wire:navigate
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-emerald-50 text-emerald-700 text-xs font-medium ring-1 ring-inset ring-emerald-200 hover:bg-emerald-100 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        Receitas
                                    </a>

                                    <a href="{{ route('admin.orcamento.parametrizacao', ['orcamento' => $orcamento->id]) }}"
                                        wire:navigate
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-blue-50 text-blue-700 text-xs font-medium ring-1 ring-inset ring-blue-200 hover:bg-blue-100 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        Parametrização
                                    </a>

                                    <a href="{{ route('admin.orcamento.cortes', ['orcamento' => $orcamento->id]) }}"
                                        wire:navigate
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-indigo-50 text-indigo-700 text-xs font-medium ring-1 ring-inset ring-indigo-200 hover:bg-indigo-100 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879M12 12L9.121 9.121m0 5.758a3 3 0 10-4.243-4.243 3 3 0 004.243 4.243zm0-5.758a3 3 0 10-4.243-4.243 3 3 0 004.243 4.243z" />
                                        </svg>
                                        Cortes
                                    </a>

                                    @if ($orcamento->status === \App\Enums\OrcamentoStatus::Aberto)
                                        <button type="button"
                                            wire:click="encerrar({{ $orcamento->id }})"
                                            wire:confirm="Encerrar o orçamento {{ $orcamento->tipo->value }} {{ $orcamento->ano }}? Após o encerramento, nenhuma secretaria poderá editar ou enviar dados."
                                            @disabled(!$podeEncerrar)
                                            @class([
                                                'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium ring-1 ring-inset transition',
                                                'bg-emerald-50 text-emerald-700 ring-emerald-200 hover:bg-emerald-100' => $podeEncerrar,
                                                'bg-gray-50 text-gray-400 ring-gray-200 cursor-not-allowed' => !$podeEncerrar,
                                            ])
                                            @if (!$podeEncerrar)
                                                title="Disponível quando todas as secretarias envolvidas enviarem pelo menos uma vez OU o prazo expirar."
                                            @endif>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            Encerrar
                                        </button>
                                    @endif

                                    <button type="button"
                                        wire:click="excluir({{ $orcamento->id }})"
                                        wire:confirm="Excluir definitivamente o orçamento {{ $orcamento->tipo->value }} {{ $orcamento->ano }}? Receitas, despesas importadas, LOA, parametrizações e demais dados vinculados serão removidos."
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-red-50 text-red-700 text-xs font-medium ring-1 ring-inset ring-red-200 hover:bg-red-100 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M1 7h22M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3" />
                                        </svg>
                                        Excluir
                                    </button>
                                </div>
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
