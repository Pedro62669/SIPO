@props(['orcamentoId'])

@php
    $tabs = [
        ['route' => 'admin.orcamento.receitas',       'label' => 'Receitas'],
        ['route' => 'admin.orcamento.parametrizacao', 'label' => 'Parametrização'],
        ['route' => 'admin.orcamento.cortes',         'label' => 'Cortes'],
    ];
@endphp

<div class="mt-3 flex flex-wrap items-end justify-between gap-y-1 border-b border-gray-200">
    <nav class="-mb-px flex flex-wrap gap-x-6" aria-label="Seções do orçamento">
        @foreach ($tabs as $tab)
            @php $ativo = request()->routeIs($tab['route']); @endphp
            <a href="{{ route($tab['route'], $orcamentoId) }}" wire:navigate
                @class([
                    'whitespace-nowrap py-2 px-1 border-b-2 text-sm font-medium transition',
                    'border-brand-primary text-gray-900' => $ativo,
                    'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' => ! $ativo,
                ])>
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>
    <a href="{{ route('admin.loas-recentes') }}" wire:navigate
        class="pb-2 text-xs font-medium text-gray-500 hover:text-gray-700 whitespace-nowrap">
        &larr; LOAs Recentes
    </a>
</div>
