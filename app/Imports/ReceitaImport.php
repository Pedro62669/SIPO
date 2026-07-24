<?php

namespace App\Imports;

use App\Models\FonteRecurso;
use App\Models\Receita;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ReceitaImport implements SkipsEmptyRows, ToModel, WithHeadingRow
{
    public function __construct(
        private int $orcamentoId
    ) {}

    public function model(array $row): ?Receita
    {
        // Não dependemos da slug exata do cabeçalho (varia entre ambientes /
        // versões do PhpSpreadsheet). Localizamos a coluna pelo nome normalizado.
        $natureza = $this->valorPorCabecalho($row, ['natureza da receita', 'natureza']);
        $descricao = $this->valorPorCabecalho($row, ['descricao']);
        $fonte = $this->valorPorCabecalho($row, ['fonte de recurso', 'fonte']);
        $valor = $this->valorPorCabecalho($row, ['valor']) ?? 0;
        $tipo = $this->valorPorCabecalho($row, ['tipo', 'deducao', 'eh deducao']);

        if (! $natureza) {
            return null;
        }

        $fonteCodigo = trim((string) ($fonte ?? ''));
        if ($fonteCodigo !== '') {
            FonteRecurso::firstOrCreate(
                ['codigo' => $fonteCodigo],
                ['descricao' => 'Fonte '.$fonteCodigo]
            );
        }

        $valorCentavos = $this->parseValorParaCentavos($valor);
        $ehDeducao = $valorCentavos < 0
            || Receita::descricaoIndicaDeducao((string) ($descricao ?? ''))
            || $this->valorIndicaDeducao($tipo);
        $valorCentavos = $ehDeducao ? -abs($valorCentavos) : $valorCentavos;

        return new Receita([
            'orcamento_id' => $this->orcamentoId,
            'natureza_receita' => trim((string) $natureza),
            'descricao' => trim((string) ($descricao ?? '')),
            'fonte_recurso' => $fonteCodigo,
            'valor' => $valorCentavos,
            // Baseline zero faz a tela apresentar a linha inteira como dedução.
            'valor_original' => $ehDeducao ? 0 : null,
            'eh_deducao' => $ehDeducao,
        ]);
    }

    private function valorIndicaDeducao(mixed $valor): bool
    {
        if ($valor === null || $valor === '') {
            return false;
        }

        $normalizado = $this->normalizeHeader((string) $valor);

        return in_array($normalizado, ['1', 'sim', 'true', 'deducao', 'dedutiva'], true)
            || str_contains($normalizado, 'deducao');
    }

    /**
     * Retorna o valor da primeira coluna cujo cabeçalho normalizado contém um dos
     * termos procurados. Torna o import imune a variações de slug entre ambientes
     * (ex.: "Fonte de Recurso", "fonte_de_recurso", "Fonte").
     *
     * @param  array<string, mixed>  $row
     * @param  list<string>  $needles
     */
    private function valorPorCabecalho(array $row, array $needles): mixed
    {
        foreach ($row as $chave => $valor) {
            $cabecalho = $this->normalizeHeader((string) $chave);
            if ($cabecalho === '') {
                continue;
            }

            foreach ($needles as $needle) {
                if (str_contains($cabecalho, $this->normalizeHeader($needle))) {
                    return $valor;
                }
            }
        }

        return null;
    }

    private function normalizeHeader(string $value): string
    {
        return Str::of($value)
            ->lower()
            ->ascii()
            ->replace(['_', '-', '.', ':'], ' ')
            ->squish()
            ->toString();
    }

    /**
     * Converte valor em reais para centavos (mesma base de valor_liberado na parametrização).
     * Strings no formato brasileiro (ex.: 28.000.000,00) são interpretadas pela última vírgula como decimal.
     * Valores numéricos do Excel (float/int) são tratados como reais inteiros ou com decimais nativos.
     */
    private function parseValorParaCentavos(mixed $valor): int
    {
        if ($valor === null || $valor === '') {
            return 0;
        }

        if (is_object($valor)) {
            $valor = method_exists($valor, '__toString') ? (string) $valor : '';
        }

        if (is_string($valor)) {
            return $this->parseBrStringParaCentavos($valor);
        }

        if (is_int($valor)) {
            return $valor * 100;
        }

        if (is_float($valor)) {
            if (is_nan($valor) || is_infinite($valor)) {
                return 0;
            }

            return (int) round($valor * 100);
        }

        if (is_numeric($valor)) {
            return (int) round(((float) $valor) * 100);
        }

        return 0;
    }

    /**
     * Interpreta texto no padrão brasileiro (milhar com ponto, decimais com vírgula).
     * Remove caracteres estranhos (espaços finos, símbolos) que o Excel costuma enviar.
     */
    private function parseBrStringParaCentavos(string $raw): int
    {
        $s = trim($raw);
        if ($s === '' || $s === '-') {
            return 0;
        }

        $neg = str_starts_with($s, '-');
        if ($neg) {
            $s = ltrim(substr($s, 1));
        }

        $s = preg_replace('/^R\$\s*/iu', '', $s);
        // Vírgula unicode (algumas planilhas)
        $s = str_replace(["\xEF\xBC\x8C", "\xe2\x80\x9a"], ',', $s);
        // Remove espaços comuns, NBSP e narrow NBSP (planilhas)
        $s = str_replace(["\xc2\xa0", "\xe2\x80\xaf", ' '], '', $s);
        // Normaliza separadores unicode de milhar
        $s = str_replace(["\xe2\x80\x89", "\xe2\x80\x87"], '', $s);

        if ($s === '') {
            return 0;
        }

        // Última vírgula = separador decimal BR (ex.: 28.000.000,00)
        if (str_contains($s, ',')) {
            $lastComma = strrpos($s, ',');
            $parteInteira = substr($s, 0, $lastComma);
            $parteFrac = substr($s, $lastComma + 1);
            $parteInteira = str_replace('.', '', $parteInteira);
            $parteInteira = preg_replace('/[^\d\-]/', '', $parteInteira);
            $parteFrac = preg_replace('/\D/', '', $parteFrac);
            $parteFrac = substr(str_pad($parteFrac, 2, '0', STR_PAD_RIGHT), 0, 2);

            $reais = (int) $parteInteira;
            $cent = (int) $parteFrac;

            $total = $reais * 100 + $cent;

            return $neg ? -$total : $total;
        }

        // Sem vírgula: apenas milhares com ponto ou número “cru” (ex.: 28000000)
        $s = str_replace('.', '', $s);
        $s = preg_replace('/[^\d\-]/', '', $s);

        $reais = (int) $s;
        $total = $reais * 100;

        return $neg ? -$total : $total;
    }
}
