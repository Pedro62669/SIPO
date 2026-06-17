<?php

namespace App\Services;

use App\Enums\ParametrizacaoClassificacao;
use App\Models\DespesaImportada;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use Illuminate\Database\Eloquent\Builder;

class ExercicioAnteriorService
{
    public function orcamentoReferenciaAnterior(Orcamento $orcamento): ?Orcamento
    {
        return $this->orcamentosReferenciaAnteriores($orcamento)->first();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Orcamento>
     */
    public function orcamentosReferenciaAnteriores(Orcamento $orcamento)
    {
        return Orcamento::query()
            ->where('tipo', $orcamento->tipo)
            ->where('ano', '<', $orcamento->ano)
            ->orderByDesc('ano')
            ->get();
    }

    /**
     * @return array{valor_centavos: int, ano_referencia: ?int, origem: ?string}
     */
    public function buscar(
        Orcamento $orcamento,
        int $unidadeId,
        ?int $subunidadeId,
        int $fonteId,
        string $classificacao
    ): array {
        $referencias = $this->orcamentosReferenciaAnteriores($orcamento);

        if ($referencias->isEmpty()) {
            return ['valor_centavos' => 0, 'ano_referencia' => null, 'origem' => null];
        }

        foreach ($referencias as $referencia) {
            $parametrizacao = $this->buscarParametrizacaoComFallbackSubunidade(
                $referencia->id,
                $unidadeId,
                $subunidadeId,
                $fonteId,
                $classificacao
            );

            if ($parametrizacao && (int) $parametrizacao->valor_liberado > 0) {
                return [
                    'valor_centavos' => (int) $parametrizacao->valor_liberado,
                    'ano_referencia' => $referencia->ano,
                    'origem' => 'parametrizacao',
                ];
            }

            if ($referencia->is_historico) {
                $valorDespesas = $this->somarDespesas(
                    $referencia->id,
                    $unidadeId,
                    $subunidadeId,
                    $fonteId,
                    $classificacao
                );

                if ($valorDespesas > 0) {
                    return [
                        'valor_centavos' => $valorDespesas,
                        'ano_referencia' => $referencia->ano,
                        'origem' => 'despesas',
                    ];
                }
            }
        }

        return [
            'valor_centavos' => 0,
            'ano_referencia' => $referencias->first()->ano,
            'origem' => null,
        ];
    }

    private function somarDespesas(
        int $orcamentoId,
        int $unidadeId,
        ?int $subunidadeId,
        int $fonteId,
        string $classificacao
    ): int {
        $query = DespesaImportada::query()
            ->where('orcamento_id', $orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('fonte_id', $fonteId);

        if ($subunidadeId) {
            $query->where('subunidade_id', $subunidadeId);
        }

        if ($classificacao !== ParametrizacaoClassificacao::Geral->value) {
            $query->whereHas('natureza', fn (Builder $q) => $this->aplicarFiltroNatureza($q, $classificacao));
        }

        return (int) $query->selectRaw(
            'COALESCE(SUM(COALESCE(dotacao_atualizada, valor_inicial, 0)), 0) as total'
        )->value('total');
    }

    private function aplicarFiltroNatureza(Builder $query, string $classificacao): void
    {
        $terceirizacao = ['3.3.90.34%', '3.3.90.37%', '3.3.93.39%'];

        match ($classificacao) {
            ParametrizacaoClassificacao::Pessoal->value => $query->where('codigo', 'like', '3.1.%'),
            ParametrizacaoClassificacao::JurosEncargos->value => $query->where('codigo', 'like', '3.2.%'),
            ParametrizacaoClassificacao::Custeio->value => $query->where(function (Builder $q) use ($terceirizacao) {
                $q->where('codigo', 'like', '3.3.%');
                foreach ($terceirizacao as $prefixo) {
                    $q->where('codigo', 'not like', $prefixo);
                }
            }),
            ParametrizacaoClassificacao::Investimento->value => $query->where('codigo', 'like', '4.4.%'),
            ParametrizacaoClassificacao::InversoesFinanceiras->value => $query->where('codigo', 'like', '4.5.%'),
            ParametrizacaoClassificacao::AmortizacaoDivida->value => $query->where('codigo', 'like', '4.6.%'),
            ParametrizacaoClassificacao::ReservaContingencia->value => $query->where('codigo', 'like', '9.9.%'),
            ParametrizacaoClassificacao::Terceirizacao->value => $query->where(function (Builder $q) use ($terceirizacao) {
                foreach ($terceirizacao as $i => $prefixo) {
                    $i === 0
                        ? $q->where('codigo', 'like', $prefixo)
                        : $q->orWhere('codigo', 'like', $prefixo);
                }
            }),
            default => null,
        };
    }

    private function buscarParametrizacaoComFallbackSubunidade(
        int $orcamentoId,
        int $unidadeId,
        ?int $subunidadeId,
        int $fonteId,
        string $classificacao
    ): ?ParametrizacaoSecretaria {
        $parametrizacao = $this->buscarParametrizacao(
            $orcamentoId,
            $unidadeId,
            $subunidadeId,
            $fonteId,
            $classificacao
        );

        if ($parametrizacao || ! $subunidadeId) {
            return $parametrizacao;
        }

        return $this->buscarParametrizacao(
            $orcamentoId,
            $unidadeId,
            null,
            $fonteId,
            $classificacao
        );
    }

    private function buscarParametrizacao(
        int $orcamentoId,
        int $unidadeId,
        ?int $subunidadeId,
        int $fonteId,
        string $classificacao
    ): ?ParametrizacaoSecretaria {
        $query = ParametrizacaoSecretaria::query()
            ->where('orcamento_id', $orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('fonte_id', $fonteId)
            ->where('classificacao', $classificacao);

        if ($subunidadeId) {
            $query->where('subunidade_id', $subunidadeId);
        } else {
            $query->whereNull('subunidade_id');
        }

        return $query->first();
    }
}
