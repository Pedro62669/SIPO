<?php

namespace App\Services;

use App\Models\DespesaImportada;
use App\Models\FonteRecurso;
use App\Models\LoaPreenchimento;
use App\Models\Natureza;
use App\Models\Orcamento;
use App\Models\Subunidade;
use App\Models\Unidade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Consultas do painel do setor de Obras: obras de TODAS as secretarias,
 * restritas às naturezas de obras/instalações e aquisição de imóveis.
 *
 * Duas bases: a LOA em elaboração (LoaPreenchimento) e as LOAs históricas
 * já importadas (DespesaImportada).
 */
class ObrasConsultaService
{
    public const FONTE_OBRAS_CODIGO = '1708';

    public const PERCENTUAL_OBRAS = 85;

    public const PERCENTUAL_DESENVOLVIMENTO = 15;

    public const UNIDADE_DESENVOLVIMENTO_CODIGO = 17;

    public const SUBUNIDADE_DESENVOLVIMENTO_CODIGO = 1;

    /**
     * Naturezas consideradas "obras" para este painel.
     *
     * @var list<string>
     */
    public const CODIGOS_OBRAS = [
        '4.4.90.51.00.00.00', // Obras e instalações
        '4.4.90.51.02.00.00', // Obras e instalações
        '4.4.90.61.00.00.00', // Aquisição de imóveis
        '4.4.91.51.00.00.00', // Obras e instalações
        '4.4.91.61.00.00.00', // Aquisição de imóveis
    ];

    /** @var array<int, int>|null */
    private ?array $naturezaIdsCache = null;

    /**
     * IDs das naturezas de obras (resolvidos pelo código, robusto entre ambientes).
     *
     * @return array<int, int>
     */
    public function naturezaIds(): array
    {
        return $this->naturezaIdsCache ??= Natureza::whereIn('codigo', self::CODIGOS_OBRAS)
            ->pluck('id')
            ->all();
    }

