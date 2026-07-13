<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;

class DespesaImport implements ToCollection
{
    public Collection $importedRows;

    public function __construct(
        private int $orcamentoId
    ) {
        $this->importedRows = collect();
    }

    public function collection(Collection $rows): void
    {
        $headerIdx = null;
        $headerVals = [];

        foreach ($rows as $idx => $row) {
            $vals = $row->map(fn ($v) => $this->normalizeHeader((string) ($v ?? '')))->toArray();
            // Detecção do cabeçalho por igualdade exata do token (evita casar com
            // linhas de título tipo "RELATÓRIO DE DESPESAS ANO 2026").
            $hasAno = in_array('ano', $vals, true);
            $hasDespesa = in_array('despesa', $vals, true) || in_array('principal', $vals, true);

            if ($hasAno && $hasDespesa) {
                $headerIdx = $idx;
                $headerVals = $vals;
                break;
            }
        }

        if ($headerIdx === null) {
            return;
        }

        // Localiza cada coluna pelo NOME (imune a coluna "desdobrada"/em branco a mais
        // ou a menos, que era o que deslocava tudo no host). A descrição é sempre a
        // coluna imediatamente à direita do respectivo código.
        // "subunidade" contém "unidade": achamos subunidade primeiro e a excluímos da
        // busca por unidade.
        $subunidadeIdx = $this->findColumn($headerVals, ['subunidade', 'sub unidade']);

        $map = [
            'ano' => $this->findColumn($headerVals, ['ano']),
            'despesa' => $this->findColumn($headerVals, ['despesa', 'principal']),
            'natureza' => $this->findColumn($headerVals, ['natureza']),
            'fonte' => $this->findColumn($headerVals, ['fonte']),
            'unidade' => $this->findColumn($headerVals, ['unidade orcamentaria', 'unidade', 'orgao'], excludeNeedles: ['subunidade', 'sub unidade']),
            'subunidade' => $subunidadeIdx,
            'programa' => $this->findColumn($headerVals, ['programa']),
            'acao' => $this->findColumn($headerVals, ['acao']),
        ];

        // Fallback posicional (layout histórico) para qualquer âncora não encontrada
        // pelo nome — nunca ficamos piores que a versão antiga.
        $offset = in_array('desdobrada', $headerVals, true) ? 1 : 0;
        $posicional = [
            'ano' => 0,
            'despesa' => 1,
            'natureza' => 2 + $offset,
            'fonte' => 3 + $offset,
            'unidade' => 4 + $offset,
            'subunidade' => 6 + $offset,
            'programa' => 8 + $offset,
            'acao' => 10 + $offset,
        ];
        foreach ($map as $chave => $indice) {
            if ($indice === null) {
                $map[$chave] = $posicional[$chave];
            }
        }

        foreach ($rows as $idx => $row) {
            if ($idx <= $headerIdx) {
                continue;
            }
            $v = $row->toArray();

            $ano = $v[$map['ano']] ?? null;
            if (! $ano || ! is_numeric($ano)) {
                continue;
            }

            $this->importedRows->push([
                'orcamento_id' => $this->orcamentoId,
                'ano' => (int) $ano,
                'numero_despesa' => (int) ($v[$map['despesa']] ?? 0),
                'natureza_codigo' => trim((string) ($v[$map['natureza']] ?? '')),
                'fonte_codigo' => trim((string) ($v[$map['fonte']] ?? '')),
                'unidade_codigo' => (int) ($v[$map['unidade']] ?? 0),
                'unidade_descricao' => trim((string) ($v[$map['unidade'] + 1] ?? '')),
                'subunidade_codigo' => (int) ($v[$map['subunidade']] ?? 0),
                'subunidade_descricao' => trim((string) ($v[$map['subunidade'] + 1] ?? '')),
                'programa_codigo' => (int) ($v[$map['programa']] ?? 0),
                'programa_descricao' => trim((string) ($v[$map['programa'] + 1] ?? '')),
                'acao_codigo' => (int) ($v[$map['acao']] ?? 0),
                'acao_descricao' => trim((string) ($v[$map['acao'] + 1] ?? '')),
            ]);
        }
    }

    /**
     * Índice da primeira coluna cujo cabeçalho normalizado contém um dos termos,
     * ignorando cabeçalhos que contenham qualquer termo de exclusão.
     *
     * @param  array<int, string>  $headers
     * @param  list<string>  $needles
     * @param  list<string>  $excludeNeedles
     */
    private function findColumn(array $headers, array $needles, array $excludeNeedles = []): ?int
    {
        foreach ($headers as $i => $header) {
            if ($header === '') {
                continue;
            }

            foreach ($excludeNeedles as $exclude) {
                if (str_contains($header, $this->normalizeHeader($exclude))) {
                    continue 2;
                }
            }

            foreach ($needles as $needle) {
                if (str_contains($header, $this->normalizeHeader($needle))) {
                    return $i;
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
}
