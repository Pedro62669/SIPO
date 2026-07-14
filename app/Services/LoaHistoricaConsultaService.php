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

        // Busca refinada: cada termo (separado por espaço) precisa casar em algum
        // campo (código, descrição ou nº da ficha); vários termos combinam por E.
        foreach (preg_split('/\s+/', trim($busca), -1, PREG_SPLIT_NO_EMPTY) as $termo) {
            $like = '%'.$termo.'%';
            $query->where(function ($q) use ($like) {
                $q->where('numero_despesa', 'like', $like)
                    ->orWhereHas('acao', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('natureza', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('programa', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('fonte', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('unidade', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('subunidade', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like));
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

    public static function totalPagoCentavos(object $despesa): int
    {
        return (int) ($despesa->total_pago ?: $despesa->pago);
    }

    public static function saldoALiquidarCentavos(object $despesa): int
    {
        return (int) ($despesa->saldo_a_liquidar ?: ($despesa->empenhado - $despesa->liquidado));
    }

    public static function formatarReais(int $centavos): string
    {
        return number_format($centavos / 100, 2, ',', '.');
    }
}