    /**
     * Orçamentos com LOA em elaboração (abertos), mais recentes primeiro.
     *
     * @return Collection<int, Orcamento>
     */
    public function orcamentosElaboracao(): Collection
    {
        return Orcamento::where('is_historico', false)
            ->orderByDesc('ano')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Orçamentos históricos (importados), mais recentes primeiro.
     *
     * @return Collection<int, Orcamento>
     */
    public function orcamentosHistoricos(): Collection
    {
        return Orcamento::where('is_historico', true)
            ->orderByDesc('ano')
            ->get();
    }

    /**
     * Obras da LOA em elaboração (o que cada secretaria está planejando).
     */
    public function elaboracaoQuery(?int $orcamentoId, ?int $unidadeId, string $busca): Builder
    {
        $query = LoaPreenchimento::query()
            ->with(['unidade', 'subunidade', 'natureza', 'fonte', 'loaAcao.acaoOriginal'])
            ->whereIn('natureza_id', $this->naturezaIds())
            ->when($orcamentoId, fn ($q) => $q->where('orcamento_id', $orcamentoId), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($unidadeId, fn ($q) => $q->where('unidade_id', $unidadeId));

        foreach ($this->termos($busca) as $like) {
            $query->where(function ($q) use ($like) {
                $q->where('detalhamento', 'like', $like)
                    ->orWhereHas('natureza', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('fonte', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('unidade', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('subunidade', fn ($s) => $s->where('descricao', 'like', $like))
                    ->orWhereHas('loaAcao', fn ($s) => $s->where('nome', 'like', $like)
                        ->orWhereHas('acaoOriginal', fn ($a) => $a->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like)));
            });
        }

        return $query;
    }

    /**
     * Obras das LOAs históricas importadas (execução das secretarias).
     */
    public function historicaQuery(?int $orcamentoId, ?int $unidadeId, string $busca): Builder
    {
        $query = DespesaImportada::query()
            ->with(['unidade', 'subunidade', 'programa', 'acao', 'natureza', 'fonte'])
            ->whereIn('natureza_id', $this->naturezaIds())
            ->when($orcamentoId, fn ($q) => $q->where('orcamento_id', $orcamentoId), fn ($q) => $q->whereRaw('1 = 0'))
            ->when($unidadeId, fn ($q) => $q->where('unidade_id', $unidadeId));

        foreach ($this->termos($busca) as $like) {
            $query->where(function ($q) use ($like) {
                $q->where('numero_despesa', 'like', $like)
                    ->orWhereHas('acao', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('natureza', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('programa', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('fonte', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('unidade', fn ($s) => $s->where('descricao', 'like', $like)->orWhere('codigo', 'like', $like))
                    ->orWhereHas('subunidade', fn ($s) => $s->where('descricao', 'like', $like));
            });
        }

        return $query;
    }

    /**
     * Secretarias (unidades) que possuem obras na base/orçamento informados.
     *
     * @return Collection<int, Unidade>
     */
    public function unidadesComObras(bool $historico, ?int $orcamentoId): Collection
    {
        if (! $orcamentoId) {
            return new Collection;
        }

        $tabela = $historico ? 'despesas_importadas' : 'loa_preenchimentos';

        return Unidade::whereExists(function ($q) use ($tabela, $orcamentoId) {
            $q->selectRaw('1')
                ->from($tabela)
                ->whereColumn($tabela.'.unidade_id', 'unidades.id')
                ->where($tabela.'.orcamento_id', $orcamentoId)
                ->whereIn($tabela.'.natureza_id', $this->naturezaIds());
        })->orderBy('codigo')->get();
    }

    /**
     * Termos de busca (separados por espaço) já formatados como LIKE.
     *
     * @return list<string>
     */
    private function termos(string $busca): array
    {
        $termos = preg_split('/\s+/', trim($busca), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_map(fn ($t) => '%'.$t.'%', $termos);
    }

    /**
     * Para a fonte 1708, separa a receita em:
     * - 85% para obras/demais alocações;
     * - 15% exclusivos do Fundo Municipal de Desenvolvimento Econômico
     *   (unidade 17, subunidade 1).
     *
     * @return array{
     *   fonte: FonteRecurso,
     *   receita_centavos: int,
     *   limite_obras_centavos: int,
     *   reserva_desenvolvimento_centavos: int,
     *   alocado_obras_centavos: int,
     *   alocado_desenvolvimento_centavos: int,
     *   saldo_obras_centavos: int,
     *   saldo_desenvolvimento_centavos: int,
     *   alocado_centavos: int,
     *   saldo_centavos: int
     * }|null
     */
    public function saldoFonte(int $orcamentoId, string $codigoFonte): ?array
    {
        $fonte = FonteRecurso::where('codigo', $codigoFonte)->first();

        if (! $fonte) {
            return null;
        }

        $receita = app(ReceitaDisponivelService::class)
            ->totalReceitaCentavosPorCodigoFonte($orcamentoId, $codigoFonte);

        // LoaPreenchimento.valor está em REAIS inteiros → converte p/ centavos.
        $queryAlocacoes = LoaPreenchimento::query()
            ->where('orcamento_id', $orcamentoId)
            ->where('fonte_id', $fonte->id);

        $alocadoTotal = (int) (clone $queryAlocacoes)->sum('valor') * 100;
        $destino = $this->destinoDesenvolvimentoEconomico();
        $alocadoDesenvolvimento = $destino
            ? (int) (clone $queryAlocacoes)
                ->where('unidade_id', $destino['unidade_id'])
                ->where('subunidade_id', $destino['subunidade_id'])
                ->sum('valor') * 100
            : 0;
        $alocadoObras = $alocadoTotal - $alocadoDesenvolvimento;

        $limiteObras = intdiv($receita * self::PERCENTUAL_OBRAS, 100);
        // O resíduo de arredondamento permanece na reserva obrigatória.
        $reservaDesenvolvimento = $receita - $limiteObras;

        return [
            'fonte' => $fonte,
            'receita_centavos' => $receita,
            'limite_obras_centavos' => $limiteObras,
            'reserva_desenvolvimento_centavos' => $reservaDesenvolvimento,
            'alocado_obras_centavos' => $alocadoObras,
            'alocado_desenvolvimento_centavos' => $alocadoDesenvolvimento,
            'saldo_obras_centavos' => $limiteObras - $alocadoObras,
            'saldo_desenvolvimento_centavos' => $reservaDesenvolvimento - $alocadoDesenvolvimento,
            // Mantidos para compatibilidade com consumidores existentes.
            'alocado_centavos' => $alocadoTotal,
            'saldo_centavos' => $receita - $alocadoTotal,
        ];
    }

    /**
     * @return array{unidade_id: int, subunidade_id: int}|null
     */
    public function destinoDesenvolvimentoEconomico(): ?array
    {
        $unidade = Unidade::where('codigo', self::UNIDADE_DESENVOLVIMENTO_CODIGO)->first();
        if (! $unidade) {
            return null;
        }

        $subunidade = Subunidade::query()
            ->where('unidade_id', $unidade->id)
            ->where('codigo', self::SUBUNIDADE_DESENVOLVIMENTO_CODIGO)
            ->first();

        return $subunidade
            ? ['unidade_id' => $unidade->id, 'subunidade_id' => $subunidade->id]
            : null;
    }

    public function ehDestinoDesenvolvimentoEconomico(?int $unidadeId, ?int $subunidadeId): bool
    {
        $destino = $this->destinoDesenvolvimentoEconomico();

        return $destino !== null
            && $unidadeId === $destino['unidade_id']
            && $subunidadeId === $destino['subunidade_id'];
    }

    public static function formatarReais(int $centavos): string
    {
        return number_format($centavos / 100, 2, ',', '.');
    }
}
