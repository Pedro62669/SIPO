<?php

namespace App\Support;

class ImportacaoDadoValidator
{
    /**
     * Detecta textos que na verdade são valores monetários (ex.: 199.889,88).
     */
    public static function pareceValorMonetario(?string $texto): bool
    {
        if ($texto === null) {
            return false;
        }

        $texto = trim($texto);
        if ($texto === '') {
            return false;
        }

        if (preg_match('/^\d{1,3}(\.\d{3})*,\d{2}$/', $texto)) {
            return true;
        }

        if (preg_match('/^[\d.,]+$/', $texto) && str_contains($texto, ',')) {
            return true;
        }

        return false;
    }

    /**
     * Código de fonte de recurso válido: numérico curto (ex.: 1500), sem formato monetário.
     */
    public static function codigoFonteInvalido(?string $codigo): bool
    {
        if ($codigo === null) {
            return true;
        }

        $codigo = trim($codigo);
        if ($codigo === '') {
            return true;
        }

        if (self::pareceValorMonetario($codigo)) {
            return true;
        }

        if (str_contains($codigo, ',') || str_contains($codigo, '.')) {
            return true;
        }

        if (! preg_match('/^\d{3,10}$/', $codigo)) {
            return true;
        }

        return false;
    }

    public static function fonteRecursoInvalida(?string $codigo, ?string $descricao = null): bool
    {
        if (self::codigoFonteInvalido($codigo)) {
            return true;
        }

        if ($descricao !== null && self::pareceValorMonetario($descricao)) {
            return true;
        }

        return false;
    }
}
