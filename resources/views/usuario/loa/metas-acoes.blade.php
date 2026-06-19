<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Metas e Ações</h2>
        <x-loa-secao-nav :orcamento-id="request()->route('orcamento')" />
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <livewire:usuario.metas-acoes :orcamento-id="request()->route('orcamento')" />
        </div>
    </div>
</x-app-layout>
