<?php

namespace App\Livewire\Concerns;

use App\Models\Orcamento;
use Illuminate\Support\Carbon;

/**
 * Concern para componentes Livewire que escrevem em uma LOA.
 *
 * Espera que o componente tenha a propriedade pública `int $orcamentoId`.
 * Centraliza a regra "depois do prazo é só consulta" para que todas as
 * rotinas do usuário sigam o mesmo padrão.
 */
trait EnforceLoaEditavel
{
    public function podeEditarLoa(): bool
    {
        $orcamento = Orcamento::find($this->orcamentoId ?? null);
        if (! $orcamento) {
            return false;
        }

        return $orcamento->podeEditarPorUnidade(auth()->user()->unidade_id);
    }

    public function prazoFinalLoa(): ?Carbon
    {
        return Orcamento::find($this->orcamentoId ?? null)
            ?->prazoFinalParaUnidade(auth()->user()->unidade_id);
    }

    /**
     * Retorna true e dispara flash de erro quando o usuário tenta escrever
     * fora do prazo. Use no início de cada método que altera dados:
     *
     *     if ($this->bloquearSeForaDoPrazo()) {
     *         return;
     *     }
     */
    protected function bloquearSeForaDoPrazo(): bool
    {
        if ($this->podeEditarLoa()) {
            return false;
        }

        session()->flash('error', 'Prazo de preenchimento encerrado. A LOA está em modo somente consulta.');

        return true;
    }
}
