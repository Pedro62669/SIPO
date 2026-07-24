<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Parametrização do Orçamento</h2>
        <x-orcamento-secao-nav :orcamento-id="$orcamentoId" />
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <livewire:admin.parametrizacao
                :orcamento-id="$orcamentoId"
                :key="'parametrizacao-'.$orcamentoId.'-v3'"
            />
        </div>
    </div>
</x-app-layout>
