<?php

namespace App\Services;

use App\Models\DespesaImportada;
use App\Models\FonteRecurso;
use App\Models\LoaPreenchimento;
use App\Models\Natureza;
use App\Models\Orcamento;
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
     * Saldo de uma fonte no orçamento: receita prevista − o que já foi alocado
     * (preenchido) na LOA para a fonte, somando TODA a fonte (todas as naturezas)
     * — mesma definição de `saldo_receita` usada na tela de cortes do admin.
     *
     * @return array{fonte: FonteRecurso, receita_centavos: int, alocado_centavos: int, saldo_centavos: int}|null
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
        $alocado = (int) LoaPreenchimento::query()
            ->where('orcamento_id', $orcamentoId)
            ->where('fonte_id', $fonte->id)
            ->sum('valor') * 100;

        return [
            'fonte' => $fonte,
            'receita_centavos' => $receita,
            'alocado_centavos' => $alocado,
            'saldo_centavos' => $receita - $alocado,
        ];
    }

    public static function formatarReais(int $centavos): string
    {
        return number_format($centavos / 100, 2, ',', '.');
    }
}
