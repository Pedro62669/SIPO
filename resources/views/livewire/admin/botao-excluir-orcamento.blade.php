<div class="inline-block">
    <x-confirmar
        acao="excluir()"
        mensagem="Excluir definitivamente o orçamento {{ $tipo }} {{ $ano }}? Todos os dados vinculados serão removidos."
        class="text-red-600 hover:text-red-800 font-medium text-sm"
    >
        Excluir
    </x-confirmar>
</div>
