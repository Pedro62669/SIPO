<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subunidade extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_fundo' => 'boolean',
        ];
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    /**
     * Fundos ganham login próprio (username) e preenchem só a sua parte da LOA.
     * Subunidades não-fundo (sede / departamentos) ficam sob o principal.
     */
    public function ehFundo(): bool
    {
        return (bool) $this->is_fundo;
    }

    /**
     * Subunidade "0" é um placeholder criado na importação para unidades sem
     * subdivisão real (descrição automática "Subunidade 0"). Visualmente ela
     * representa a própria secretaria.
     */
    public function ehPlaceholder(): bool
    {
        return (string) $this->codigo === '0';
    }

    /**
     * Rótulo de exibição: nome da secretaria quando é placeholder, senão
     * "código — descrição". Use em telas/dropdowns no lugar de codigo/descricao.
     */
    protected function rotulo(): Attribute
    {
        return Attribute::get(function () {
            $codigo = (string) $this->codigo;

            // Placeholder: mantém o código "0" mas usa o nome da secretaria
            // no lugar da descrição automática "Subunidade 0".
            $nome = $this->ehPlaceholder()
                ? ($this->unidade?->descricao ?: ($this->descricao ?: 'Subunidade'))
                : $this->descricao;

            return trim(($codigo !== '' ? $codigo.' — ' : '').$nome);
        });
    }
}
