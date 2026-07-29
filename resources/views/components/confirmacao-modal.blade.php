{{--
    Modal de confirmação interno do sistema. Substitui o wire:confirm nativo
    (diálogo do navegador), que podia ser desativado pela opção "impedir que
    esta página crie caixas de diálogo adicionais" — travando todos os botões.

    Uso: um botão dispara o evento `confirmar` com { mensagem, acao, variante },
    onde `acao` é uma função (ex.: () => $wire.excluir(1)). Ver <x-confirmar>.
--}}
<style>[x-cloak]{display:none !important;}</style>
<div
    x-data="{ aberto:false, mensagem:'', acao:null, variante:'perigo' }"
    x-on:confirmar.window="aberto=true; mensagem=$event.detail.mensagem; acao=$event.detail.acao; variante=$event.detail.variante || 'perigo'"
    x-on:keydown.escape.window="aberto=false; acao=null"
    x-show="aberto"
    x-cloak
    class="fixed inset-0 z-[100] flex items-center justify-center p-4"
    role="dialog" aria-modal="true"
>
    <div class="fixed inset-0 bg-gray-900/50" x-on:click="aberto=false; acao=null"></div>
    <div class="relative w-full max-w-md rounded-lg bg-white p-6 shadow-xl"
         x-transition.opacity x-transition.scale.95>
        <div class="flex items-start gap-3">
            <div class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                 :class="variante === 'perigo' ? 'bg-red-100 text-red-600' : 'bg-indigo-100 text-indigo-600'">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-semibold text-gray-900">Confirmar ação</h3>
                <p class="mt-1 text-sm text-gray-600" x-text="mensagem"></p>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" x-on:click="aberto=false; acao=null"
                class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Cancelar
            </button>
            <button type="button"
                x-on:click="const f=acao; aberto=false; acao=null; if (typeof f === 'function') f();"
                class="rounded-md px-4 py-2 text-sm font-medium text-white"
                :class="variante === 'perigo' ? 'bg-red-600 hover:bg-red-700' : 'bg-indigo-600 hover:bg-indigo-700'">
                Confirmar
            </button>
        </div>
    </div>
</div>
