@props([
    'orcamento',
])

@php
    $prazoExpirado = $orcamento->status === \App\Enums\OrcamentoStatus::Aberto
        && $orcamento->prazo_preenchimento
        && today()->gt($orcamento->prazo_preenchimento);
@endphp

@if ($orcamento->status === \App\Enums\OrcamentoStatus::Rascunho)
    <span {{ $attributes->merge(['class' => 'inline-flex rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-semibold text-yellow-700']) }}>
        Em elaboração
    </span>
@elseif ($orcamento->status === \App\Enums\OrcamentoStatus::Finalizado)
    <span {{ $attributes->merge(['class' => 'inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-700']) }}>
        Finalizado
    </span>
@elseif ($prazoExpirado)
    <span {{ $attributes->merge(['class' => 'inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700']) }}>
        Prazo expirado
    </span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-700']) }}>
        Aberto
    </span>
@endif
