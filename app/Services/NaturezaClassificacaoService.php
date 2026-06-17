<?php

namespace App\Services;

use App\Enums\ParametrizacaoClassificacao;
use App\Models\Natureza;

class NaturezaClassificacaoService
{
    /**
     * Códigos de natureza (prefixo) tratados como Terceirização,
     * mesmo pertencendo ao grupo de custeio (3.3).
     *
     * @var list<string>
     */
    private const CODIGOS_TERCEIRIZACAO = [
        '3.3.90.34',
        '3.3.90.37',
        '3.3.93.39',
    ];

    /**
     * Resolve o slug de classificação a partir do código da natureza.
     * Retorna null quando não há vínculo possível ('outros' / sem vínculo).
     */
    public function classificacaoSlug(?Natureza $natureza): ?string
    {
        $codigo = $natureza?->codigo;

        if (! is_string($codigo) || $codigo === '') {
            return null;
        }

        $codigo = trim($codigo);

        foreach (self::CODIGOS_TERCEIRIZACAO as $prefixo) {
            if (str_starts_with($codigo, $prefixo)) {
                return ParametrizacaoClassificacao::Terceirizacao->value;
            }
        }

        return match (true) {
            str_starts_with($codigo, '3.1.') => ParametrizacaoClassificacao::Pessoal->value,
            str_starts_with($codigo, '3.2.') => ParametrizacaoClassificacao::JurosEncargos->value,
            str_starts_with($codigo, '3.3.') => ParametrizacaoClassificacao::Custeio->value,
            str_starts_with($codigo, '4.4.') => ParametrizacaoClassificacao::Investimento->value,
            str_starts_with($codigo, '4.5.') => ParametrizacaoClassificacao::InversoesFinanceiras->value,
            str_starts_with($codigo, '4.6.') => ParametrizacaoClassificacao::AmortizacaoDivida->value,
            str_starts_with($codigo, '9.9.') => ParametrizacaoClassificacao::ReservaContingencia->value,
            default => null,
        };
    }

    /**
     * @return \Illuminate\Support\Collection<int, Natureza>
     */
    public function naturezasPorClassificacao(string $classificacaoSlug): \Illuminate\Support\Collection
    {
        return Natureza::query()
            ->orderBy('codigo')
            ->get()
            ->filter(fn (Natureza $n) => $this->classificacaoSlug($n) === $classificacaoSlug)
            ->values();
    }
}
