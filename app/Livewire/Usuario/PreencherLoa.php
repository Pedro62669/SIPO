<?php

namespace App\Livewire\Usuario;

use App\Enums\LoaAcaoStatus;
use App\Enums\ParametrizacaoClassificacao;
use App\Enums\TipoAcao;
use App\Livewire\Concerns\EnforceLoaEditavel;
use App\Models\DespesaImportada;
use App\Models\FonteRecurso;
use App\Models\FonteUnidadeRestricao;
use App\Models\LoaAcao;
use App\Models\LoaPreenchimento;
use App\Models\LoaSugestaoDispensada;
use App\Models\Natureza;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Subunidade;
use App\Services\FonteVisibilidadeService;
use App\Services\NaturezaClassificacaoService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class PreencherLoa extends Component
{
    use EnforceLoaEditavel;
    use WithPagination;

    protected string $paginationTheme = 'tailwind';

    private const PER_PAGE = 5;

    public int $orcamentoId;

    public ?int $subunidadeId = null;

    public bool $showAddLine = false;

    public bool $showCreateAcao = false;

    public string $newAcaoNome = '';

    public string $newAcaoTipo = '2';

    public ?int $selectedLoaAcaoId = null;

    public string $linhaClassificacao = '';

    public ?int $naturezaId = null;

    public ?int $fonteId = null;

    public string $detalhamento = '';

    public $valor = 0;

    public string $observacao = '';

    public ?int $editingLineId = null;

    public $editingValor = 0;

    public string $editingObservacao = '';

    /**
     * Valores informados pelo usuário nas linhas sugeridas da LOA anterior.
     * Estrutura: [loaAcaoId => [despesaImportadaId => valorEmReais]].
     *
     * @var array<int, array<int, int>>
     */
    public array $sugestaoValores = [];

    /** Saldo disponível (em centavos) para a combinação fonte+classificação selecionada no modal de nova linha. */
    public ?int $saldoDisponivelModalCentavos = null;

    public function mount(int $orcamentoId): void
    {
        $this->orcamentoId = $orcamentoId;
        $this->aplicarEscopoSubunidade();
        $this->initializeLoaAcoes();
    }

    public function updatedSubunidadeId(): void
    {
        $this->aplicarEscopoSubunidade();
        $this->resetPage();
        $this->initializeLoaAcoes();
    }

    /**
     * Garante que a subunidade em edição respeita o escopo do usuário:
     * - Fundo: sempre travado na própria subunidade (ignora valor do cliente).
     * - Principal: só subunidade não-fundo da sua unidade (ou null = sede).
     */
    private function aplicarEscopoSubunidade(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        if (! $user->ehPrincipal()) {
            $this->subunidadeId = $user->subunidade_id;

            return;
        }

        $editaveis = $user->subunidadesEditaveis();
        if ($this->subunidadeId !== null && ! $editaveis->contains('id', $this->subunidadeId)) {
            $this->subunidadeId = null;
        }
        if ($this->subunidadeId === null && $editaveis->isNotEmpty()) {
            $this->subunidadeId = $editaveis->first()->id;
        }
    }

    /**
     * O usuário preenche a LOA diretamente no nível da unidade (subunidade_id =
     * null, "sede") — caso do principal de secretaria sem subunidades não-fundo.
     */
    private function unidadeSemSubunidade(): bool
    {
        return (bool) auth()->user()?->preencheNivelUnidade();
    }

    /**
     * Há contexto suficiente para carregar/editar a LOA: ou há subunidade
     * selecionada, ou a unidade não tem subunidades (opera no nível da unidade).
     */
    private function contextoPronto(): bool
    {
        return $this->subunidadeId !== null || $this->unidadeSemSubunidade();
    }

    private function initializeLoaAcoes(): void
    {
        if (! $this->contextoPronto()) {
            return;
        }

        if (! $this->podeEditarLoa()) {
            return;
        }

        $unidadeId = auth()->user()->unidade_id;
        if (! $unidadeId) {
            return;
        }

        // Quando há subunidade selecionada, valida que ela pertence à unidade.
        // Unidades sem subunidade operam no nível da unidade (subunidade_id = null).
        if ($this->subunidadeId) {
            $subunidade = Subunidade::where('id', $this->subunidadeId)
                ->where('unidade_id', $unidadeId)
                ->first();
            if (! $subunidade) {
                return;
            }
        }

        $existingAcaoIds = LoaAcao::where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('subunidade_id', $this->subunidadeId)
            ->pluck('acao_original_id')
            ->filter()
            ->toArray();

        $importedAcoes = DespesaImportada::where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('subunidade_id', $this->subunidadeId)
            ->with('acao')
            ->get()
            ->pluck('acao')
            ->filter()
            ->unique('id');

        foreach ($importedAcoes as $acao) {
            if (! in_array($acao->id, $existingAcaoIds, true)) {
                LoaAcao::create([
                    'orcamento_id' => $this->orcamentoId,
                    'unidade_id' => $unidadeId,
                    'subunidade_id' => $this->subunidadeId,
                    'acao_original_id' => $acao->id,
                    'tipo_acao' => $acao->tipo_acao,
                    'nome' => $acao->descricao,
                    'status' => LoaAcaoStatus::Ativa,
                ]);
            }
        }
    }

    public function openAddLine(int $loaAcaoId): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            $this->showAddLine = false;

            return;
        }

        $this->selectedLoaAcaoId = $loaAcaoId;
        $this->showAddLine = true;
        $this->reset(['linhaClassificacao', 'naturezaId', 'fonteId', 'detalhamento', 'valor', 'observacao']);
    }

    public function updatedLinhaClassificacao(): void
    {
        $this->naturezaId = null;
        $this->atualizarSaldoModal();
    }

    public function updatedFonteId(): void
    {
        $this->atualizarSaldoModal();
    }

    public function closeAddLine(): void
    {
        $this->showAddLine = false;
        $this->selectedLoaAcaoId = null;
        $this->linhaClassificacao = '';
    }

    public function openCreateAcao(): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->reset(['newAcaoNome']);
        $this->newAcaoTipo = TipoAcao::Atividade->value;
        $this->showCreateAcao = true;
    }

    public function closeCreateAcao(): void
    {
        $this->showCreateAcao = false;
        $this->reset(['newAcaoNome']);
    }

    public function saveNewAcao(): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->aplicarEscopoSubunidade();

        $rules = [
            'newAcaoNome' => 'required|string|max:255',
            'newAcaoTipo' => ['required', Rule::in(['0', '1', '2'])],
        ];

        // Só exige subunidade quando a unidade realmente possui subunidades.
        if (! $this->unidadeSemSubunidade()) {
            $rules['subunidadeId'] = ['required', Rule::exists('subunidades', 'id')->where('unidade_id', auth()->user()->unidade_id)];
        }

        $this->validate($rules);

        LoaAcao::create([
            'orcamento_id' => $this->orcamentoId,
            'unidade_id' => auth()->user()->unidade_id,
            'subunidade_id' => $this->subunidadeId,
            'acao_original_id' => null,
            'tipo_acao' => $this->newAcaoTipo,
            'nome' => $this->newAcaoNome,
            'status' => LoaAcaoStatus::Nova,
        ]);

        $this->closeCreateAcao();
        $this->resetPage();
        session()->flash('status', 'Ação criada com sucesso.');
    }

    public function saveLine(): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->aplicarEscopoSubunidade();

        $classificacoesPermitidas = collect(ParametrizacaoClassificacao::cases())
            ->reject(fn (ParametrizacaoClassificacao $c) => $c === ParametrizacaoClassificacao::Geral)
            ->map(fn (ParametrizacaoClassificacao $c) => $c->value)
            ->all();

        $this->validate([
            'selectedLoaAcaoId' => 'required|exists:loa_acoes,id',
            'linhaClassificacao' => ['required', Rule::in($classificacoesPermitidas)],
            'naturezaId' => 'required|exists:naturezas,id',
            'fonteId' => 'required|exists:fontes_recurso,id',
            'valor' => 'required|integer|min:0|max:999999999999',
        ]);

        $natureza = Natureza::find($this->naturezaId);
        $slugNatureza = app(NaturezaClassificacaoService::class)->classificacaoSlug($natureza);
        if ($slugNatureza !== $this->linhaClassificacao) {
            $this->addError('naturezaId', 'A natureza selecionada não pertence à classificação informada.');

            return;
        }

        $unidadeId = auth()->user()->unidade_id;
        $loaAcao = LoaAcao::where('id', $this->selectedLoaAcaoId)
            ->where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('subunidade_id', $this->subunidadeId)
            ->first();
        if (! $loaAcao) {
            $this->addError('selectedLoaAcaoId', 'Ação inválida para esta subunidade.');

            return;
        }

        $exists = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
            ->where('loa_acao_id', $this->selectedLoaAcaoId)
            ->where('natureza_id', $this->naturezaId)
            ->where('fonte_id', $this->fonteId)
            ->exists();

        if ($exists) {
            $this->addError('naturezaId', 'Esta natureza + fonte já existe nesta ação.');

            return;
        }

        $liberado = $this->valorLiberadoCentavos($this->orcamentoId, $unidadeId, (int) $this->fonteId, $this->linhaClassificacao, $this->subunidadeId);
        if ($liberado === 0) {
            $this->addError('valor', 'Não há parametrização configurada para esta fonte e classificação. Contate o administrador.');

            return;
        }

        $preenchido = $this->totalPreenchidoCentavos($this->orcamentoId, $unidadeId, (int) $this->fonteId, $this->linhaClassificacao, null, $this->subunidadeId);
        if ($preenchido + (int) $this->valor * 100 > $liberado) {
            $saldo = ($liberado - $preenchido) / 100;
            $this->addError('valor', 'Saldo insuficiente. Disponível: R$ '.number_format($saldo, 2, ',', '.'));

            return;
        }

        LoaPreenchimento::create([
            'orcamento_id' => $this->orcamentoId,
            'unidade_id' => $unidadeId,
            'subunidade_id' => $this->subunidadeId,
            'loa_acao_id' => $this->selectedLoaAcaoId,
            'natureza_id' => $this->naturezaId,
            'fonte_id' => $this->fonteId,
            'detalhamento' => $this->detalhamento ?: null,
            'valor' => $this->valor,
            'observacao' => $this->observacao ?: null,
        ]);

        $this->closeAddLine();
        session()->flash('status', 'Linha salva.');
    }

    public function startEdit(int $lineId): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            $this->editingLineId = null;

            return;
        }

        $this->aplicarEscopoSubunidade();

        $line = LoaPreenchimento::where('id', $lineId)
            ->where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', auth()->user()->unidade_id)
            ->where('subunidade_id', $this->subunidadeId)
            ->firstOrFail();
        $this->editingLineId = $lineId;
        $this->editingValor = $line->valor;
        $this->editingObservacao = $line->observacao ?? '';
    }

    public function saveEdit(): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->resetValidation('editingValor');

        $this->aplicarEscopoSubunidade();

        $this->validate([
            'editingValor' => 'required|integer|min:0|max:999999999999',
        ]);

        $line = LoaPreenchimento::where('id', $this->editingLineId)
            ->where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', auth()->user()->unidade_id)
            ->where('subunidade_id', $this->subunidadeId)
            ->with('natureza')
            ->firstOrFail();

        $classificacao = app(NaturezaClassificacaoService::class)->classificacaoSlug($line->natureza);
        if ($classificacao !== null) {
            $unidadeId = auth()->user()->unidade_id;
            $liberado = $this->valorLiberadoCentavos($this->orcamentoId, $unidadeId, (int) $line->fonte_id, $classificacao, $line->subunidade_id);
            if ($liberado === 0) {
                $this->addError('editingValor', 'Não há parametrização configurada para esta fonte e classificação.');

                return;
            }

            $preenchido = $this->totalPreenchidoCentavos($this->orcamentoId, $unidadeId, (int) $line->fonte_id, $classificacao, $this->editingLineId, $line->subunidade_id);
            if ($preenchido + (int) $this->editingValor * 100 > $liberado) {
                $saldo = ($liberado - $preenchido) / 100;
                $this->addError('editingValor', 'Saldo insuficiente. Disponível: R$ '.number_format($saldo, 2, ',', '.'));

                return;
            }
        }

        $line->update([
            'valor' => $this->editingValor,
            'observacao' => $this->editingObservacao ?: null,
        ]);

        $this->editingLineId = null;
    }

    public function cancelEdit(): void
    {
        $this->editingLineId = null;
        $this->editingValor = 0;
        $this->editingObservacao = '';
    }

    /**
     * Salva os valores informados nas linhas sugeridas (vindas da LOA anterior)
     * como novos LoaPreenchimento. Apenas linhas com valor > 0 são criadas.
     */
    public function salvarSugestoes(int $loaAcaoId): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->resetValidation("sugestaoValores.{$loaAcaoId}");

        $this->aplicarEscopoSubunidade();

        $unidadeId = auth()->user()->unidade_id;
        $loaAcao = LoaAcao::where('id', $loaAcaoId)
            ->where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('subunidade_id', $this->subunidadeId)
            ->first();
        if (! $loaAcao) {
            return;
        }

        $valores = $this->sugestaoValores[$loaAcaoId] ?? [];
        if (empty($valores)) {
            $this->addError('sugestaoValores', 'Informe ao menos um valor antes de salvar.');

            return;
        }

        // Pré-valida o lote inteiro antes de criar qualquer linha.
        $saldoAcumulado = [];
        foreach ($valores as $despesaId => $valor) {
            $valor = (int) $valor;
            if ($valor <= 0) {
                continue;
            }

            $despesa = DespesaImportada::find((int) $despesaId);
            if (! $despesa || ! $despesa->natureza_id || ! $despesa->fonte_id) {
                continue;
            }

            $existsDup = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
                ->where('loa_acao_id', $loaAcaoId)
                ->where('natureza_id', $despesa->natureza_id)
                ->where('fonte_id', $despesa->fonte_id)
                ->exists();
            if ($existsDup) {
                continue;
            }

            $natureza = Natureza::find($despesa->natureza_id);
            $classificacao = app(NaturezaClassificacaoService::class)->classificacaoSlug($natureza);
            $key = "{$despesa->fonte_id}|{$classificacao}";

            if (! isset($saldoAcumulado[$key])) {
                $liberadoBucket = $this->valorLiberadoCentavos($this->orcamentoId, $unidadeId, (int) $despesa->fonte_id, (string) $classificacao, $this->subunidadeId);
                if ($liberadoBucket === 0) {
                    $this->addError("sugestaoValores.{$loaAcaoId}", 'Sem parametrização configurada para uma das fontes/classificações.');

                    return;
                }
                $preenchidoBucket = $this->totalPreenchidoCentavos($this->orcamentoId, $unidadeId, (int) $despesa->fonte_id, (string) $classificacao, null, $this->subunidadeId);
                $saldoAcumulado[$key] = $liberadoBucket - $preenchidoBucket;
            }

            $saldoAcumulado[$key] -= $valor * 100;

            if ($saldoAcumulado[$key] < 0) {
                $saldoAntes = ($saldoAcumulado[$key] + $valor * 100) / 100;
                $this->addError("sugestaoValores.{$loaAcaoId}", 'Saldo insuficiente. Disponível: R$ '.number_format($saldoAntes, 2, ',', '.').'. Ajuste os valores.');

                return;
            }
        }

        $criadas = 0;
        $ignoradas = 0;

        foreach ($valores as $despesaId => $valor) {
            $valor = (int) $valor;
            if ($valor <= 0) {
                continue;
            }

            $despesa = DespesaImportada::find((int) $despesaId);
            if (! $despesa || ! $despesa->natureza_id || ! $despesa->fonte_id) {
                continue;
            }

            $exists = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
                ->where('loa_acao_id', $loaAcaoId)
                ->where('natureza_id', $despesa->natureza_id)
                ->where('fonte_id', $despesa->fonte_id)
                ->exists();
            if ($exists) {
                $ignoradas++;

                continue;
            }

            LoaPreenchimento::create([
                'orcamento_id' => $this->orcamentoId,
                'unidade_id' => $unidadeId,
                'subunidade_id' => $this->subunidadeId,
                'loa_acao_id' => $loaAcaoId,
                'natureza_id' => $despesa->natureza_id,
                'fonte_id' => $despesa->fonte_id,
                'detalhamento' => null,
                'valor' => $valor,
                'observacao' => null,
            ]);
            $criadas++;
        }

        unset($this->sugestaoValores[$loaAcaoId]);

        if ($criadas === 0) {
            session()->flash('error', 'Nenhuma linha criada. Informe valores maiores que zero.');

            return;
        }

        $msg = "{$criadas} linha(s) lançada(s) a partir da LOA anterior.";
        if ($ignoradas > 0) {
            $msg .= " {$ignoradas} ignorada(s) por já existirem.";
        }
        session()->flash('status', $msg);
    }

    /**
     * Remove da lista de sugestões (LOA anterior) uma combinação natureza+fonte
     * que o usuário não pretende lançar neste orçamento.
     */
    public function dispensarSugestao(int $loaAcaoId, int $despesaImportadaId): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->aplicarEscopoSubunidade();

        $unidadeId = auth()->user()->unidade_id;
        $loaAcao = LoaAcao::where('id', $loaAcaoId)
            ->where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('subunidade_id', $this->subunidadeId)
            ->first();

        if (! $loaAcao) {
            return;
        }

        $despesa = DespesaImportada::find($despesaImportadaId);
        if (! $despesa || ! $despesa->natureza_id || ! $despesa->fonte_id) {
            return;
        }

        LoaSugestaoDispensada::firstOrCreate(
            [
                'orcamento_id' => $this->orcamentoId,
                'loa_acao_id' => $loaAcaoId,
                'natureza_id' => $despesa->natureza_id,
                'fonte_id' => $despesa->fonte_id,
            ],
            [
                'unidade_id' => $unidadeId,
                'subunidade_id' => $this->subunidadeId,
                'user_id' => auth()->id(),
            ]
        );

        unset($this->sugestaoValores[$loaAcaoId][$despesaImportadaId]);

        session()->flash('status', 'Sugestão removida. Esta natureza não aparecerá mais como pendente nesta ação.');
    }

    public function deleteLine(int $lineId): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->aplicarEscopoSubunidade();

        LoaPreenchimento::where('id', $lineId)
            ->where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', auth()->user()->unidade_id)
            ->where('subunidade_id', $this->subunidadeId)
            ->delete();
    }

    private function atualizarSaldoModal(): void
    {
        if ($this->linhaClassificacao === '' || ! $this->fonteId) {
            $this->saldoDisponivelModalCentavos = null;

            return;
        }

        $unidadeId = auth()->user()->unidade_id;
        if (! $unidadeId) {
            $this->saldoDisponivelModalCentavos = null;

            return;
        }

        $liberado = $this->valorLiberadoCentavos($this->orcamentoId, $unidadeId, (int) $this->fonteId, $this->linhaClassificacao, $this->subunidadeId);
        $preenchido = $this->totalPreenchidoCentavos($this->orcamentoId, $unidadeId, (int) $this->fonteId, $this->linhaClassificacao, null, $this->subunidadeId);
        $this->saldoDisponivelModalCentavos = $liberado - $preenchido;
    }

    private function valorLiberadoCentavos(int $orcamentoId, int $unidadeId, int $fonteId, string $classificacaoSlug, ?int $subunidadeId = null): int
    {
        $base = ParametrizacaoSecretaria::where('orcamento_id', $orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('fonte_id', $fonteId)
            ->where('classificacao', $classificacaoSlug);

        // Parametrização específica da subunidade tem precedência sobre a geral (subunidade_id = null).
        if ($subunidadeId && (clone $base)->where('subunidade_id', $subunidadeId)->exists()) {
            return (int) (clone $base)->where('subunidade_id', $subunidadeId)->sum('valor_liberado');
        }

        return (int) (clone $base)->whereNull('subunidade_id')->sum('valor_liberado');
    }

    private function totalPreenchidoCentavos(int $orcamentoId, int $unidadeId, int $fonteId, string $classificacaoSlug, ?int $excluirLinhaId = null, ?int $subunidadeId = null): int
    {
        $naturezaIds = app(NaturezaClassificacaoService::class)
            ->naturezasPorClassificacao($classificacaoSlug)
            ->pluck('id');

        return (int) LoaPreenchimento::where('orcamento_id', $orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('fonte_id', $fonteId)
            ->whereIn('natureza_id', $naturezaIds)
            ->when($subunidadeId, fn ($q) => $q->where('subunidade_id', $subunidadeId))
            ->when($excluirLinhaId, fn ($q) => $q->where('id', '!=', $excluirLinhaId))
            ->sum('valor') * 100;
    }

    private function getFilteredFontes()
    {
        $unidadeId = auth()->user()->unidade_id;
        $unidade = auth()->user()->unidade;

        // Intervalos cadastrados para a unidade/subunidade atual.
        // Restrição com subunidade nula vale para toda a unidade; com subunidade
        // preenchida só vale para aquela subunidade específica.
        $allowedRanges = FonteUnidadeRestricao::where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where(function ($q) {
                $q->whereNull('subunidade_id');
                if ($this->subunidadeId) {
                    $q->orWhere('subunidade_id', $this->subunidadeId);
                }
            })
            ->get(['fonte_recurso_inicio', 'fonte_recurso_fim'])
            ->map(fn ($r) => [$r->fonte_recurso_inicio, $r->fonte_recurso_fim])
            ->all();

        $fontes = app(FonteVisibilidadeService::class)->fontesPermitidasParaUnidade(
            FonteRecurso::orderBy('codigo')->get(),
            $unidade
        );

        // Sem restrições configuradas: mostra todas as fontes visíveis para a unidade.
        if (empty($allowedRanges)) {
            return $fontes->values();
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

    public function render()
    {
        $user = auth()->user();
        $unidade = $user->unidade;
        $subunidades = $user->subunidadesEditaveis();
        $semSubunidade = $user->preencheNivelUnidade();
        $travadoSubunidade = ! $user->ehPrincipal();
        $contextoPronto = $this->subunidadeId !== null || $semSubunidade;

        $loaAcoes = new LengthAwarePaginator([], 0, self::PER_PAGE);
        $preenchimentos = collect();
        $totalPreenchido = 0;
        $totalLiberadoCentavos = 0;
        $totalPreenchidoCentavos = 0;
        $totalAcoes = 0;
        $acoesPreenchidas = 0;
        $acoesPendentesNomes = collect();

        if ($contextoPronto) {
            $loaAcoes = LoaAcao::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidade?->id)
                ->where('subunidade_id', $this->subunidadeId)
                ->whereNot('status', LoaAcaoStatus::Excluida)
                ->with('acaoOriginal.programa')
                ->orderBy('nome')
                ->paginate(self::PER_PAGE);

            $preenchimentos = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
                ->where('subunidade_id', $this->subunidadeId)
                ->with(['natureza', 'fonte', 'loaAcao'])
                ->get()
                ->groupBy('loa_acao_id');

            // valor_liberado: centavos; LoaPreenchimento.valor: reais inteiros — converte para centavos para comparar.
            $totalPreenchido = (int) LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidade?->id)
                ->where('subunidade_id', $this->subunidadeId)
                ->sum('valor');

            // Usa parametrizações específicas da subunidade quando existem; caso contrário, as gerais (null).
            $hasSubParam = ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidade?->id)
                ->where('subunidade_id', $this->subunidadeId)
                ->exists();

            $totalLiberadoCentavos = (int) ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidade?->id)
                ->when($hasSubParam, fn ($q) => $q->where('subunidade_id', $this->subunidadeId), fn ($q) => $q->whereNull('subunidade_id'))
                ->sum('valor_liberado');

            $totalPreenchidoCentavos = $totalPreenchido * 100;

            $acoesDaSubunidade = LoaAcao::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidade?->id)
                ->where('subunidade_id', $this->subunidadeId)
                ->whereNot('status', LoaAcaoStatus::Excluida)
                ->get(['id', 'nome']);

            $acoesComLinhasIds = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
                ->where('subunidade_id', $this->subunidadeId)
                ->pluck('loa_acao_id')
                ->unique();

            $totalAcoes = $acoesDaSubunidade->count();
            $acoesPreenchidas = $acoesDaSubunidade->whereIn('id', $acoesComLinhasIds)->count();
            $acoesPendentesNomes = $acoesDaSubunidade
                ->whereNotIn('id', $acoesComLinhasIds)
                ->pluck('nome')
                ->values();
        }

        $percentualExecucao = $totalLiberadoCentavos > 0
            ? round(($totalPreenchidoCentavos / $totalLiberadoCentavos) * 100)
            : 0;

        // Sugestões de linhas a partir da LOA histórica mais recente.
        $sugestoesPorAcao = collect();
        if ($contextoPronto && $unidade && $orcamento = Orcamento::find($this->orcamentoId)) {
            $orcamentoAnterior = Orcamento::where('is_historico', true)
                ->where('ano', '<', $orcamento->ano)
                ->orderByDesc('ano')
                ->first();

            if ($orcamentoAnterior) {
                $dispensadasKeys = LoaSugestaoDispensada::query()
                    ->where('orcamento_id', $this->orcamentoId)
                    ->where('unidade_id', $unidade->id)
                    ->where('subunidade_id', $this->subunidadeId)
                    ->get()
                    ->map(fn (LoaSugestaoDispensada $d) => "{$d->loa_acao_id}:{$d->natureza_id}:{$d->fonte_id}")
                    ->flip();

                $acoesComOriginal = $loaAcoes->getCollection()
                    ->filter(fn ($la) => (bool) $la->acao_original_id);
                $acaoOriginalIds = $acoesComOriginal->pluck('acao_original_id')->unique()->values();

                if ($acaoOriginalIds->isNotEmpty()) {
                    $despesas = DespesaImportada::where('orcamento_id', $orcamentoAnterior->id)
                        ->where('unidade_id', $unidade->id)
                        ->where('subunidade_id', $this->subunidadeId)
                        ->whereIn('acao_id', $acaoOriginalIds)
                        ->whereNotNull('natureza_id')
                        ->whereNotNull('fonte_id')
                        ->with(['natureza', 'fonte'])
                        ->orderBy('natureza_id')
                        ->orderBy('fonte_id')
                        ->get();

                    $despesasPorAcaoOriginal = $despesas->groupBy('acao_id');
                    foreach ($acoesComOriginal as $la) {
                        $sugestoes = $despesasPorAcaoOriginal
                            ->get($la->acao_original_id, collect())
                            ->reject(function ($despesa) use ($la, $dispensadasKeys) {
                                $key = "{$la->id}:{$despesa->natureza_id}:{$despesa->fonte_id}";

                                return $dispensadasKeys->has($key);
                            })
                            ->values();

                        if ($sugestoes->isNotEmpty()) {
                            $sugestoesPorAcao->put($la->id, $sugestoes);
                        }
                    }
                }
            }
        }

        return view('livewire.usuario.preencher-loa', [
            'orcamento' => Orcamento::find($this->orcamentoId),
            'unidade' => $unidade,
            'subunidades' => $subunidades,
            'semSubunidade' => $semSubunidade,
            'travadoSubunidade' => $travadoSubunidade,
            'loaAcoes' => $loaAcoes,
            'preenchimentos' => $preenchimentos,
            'classificacoesNovaLinha' => collect(ParametrizacaoClassificacao::cases())
                ->reject(fn (ParametrizacaoClassificacao $c) => $c === ParametrizacaoClassificacao::Geral),
            'naturezasNovaLinha' => $this->linhaClassificacao !== ''
                ? app(NaturezaClassificacaoService::class)->naturezasPorClassificacao($this->linhaClassificacao)
                : collect(),
            'fontes' => $this->getFilteredFontes(),
            'totalPreenchido' => $totalPreenchido,
            'totalLiberadoCentavos' => $totalLiberadoCentavos,
            'totalPreenchidoCentavos' => $totalPreenchidoCentavos,
            'percentualExecucao' => $percentualExecucao,
            'totalAcoes' => $totalAcoes,
            'acoesPreenchidas' => $acoesPreenchidas,
            'acoesPendentesNomes' => $acoesPendentesNomes,
            'podeEditar' => $this->podeEditarLoa(),
            'prazoFinal' => $this->prazoFinalLoa(),
            'sugestoesPorAcao' => $sugestoesPorAcao,
            'tiposAcao' => TipoAcao::cases(),
        ]);
    }
}
