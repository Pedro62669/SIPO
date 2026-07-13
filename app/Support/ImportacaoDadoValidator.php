<?php

namespace App\Support;

class ImportacaoDadoValidator
{
    /**
     * Detecta textos que na verdade são valores monetários, em qualquer formato
     * que o Excel/PhpSpreadsheet possa devolver:
     *   - brasileiro:   199.889,88 / 1.234,5 / 12,00
     *   - ponto decimal (US / float cru): 70467.51 / 1,234,567.89 / 0.00
     *
     * O host lê algumas células numéricas como float, e o cast para string usa
     * ponto como separador decimal — daí a necessidade de reconhecer os dois lados.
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

        // Formato brasileiro com milhar: 199.889,88
        if (preg_match('/^-?\d{1,3}(\.\d{3})*,\d{1,2}$/', $texto)) {
            return true;
        }

        // Qualquer número só com dígitos/ponto/vírgula que contenha vírgula decimal.
        if (preg_match('/^-?[\d.,]+$/', $texto) && str_contains($texto, ',')) {
            return true;
        }

        // Formato com ponto decimal (US com milhar): 1,234,567.89
        if (preg_match('/^-?\d{1,3}(,\d{3})*\.\d{1,2}$/', $texto)) {
            return true;
        }

        // Float cru / ponto decimal simples: 70467.51 / 70467.5
        if (preg_match('/^-?\d+\.\d{1,2}$/', $texto)) {
            return true;
        }

        return false;
    }

    /**
     * Descrição de unidade/subunidade inválida: quando o texto é na verdade um
     * valor monetário (coluna deslocada) ou puramente numérico (ex.: "1002", "0").
     * Nome de secretaria/subunidade nunca é só número — se for, a planilha veio
     * com colunas trocadas e a linha deve ser rejeitada em vez de virar registro.
     *
     * Vazio NÃO é inválido: a importação usa uma descrição-padrão nesse caso.
     */
    public static function descricaoUnidadeInvalida(?string $descricao): bool
    {
        if ($descricao === null) {
            return false;
        }

        $d = trim($descricao);
        if ($d === '') {
            return false;
        }

        if (self::pareceValorMonetario($d)) {
            return true;
        }

        // Puramente numérico (com ou sem casas decimais): não é nome.
        return (bool) preg_match('/^-?\d+([.,]\d+)?$/', $d);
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
