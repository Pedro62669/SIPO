{{--
    Botão que pede confirmação via modal interno (não usa o diálogo nativo do
    navegador). Ao clicar, abre o <x-confirmacao-modal>; só executa a ação se o
    usuário confirmar.

    - mensagem: texto exibido no modal.
    - acao: chamada Livewire SEM o "$wire." (ex.: "excluir(1)" vira $wire.excluir(1)).
    - variante: 'perigo' (vermelho, padrão) ou 'primario' (azul, ações não destrutivas).

    Demais atributos (class, wire:loading, etc.) são repassados ao <button>.
--}}
@props(['mensagem', 'acao', 'variante' => 'perigo'])
<button
    type="button"
    {{ $attributes }}
    x-on:click="$dispatch('confirmar', { mensagem: @js($mensagem), acao: () => $wire.{{ $acao }}, variante: @js($variante) })"
>
    {{ $slot }}
</button>
