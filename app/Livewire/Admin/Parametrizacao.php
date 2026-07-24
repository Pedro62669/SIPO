<?php

namespace App\Livewire\Admin;

use App\Enums\OrcamentoStatus;
use App\Enums\ParametrizacaoClassificacao;
use App\Models\FonteRecurso;
use App\Models\FonteUnidadeRestricao;
use App\Models\Orcamento;
use App\Models\OrcamentoPrazo;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Receita;
use App\Models\RegraFonte;
use App\Models\Subunidade;
use App\Models\Unidade;
use App\Services\ExercicioAnteriorService;
use App\Services\FonteVisibilidadeService;
use App\Services\ReceitaDisponivelService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Parametrizacao extends Component
{
    public const ORCAMENTO_LIVRE = 'orcamento_livre';

    public int $orcamentoId;

    public string $activeTab = 'fontes';

    // Regras de fonte
    public string $fonteOrigem = '';

    public string $fonteDestino = '';

    // Restrição de fonte
    public string $restricaoFonteInicio = '';

    public string $restricaoFonteFim = '';

    /** @var array<int, int|string> IDs das secretarias selecionadas (multi-seleção). */
    public array $restricaoUnidadeIds = [];

    public ?int $restricaoSubunidadeId = null;

    // Parametrização da secretaria
    public ?int $paramUnidadeId = null;

    public int|string|null $paramSubunidadeId = null;

    public ?int $paramFonteId = null;

    public string $paramClassificacao = 'custeio';

    public ?float $paramPercentualAnterior = null;

    public int $paramValorExercicioAnteriorCentavos = 0;

    public ?int $paramExercicioAnteriorAnoReferencia = null;

    public ?string $paramExercicioAnteriorOrigem = null;

    public int $paramValorLiberado = 0;

    public ?int $editingParametrizacaoId = null;

    // Prazos
    public ?int $prazoUnidadeId = null;

    public string $prazoEstendido = '';

    // Re-liberação por secretaria (aba Liberar)
    public ?int $reliberarUnidadeId = null;

    public string $reliberarPrazo = '';

    public function mount(int $orcamentoId): void
    {
        $this->orcamentoId = $orcamentoId;
        $this->sincronizarFontesDisponiveis();
    }

    public function updatedRestricaoUnidadeIds(): void
    {
        // A subunidade só faz sentido quando há uma única secretaria selecionada;
        // qualquer mudança na seleção zera a escolha de subunidade.
        $this->restricaoSubunidadeId = null;
    }

    public function selecionarTodasUnidadesRestricao(): void
    {
        $this->restricaoUnidadeIds = Unidade::orderBy('codigo')->pluck('id')->all();
        $this->restricaoSubunidadeId = null;
    }

    public function limparUnidadesRestricao(): void
    {
        $this->restricaoUnidadeIds = [];
        $this->restricaoSubunidadeId = null;
    }

    public function updatedParamUnidadeId(): void
    {
        $this->paramSubunidadeId = null;
        $this->sincronizarExercicioAnterior();
    }

    public function updatedParamSubunidadeId(): void
    {
        $this->sincronizarExercicioAnterior();
    }

    public function updatedParamFonteId(): void
    {
        $this->sincronizarExercicioAnterior();
    }

    public function updatedParamClassificacao(): void
    {
        $this->sincronizarExercicioAnterior();
    }

    public function updatedParamPercentualAnterior(): void
    {
        $this->calcularValorLiberado();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    // --- Regras Fonte ---
    public function addRegraFonte(): void
    {
        $this->validate([
            'fonteOrigem' => 'required|string|max:10',
            'fonteDestino' => 'required|string|max:10',
        ]);

        FonteRecurso::firstOrCreate(
            ['codigo' => $this->fonteOrigem],
            ['descricao' => 'Fonte '.$this->fonteOrigem]
        );

        FonteRecurso::firstOrCreate(
            ['codigo' => $this->fonteDestino],
            ['descricao' => 'Fonte '.$this->fonteDestino]
        );

        RegraFonte::firstOrCreate(
            ['orcamento_id' => $this->orcamentoId, 'fonte_origem' => $this->fonteOrigem],
            ['fonte_destino' => $this->fonteDestino]
        );

        $this->fonteOrigem = '';
        $this->fonteDestino = '';
    }

    public function deleteRegraFonte(int $id): void
    {
        RegraFonte::where('id', $id)->where('orcamento_id', $this->orcamentoId)->delete();
    }

    // --- Restricao Fonte ---
    public function addRestricaoFonte(): void
    {
        // A subunidade só é aplicável quando exatamente uma secretaria é escolhida.
        $umaUnidade = count($this->restricaoUnidadeIds) === 1;

        $rules = [
            'restricaoFonteInicio' => 'required|string|max:10',
            'restricaoFonteFim' => 'required|string|max:10',
            'restricaoUnidadeIds' => 'required|array|min:1',
            'restricaoUnidadeIds.*' => 'integer|exists:unidades,id',
        ];

        if ($umaUnidade) {
            $unidadeId = (int) $this->restricaoUnidadeIds[0];
            $regraSubunidade = Rule::exists('subunidades', 'id')->where('unidade_id', $unidadeId);
            if ($this->unidadeEhProcuradoria($unidadeId)) {
                $regraSubunidade->where('codigo', 0);
            }

            $rules['restricaoSubunidadeId'] = [
                'nullable',
                $regraSubunidade,
            ];
        }

        $this->validate($rules, attributes: [
            'restricaoUnidadeIds' => 'secretaria',
        ]);

        // Com várias secretarias, a restrição vale para todas as subunidades de cada uma.
        $subunidadeId = $umaUnidade ? $this->restricaoSubunidadeId : null;

        foreach ($this->restricaoUnidadeIds as $unidadeId) {
            FonteUnidadeRestricao::firstOrCreate([
                'orcamento_id' => $this->orcamentoId,
                'fonte_recurso_inicio' => $this->restricaoFonteInicio,
                'fonte_recurso_fim' => $this->restricaoFonteFim,
                'unidade_id' => (int) $unidadeId,
                'subunidade_id' => $subunidadeId,
            ]);
        }

        $this->reset(['restricaoFonteInicio', 'restricaoFonteFim', 'restricaoUnidadeIds', 'restricaoSubunidadeId']);
    }

    public function deleteRestricaoFonte(int $id): void
    {
        FonteUnidadeRestricao::where('id', $id)->where('orcamento_id', $this->orcamentoId)->delete();
    }

    // --- Parametrizacao Secretaria ---
    public function addParametrizacao(): void
    {
        $quantidadeSubunidades = $this->paramUnidadeId
            ? $this->subunidadesValidasQuery($this->paramUnidadeId)->count()
            : 0;
        $unidadeTemSubunidades = $quantidadeSubunidades > 0;
        $orcamentoLivre = $this->paramSubunidadeId === self::ORCAMENTO_LIVRE;
        $regraSubunidade = Rule::exists('subunidades', 'id')
            ->where('unidade_id', $this->paramUnidadeId);

        if ($this->unidadeEhProcuradoria($this->paramUnidadeId)) {
            $regraSubunidade->where('codigo', 0);
        }

        if ($orcamentoLivre && $quantidadeSubunidades <= 1) {
            $this->addError(
                'paramSubunidadeId',
                'Orçamento livre só pode ser usado por unidades com mais de uma subunidade.'
            );

            return;
        }

        $this->validate([
            'paramUnidadeId' => 'required|exists:unidades,id',
            'paramSubunidadeId' => [
                $unidadeTemSubunidades ? 'required' : 'nullable',
                $orcamentoLivre
                    ? Rule::in([self::ORCAMENTO_LIVRE])
                    : $regraSubunidade,
            ],
            'paramFonteId' => 'required|exists:fontes_recurso,id',
            'paramClassificacao' => ['required', Rule::enum(ParametrizacaoClassificacao::class)],
            'paramPercentualAnterior' => 'nullable|numeric|min:0|max:999.99',
            'paramValorLiberado' => 'required|integer|min:0',
        ], attributes: [
            'paramSubunidadeId' => 'subunidade',
        ]);

        $parametrizacao = $this->editingParametrizacaoId
            ? ParametrizacaoSecretaria::where('id', $this->editingParametrizacaoId)
                ->where('orcamento_id', $this->orcamentoId)
                ->firstOrFail()
            : null;

        $fonte = FonteRecurso::findOrFail($this->paramFonteId);
        $svc = app(ReceitaDisponivelService::class);
        $tetoReceita = $svc->totalReceitaCentavosPorCodigoFonte($this->orcamentoId, $fonte->codigo);
        $jaLiberado = $svc->totalLiberadoCentavosPorFonteId($this->orcamentoId, $fonte->id);
        $valorAtualNaMesmaFonte = $parametrizacao?->fonte_id === $fonte->id
            ? (int) $parametrizacao->valor_liberado
            : 0;

        if (($jaLiberado - $valorAtualNaMesmaFonte) + $this->paramValorLiberado > $tetoReceita) {
            $this->addError(
                'paramValorLiberado',
                'A soma dos valores liberados para a fonte '.$fonte->codigo.' não pode ultrapassar a receita total importada para essa fonte (após regras de substituição). '
                .'Receita: R$ '.number_format($tetoReceita / 100, 2, ',', '.').'; '
                .'já liberado: R$ '.number_format(max(0, $jaLiberado - $valorAtualNaMesmaFonte) / 100, 2, ',', '.').'; '
                .'disponível: R$ '.number_format(max(0, $tetoReceita - ($jaLiberado - $valorAtualNaMesmaFonte)) / 100, 2, ',', '.').'.'
            );

            return;
        }

        $dados = [
            'orcamento_id' => $this->orcamentoId,
            'unidade_id' => $this->paramUnidadeId,
            'subunidade_id' => $orcamentoLivre ? null : $this->subunidadeParametrizacaoId(),
            'fonte_id' => $this->paramFonteId,
            'classificacao' => $this->paramClassificacao,
            'percentual_anterior' => $this->paramPercentualAnterior,
            'valor_liberado' => $this->paramValorLiberado,
        ];

        if ($parametrizacao) {
            $parametrizacao->update($dados);
            session()->flash('status', 'Parametrização atualizada com sucesso!');
        } else {
            ParametrizacaoSecretaria::create($dados);
        }

        $this->resetParametrizacaoForm();
    }

    public function editParametrizacao(int $id): void
    {
        $parametrizacao = ParametrizacaoSecretaria::where('id', $id)
            ->where('orcamento_id', $this->orcamentoId)
            ->firstOrFail();

        $this->editingParametrizacaoId = $parametrizacao->id;
        $this->paramUnidadeId = $parametrizacao->unidade_id;
        $this->paramSubunidadeId = $parametrizacao->subunidade_id
            ?? ($this->subunidadesValidasQuery($parametrizacao->unidade_id)->count() > 1
                ? self::ORCAMENTO_LIVRE
                : null);
        $this->paramFonteId = $parametrizacao->fonte_id;
        $this->paramClassificacao = $parametrizacao->classificacao->value;
        $this->paramPercentualAnterior = $parametrizacao->percentual_anterior !== null
            ? (float) $parametrizacao->percentual_anterior
            : null;
        $this->paramExercicioAnteriorAnoReferencia = null;
        $this->paramExercicioAnteriorOrigem = null;
        $this->paramValorLiberado = (int) $parametrizacao->valor_liberado;
        $this->sincronizarExercicioAnterior();
    }

    public function cancelEditParametrizacao(): void
    {
        $this->resetParametrizacaoForm();
    }

    public function deleteParametrizacao(int $id): void
    {
        ParametrizacaoSecretaria::where('id', $id)->where('orcamento_id', $this->orcamentoId)->delete();
    }

    private function resetParametrizacaoForm(): void
    {
        $this->reset([
            'paramUnidadeId',
            'paramSubunidadeId',
            'paramFonteId',
            'paramPercentualAnterior',
            'paramValorExercicioAnteriorCentavos',
            'paramExercicioAnteriorAnoReferencia',
            'paramExercicioAnteriorOrigem',
            'paramValorLiberado',
            'editingParametrizacaoId',
        ]);
        $this->paramClassificacao = 'custeio';
        $this->paramValorLiberado = 0;
    }

    private function sincronizarExercicioAnterior(): void
    {
        if (! $this->paramUnidadeId || ! $this->paramFonteId) {
            $this->paramValorExercicioAnteriorCentavos = 0;
            $this->paramExercicioAnteriorAnoReferencia = null;
            $this->paramExercicioAnteriorOrigem = null;

            if (! $this->editingParametrizacaoId) {
                $this->paramValorLiberado = 0;
            }

            return;
        }

        $orcamento = Orcamento::findOrFail($this->orcamentoId);
        $resultado = app(ExercicioAnteriorService::class)->buscar(
            $orcamento,
            $this->paramUnidadeId,
            $this->subunidadeParametrizacaoId(),
            $this->paramFonteId,
            $this->paramClassificacao
        );

        $this->paramValorExercicioAnteriorCentavos = $resultado['valor_centavos'];
        $this->paramExercicioAnteriorAnoReferencia = $resultado['ano_referencia'];
        $this->paramExercicioAnteriorOrigem = $resultado['origem'];

        if (! $this->editingParametrizacaoId) {
            $this->calcularValorLiberado();
        }
    }

    private function calcularValorLiberado(): void
    {
        if ($this->paramValorExercicioAnteriorCentavos <= 0) {
            return;
        }

        $percentual = $this->paramPercentualAnterior ?? 0;

        $this->paramValorLiberado = (int) round(
            $this->paramValorExercicioAnteriorCentavos * (1 + ($percentual / 100))
        );
    }

    private function subunidadeParametrizacaoId(): ?int
    {
        return is_numeric($this->paramSubunidadeId)
            ? (int) $this->paramSubunidadeId
            : null;
    }

    private function unidadeEhProcuradoria(?int $unidadeId): bool
    {
        return $unidadeId
            && (int) Unidade::whereKey($unidadeId)->value('codigo') === 2;
    }

    private function subunidadesValidasQuery(int $unidadeId)
    {
        return Subunidade::where('unidade_id', $unidadeId)
            ->when(
                $this->unidadeEhProcuradoria($unidadeId),
                fn ($query) => $query->where('codigo', 0)
            );
    }

    // --- Prazos ---
    public function addPrazo(): void
    {
        $this->validate([
            'prazoUnidadeId' => 'required|exists:unidades,id',
            'prazoEstendido' => 'required|date|after:today',
        ]);

        OrcamentoPrazo::updateOrCreate(
            ['orcamento_id' => $this->orcamentoId, 'unidade_id' => $this->prazoUnidadeId],
            ['prazo_estendido' => $this->prazoEstendido]
        );

        $this->reset(['prazoUnidadeId', 'prazoEstendido']);
    }

    public function deletePrazo(int $id): void
    {
        OrcamentoPrazo::where('id', $id)->where('orcamento_id', $this->orcamentoId)->delete();
    }

    // --- Liberar ---
    public function liberarPreenchimento(): void
    {
        $orcamento = Orcamento::findOrFail($this->orcamentoId);
        $orcamento->update(['status' => OrcamentoStatus::Aberto]);
        session()->flash('status', 'Orçamento liberado para preenchimento!');
    }

    /**
     * Re-libera o orçamento para uma secretaria específica.
     *
     * Útil quando uma nova parametrização foi adicionada após a liberação inicial
     * ou quando o prazo geral já expirou: garante status aberto e define um
     * prazo estendido para a unidade.
     */
    public function reliberarParaUnidade(): void
    {
        $this->validate([
            'reliberarUnidadeId' => 'required|exists:unidades,id',
            'reliberarPrazo' => 'required|date|after:today',
        ], attributes: [
            'reliberarUnidadeId' => 'secretaria',
            'reliberarPrazo' => 'novo prazo',
        ]);

        $orcamento = Orcamento::findOrFail($this->orcamentoId);

        if ($orcamento->status !== OrcamentoStatus::Aberto) {
            $orcamento->update(['status' => OrcamentoStatus::Aberto]);
        }

        OrcamentoPrazo::updateOrCreate(
            ['orcamento_id' => $this->orcamentoId, 'unidade_id' => $this->reliberarUnidadeId],
            ['prazo_estendido' => $this->reliberarPrazo]
        );

        $unidade = Unidade::find($this->reliberarUnidadeId);
        session()->flash(
            'status',
            'LOA re-liberada para '.($unidade?->descricao ?? 'a secretaria selecionada')
            .' com prazo até '.Carbon::parse($this->reliberarPrazo)->format('d/m/Y').'.'
        );

        $this->reset(['reliberarUnidadeId', 'reliberarPrazo']);
    }

    /**
     * Filtra a coleção de fontes pelas restrições por unidade/subunidade
     * configuradas para o orçamento atual. Restrição com subunidade nula
     * vale para toda a unidade; com subunidade preenchida, só para aquela.
     */
    private function aplicarRestricoesFonteUnidade(
        Collection $fontes,
        ?int $unidadeId,
        ?int $subunidadeId
    ): Collection {
        if (! $unidadeId) {
            return $fontes;
        }

        $allowedRanges = FonteUnidadeRestricao::where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where(function ($q) use ($subunidadeId) {
                $q->whereNull('subunidade_id');
                if ($subunidadeId) {
                    $q->orWhere('subunidade_id', $subunidadeId);
                }
            })
            ->get(['fonte_recurso_inicio', 'fonte_recurso_fim'])
            ->map(fn ($r) => [$r->fonte_recurso_inicio, $r->fonte_recurso_fim])
            ->all();

        if (empty($allowedRanges)) {
            return $fontes;
        }

        return $fontes->filter(function ($fonte) use ($allowedRanges) {
            $code = (int) $fonte->codigo;

            foreach ($allowedRanges as [$start, $end]) {
                if ($code >= (int) $start && $code <= (int) $end) {
                    return true;
                }
            }

            return false;
        })->values();
    }

    private function sincronizarFontesDisponiveis(): void
    {
        $codigosReceita = Receita::query()
            ->where('orcamento_id', $this->orcamentoId)
            ->pluck('fonte_recurso')
            ->filter()
            ->unique();

        foreach ($codigosReceita as $codigo) {
            FonteRecurso::firstOrCreate(
                ['codigo' => trim((string) $codigo)],
                ['descricao' => 'Fonte '.trim((string) $codigo)]
            );
        }

        $regras = RegraFonte::query()
            ->where('orcamento_id', $this->orcamentoId)
            ->get(['fonte_origem', 'fonte_destino']);

        foreach ($regras as $regra) {
            foreach ([$regra->fonte_origem, $regra->fonte_destino] as $codigo) {
                if (! $codigo) {
                    continue;
                }

                FonteRecurso::firstOrCreate(
                    ['codigo' => trim((string) $codigo)],
                    ['descricao' => 'Fonte '.trim((string) $codigo)]
                );
            }
        }
    }

    public function render()
    {
        // A subunidade só é oferecida quando há exatamente uma secretaria selecionada.
        $subunidadesRestricao = count($this->restricaoUnidadeIds) === 1
            ? $this->subunidadesValidasQuery((int) $this->restricaoUnidadeIds[0])->orderBy('codigo')->get()
            : collect();

        $subunidadesParam = $this->paramUnidadeId
            ? $this->subunidadesValidasQuery($this->paramUnidadeId)->orderBy('codigo')->get()
            : collect();

        $fontes = FonteRecurso::orderBy('codigo')->get();
        $unidadeParam = $this->paramUnidadeId ? Unidade::find($this->paramUnidadeId) : null;
        $fontesParametrizacao = app(FonteVisibilidadeService::class)->fontesPermitidasParaUnidade($fontes, $unidadeParam);
        $fontesParametrizacao = $this->aplicarRestricoesFonteUnidade(
            $fontesParametrizacao,
            $this->paramUnidadeId,
            $this->subunidadeParametrizacaoId()
        );
        $svc = app(ReceitaDisponivelService::class);
        $totReceitaCentavos = $svc->totalReceitaCentavosOrcamento($this->orcamentoId);
        $totLiberadoCentavos = $svc->totalLiberadoCentavosOrcamento($this->orcamentoId);
        $receitaPorFonte = [];
        foreach ($fontes as $f) {
            $rec = $svc->totalReceitaCentavosPorCodigoFonte($this->orcamentoId, $f->codigo);
            $lib = $svc->totalLiberadoCentavosPorFonteId($this->orcamentoId, $f->id);
            $receitaPorFonte[$f->id] = [
                'receita_centavos' => $rec,
                'liberado_centavos' => $lib,
                'saldo_centavos' => max(0, $rec - $lib),
            ];
        }

        $orcamento = Orcamento::with('orcamentoPrazos')->findOrFail($this->orcamentoId);
        $jaLiberado = $orcamento->status === OrcamentoStatus::Aberto;

        $parametrizacoes = ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)
            ->with(['unidade.subunidades', 'subunidade', 'fonte'])
            ->get();

        $unidadesParametrizadas = $parametrizacoes
            ->groupBy('unidade_id')
            ->map(function ($linhas) use ($orcamento) {
                $primeiraUnidade = $linhas->first()->unidade;
                $unidadeId = $primeiraUnidade?->id;
                $prazoUnidade = $orcamento->orcamentoPrazos
                    ->firstWhere('unidade_id', $unidadeId);

                return [
                    'unidade' => $primeiraUnidade,
                    'unidade_id' => $unidadeId,
                    'total_liberado' => (int) $linhas->sum('valor_liberado'),
                    'qtde' => $linhas->count(),
                    'prazo_estendido' => $prazoUnidade?->prazo_estendido,
                    'pode_editar' => $orcamento->podeEditarPorUnidade($unidadeId),
                ];
            })
            ->values();

        return view('livewire.admin.parametrizacao', [
            'orcamento' => $orcamento,
            'jaLiberado' => $jaLiberado,
            'regrasFonte' => RegraFonte::where('orcamento_id', $this->orcamentoId)->get(),
            'restricoesFonte' => FonteUnidadeRestricao::where('orcamento_id', $this->orcamentoId)->with(['unidade', 'subunidade'])->get(),
            'parametrizacoes' => $parametrizacoes,
            'unidadesParametrizadas' => $unidadesParametrizadas,
            'prazos' => OrcamentoPrazo::where('orcamento_id', $this->orcamentoId)->with('unidade')->get(),
            'unidades' => Unidade::orderBy('codigo')->get(),
            'fontes' => $fontes,
            'fontesParametrizacao' => $fontesParametrizacao,
            'subunidadesRestricao' => $subunidadesRestricao,
            'subunidadesParam' => $subunidadesParam,
            'totReceitaCentavos' => $totReceitaCentavos,
            'totLiberadoCentavos' => $totLiberadoCentavos,
            'receitaPorFonte' => $receitaPorFonte,
        ]);
    }
}
