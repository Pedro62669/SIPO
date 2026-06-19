<?php

namespace App\Services;

use App\Models\DespesaImportada;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Unidade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class LoaHistoricaConsultaService
{
    public function orcamentoHistorico(int $orcamentoId): Orcamento
    {
        return Orcamento::query()
            ->where('is_historico', true)
            ->findOrFail($orcamentoId);
    }

    public function despesasQuery(int $orcamentoId, ?int $unidadeId = null, string $busca = ''): Builder
    {
        $query = DespesaImportada::query()
            ->with(['unidade', 'subunidade', 'programa', 'acao', 'natureza', 'fonte'])
            ->where('orcamento_id', $orcamentoId);

        if ($unidadeId) {
            $query->where('unidade_id', $unidadeId);
        }

        if ($busca !== '') {
            $query->where(function ($q) use ($busca) {
                $q->whereHas('acao', fn ($s) => $s->where('descricao', 'like', "%{$busca}%"))
                    ->orWhereHas('natureza', fn ($s) => $s->where('descricao', 'like', "%{$busca}%"))
                    ->orWhereHas('programa', fn ($s) => $s->where('descricao', 'like', "%{$busca}%"));
            });
        }

        return $query;
    }

    /**
     * @return array{totais: object|null, paramTotais: array<string, int|null>, parametrizacoes: Collection<int, ParametrizacaoSecretaria>}
     */
    public function totaisEParametrizacao(int $orcamentoId, ?int $unidadeId, Builder $despesasQuery): array
    {
        $totais = (clone $despesasQuery)
            ->reorder()
            ->selectRaw(
                'SUM(valor_inicial) as total_inicial, '.
                'SUM(empenhado) as total_empenhado, '.
                'SUM(liquidado) as total_liquidado, '.
                'SUM(dotacao_atualizada) as total_dotacao_atualizada, '.
                'SUM(pago) as total_pago, '.
                'SUM(saldo_dotacao) as total_saldo_dotacao'
            )->first();

        $paramQuery = ParametrizacaoSecretaria::query()
            ->with(['unidade', 'subunidade', 'fonte'])
            ->where('orcamento_id', $orcamentoId);

        if ($unidadeId) {
            $paramQuery->where('unidade_id', $unidadeId);
        }

        $parametrizacoes = $paramQuery
            ->orderBy('unidade_id')
            ->orderBy('subunidade_id')
            ->get();

        $temParametrizacao = $parametrizacoes->isNotEmpty();
        $totalLiberadoParametrizado = (int) $parametrizacoes->sum('valor_liberado');
        $totalLiberado = $temParametrizacao
            ? $totalLiberadoParametrizado
            : (int) ($totais->total_dotacao_atualizada ?? 0);

        $saldoDisponivel = (int) ($totais->total_saldo_dotacao
            ?? (($totais->total_dotacao_atualizada ?? 0) - ($totais->total_empenhado ?? 0)));

        $paramTotais = [
            'total_liberado' => $totalLiberado,
            'saldo_vs_empenhado' => $temParametrizacao
                ? $totalLiberadoParametrizado - (int) ($totais->total_empenhado ?? 0)
                : $saldoDisponivel,
        ];

        return compact('totais', 'paramTotais', 'parametrizacoes');
    }

    public function unidadeFiltrada(?int $unidadeId): ?Unidade
    {
        return $unidadeId ? Unidade::find($unidadeId) : null;
    }

    public static function creditosAdicionaisCentavos(object $despesa): int
    {
        return (int) ($despesa->total_creditos_adicionais
            ?: ($despesa->credito_suplementar + $despesa->credito_especial));
    }

    public static function saldoDotacaoCentavos(object $despesa): int
    {
        return (int) ($despesa->saldo_dotacao ?: ($despesa->valor_inicial - $despesa->empenhado));
    }

    public static function formatarReais(int $centavos): string
    {
        return number_format($centavos / 100, 2, ',', '.');
    }
}
