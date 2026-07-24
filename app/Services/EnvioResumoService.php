<?php

namespace App\Services;

use App\Enums\ParametrizacaoClassificacao;
use App\Models\FonteRecurso;
use App\Models\LoaPreenchimento;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Subunidade;
use Illuminate\Support\Collection;

/**
 * Resumo dos valores de uma unidade num orçamento: liberado (parametrização)
 * x preenchido (LoaPreenchimento), com o detalhamento por fundo/subunidade.
 *
 * Compartilhado entre a tela de envio (Livewire) e a tela de impressão.
 */
class EnvioResumoService
{
    public function __construct(
        private NaturezaClassificacaoService $naturezas
    ) {}

    /** @var array<string, bool> Cache de existência de parametrização por fonte/classificação. */
    private array $existeParamCache = [];

    /**
     * Classificação de uma linha de preenchimento. Prioriza a natureza escolhida;
     * cai na parametrização como fallback (fontes com mais de uma classificação).
     *
     * Quando a fonte é parametrizada como 'geral' (coringa) e não há parametrização
     * específica da classificação da natureza, o valor pertence ao balde 'geral' —
     * a mesma regra usada no preenchimento da LOA. Assim o preenchido cai na mesma
     * classificação onde está o liberado e a diferença não fica negativa.
     */
    public function classificacaoDaLinha(LoaPreenchimento $line): string
    {
        $slug = $this->naturezas->classificacaoSlug($line->natureza);
        if ($slug !== null) {
            $geral = ParametrizacaoClassificacao::Geral->value;
            if ($slug !== $geral
                && ! $this->existeParametrizacao($line, $slug)
                && $this->existeParametrizacao($line, $geral)) {
                return $geral;
            }

            return $slug;
        }

        $param = ParametrizacaoSecretaria::query()
            ->where('orcamento_id', $line->orcamento_id)
            ->where('unidade_id', $line->unidade_id)
            ->where('fonte_id', $line->fonte_id)
            ->where(function ($q) use ($line) {
                $q->whereNull('subunidade_id')
                    ->orWhere('subunidade_id', $line->subunidade_id);
            })
            ->orderByRaw('CASE WHEN subunidade_id IS NOT NULL THEN 0 ELSE 1 END')
            ->first();

        if ($param) {
            return $param->classificacao->value;
        }

        $raw = $line->natureza?->classificacao;
        if (is_string($raw) && ($enum = ParametrizacaoClassificacao::tryFrom($raw))) {
            return $enum->value;
        }

        return 'outros';
    }

    /**
     * Existe parametrização para a fonte/classificação da linha, respeitando a
     * precedência da subunidade (específica > geral-null)? Resultados memoizados.
     */
    private function existeParametrizacao(LoaPreenchimento $line, string $classificacao): bool
    {
        $chave = "{$line->orcamento_id}:{$line->unidade_id}:{$line->fonte_id}:".($line->subunidade_id ?? 0).":{$classificacao}";
        if (array_key_exists($chave, $this->existeParamCache)) {
            return $this->existeParamCache[$chave];
        }

        $base = ParametrizacaoSecretaria::where('orcamento_id', $line->orcamento_id)
            ->where('unidade_id', $line->unidade_id)
            ->where('fonte_id', $line->fonte_id)
            ->where('classificacao', $classificacao);

        if ($line->subunidade_id && (clone $base)->where('subunidade_id', $line->subunidade_id)->exists()) {
            return $this->existeParamCache[$chave] = true;
        }

        return $this->existeParamCache[$chave] = (clone $base)->whereNull('subunidade_id')->exists();
    }

    /**
     * Liberado e preenchido agrupados por subunidade (fundo), cada um com o
     * detalhamento por classificação/fonte. Subunidade nula cai no balde
     * "Geral da secretaria".
     *
     * @return Collection<int, array{
     *     subunidade_id: int|null, label: string, is_fundo: bool,
     *     liberado_centavos: int, preenchido_centavos: int, diferenca_centavos: int,
     *     detalhes: Collection<int, array<string, mixed>>
     * }>
     */
    public function valoresPorFundo(int $orcamentoId, int $unidadeId): Collection
    {
        $unidadeTemOrcamentoLivre = Subunidade::where('unidade_id', $unidadeId)->count() > 1;
        $params = ParametrizacaoSecretaria::where('orcamento_id', $orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->get();

        $preenchimentos = LoaPreenchimento::where('orcamento_id', $orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->with(['natureza', 'fonte', 'subunidade'])
            ->get();

        $allFonteIds = $params->pluck('fonte_id')
            ->merge($preenchimentos->pluck('fonte_id'))
            ->filter()->unique();
        $fontes = FonteRecurso::whereIn('id', $allFonteIds)->get()->keyBy('id');

        $liberado = [];
        $preenchido = [];
        $detalhe = [];

        foreach ($params as $p) {
            $key = $p->subunidade_id ?? 0;
            $chaveFonte = $p->classificacao->value.'|'.$p->fonte_id;
            $liberado[$key] = ($liberado[$key] ?? 0) + (int) $p->valor_liberado;
            $detalhe[$key][$chaveFonte]['lib'] = ($detalhe[$key][$chaveFonte]['lib'] ?? 0) + (int) $p->valor_liberado;
        }

        foreach ($preenchimentos as $line) {
            $key = $line->subunidade_id ?? 0;
            $chaveFonte = $this->classificacaoDaLinha($line).'|'.$line->fonte_id;
            $valor = (int) $line->valor * 100;
            $preenchido[$key] = ($preenchido[$key] ?? 0) + $valor;
            $detalhe[$key][$chaveFonte]['pre'] = ($detalhe[$key][$chaveFonte]['pre'] ?? 0) + $valor;
        }

        $keys = collect(array_keys($liberado + $preenchido))->unique()->values();
        $subunidades = Subunidade::whereIn('id', $keys->filter())->get()->keyBy('id');

        return $keys->map(function ($key) use ($liberado, $preenchido, $detalhe, $subunidades, $fontes, $unidadeTemOrcamentoLivre) {
            $sub = $key ? $subunidades->get($key) : null;
            $lib = (int) ($liberado[$key] ?? 0);
            $pre = (int) ($preenchido[$key] ?? 0);

            $detalhes = collect($detalhe[$key] ?? [])
                ->map(function ($vals, $chaveFonte) use ($fontes) {
                    [$cls, $fonteId] = explode('|', $chaveFonte, 2);
                    $fonte = $fontes->get((int) $fonteId);
                    $fLib = (int) ($vals['lib'] ?? 0);
                    $fPre = (int) ($vals['pre'] ?? 0);

                    return [
                        'classificacao' => $cls,
                        'fonte_codigo' => $fonte?->codigo ?? '—',
                        'fonte_descricao' => $fonte?->descricao ?? 'Fonte não encontrada',
                        'liberado_centavos' => $fLib,
                        'preenchido_centavos' => $fPre,
                        'diferenca_centavos' => $fLib - $fPre,
                    ];
                })
                ->sortBy(fn ($d) => $d['classificacao'].'|'.$d['fonte_codigo'])
                ->values();

            return [
                'subunidade_id' => $key ?: null,
                'label' => $sub?->rotulo
                    ?? ($unidadeTemOrcamentoLivre ? 'ORÇAMENTO LIVRE (compartilhado)' : 'Geral da secretaria'),
                'is_fundo' => (bool) $sub?->is_fundo,
                'liberado_centavos' => $lib,
                'preenchido_centavos' => $pre,
                'diferenca_centavos' => $lib - $pre,
                'detalhes' => $detalhes,
            ];
        })
            ->sortBy(fn ($r) => ($r['subunidade_id'] === null ? '1' : '0').'_'.$r['label'])
            ->values();
    }
}
