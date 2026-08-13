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
use Illuminate\Support\Collection;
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

    /**
     * Fonte escolhida pelo usuário para cada linha sugerida da LOA anterior.
     * Permite trocar a fonte pré-carregada antes de lançar (ex.: quando a fonte
     * original não está parametrizada). O padrão é a fonte da própria despesa.
     * Estrutura: [loaAcaoId => [despesaImportadaId => fonteRecursoId]].
     *
     * @var array<int, array<int, int>>
     */
    public array $sugestaoFontes = [];

    /**
     * Despesas sugeridas cujo lançamento falhou por falta de saldo liberado,
     * usadas para destacar a linha correspondente na tela. O motivo distingue
     * "valor" (parametrização existe, mas sem valor) de "fonte" (sem
     * parametrização, fonte provavelmente errada).
     * Estrutura: [loaAcaoId => [despesaImportadaId => 'valor'|'fonte']].
     *
     * @var array<int, array<int, string>>
     */
    public array $sugestoesSemParametrizacao = [];

    /** Saldo disponível (em centavos) para a combinação fonte+classificação selecionada no modal de nova linha. */
    public ?int $saldoDisponivelModalCentavos = null;

    /**
     * Classificações para as quais a fonte selecionada tem orçamento livre
     * (nível unidade). Serve de dica no modal quando o saldo da classificação
     * escolhida é R$ 0,00 mas há valor livre em outra classificação.
     *
     * @var list<array{slug: string, label: string}>
     */
    public array $classificacoesLivreFonteModal = [];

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
        unset($this->sugestoesSemParametrizacao[$loaAcaoId]);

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

        // Ids de fontes válidas, para aceitar apenas trocas de fonte legítimas.
        $fontesValidas = FonteRecurso::pluck('id')->flip();

        // Reúne as despesas a lançar (valor > 0, sem duplicidade), já com sua
        // classificação e a fonte efetiva (original ou trocada pelo usuário).
        $aLancar = [];
        foreach ($valores as $despesaId => $valor) {
            $valor = (int) $valor;
            if ($valor <= 0) {
                continue;
            }

            $despesa = DespesaImportada::find((int) $despesaId);
            if (! $despesa || ! $despesa->natureza_id || ! $despesa->fonte_id) {
                continue;
            }

            $fonteOriginal = (int) $despesa->fonte_id;
            $fonteEscolhida = (int) ($this->sugestaoFontes[$loaAcaoId][(int) $despesaId] ?? 0);
            $fonteId = ($fonteEscolhida > 0 && $fontesValidas->has($fonteEscolhida)) ? $fonteEscolhida : $fonteOriginal;

            $existsDup = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
                ->where('loa_acao_id', $loaAcaoId)
                ->where('natureza_id', $despesa->natureza_id)
                ->where('fonte_id', $fonteId)
                ->exists();
            if ($existsDup) {
                continue;
            }

            $natureza = Natureza::find($despesa->natureza_id);
            $classificacao = (string) app(NaturezaClassificacaoService::class)->classificacaoSlug($natureza);

            // Chave do "bucket" de saldo: por classificação, ou 'geral' quando o
            // saldo vem do coringa (várias classificações compartilham o mesmo pool).
            $bucketCls = $this->usaBucketGeral($this->orcamentoId, $unidadeId, $fonteId, $classificacao, $this->subunidadeId)
                ? ParametrizacaoClassificacao::Geral->value
                : $classificacao;

            $aLancar[] = [
                'despesa_id' => (int) $despesaId,
                'natureza_id' => (int) $despesa->natureza_id,
                'fonte_id' => $fonteId,
                'fonte_original_id' => $fonteOriginal,
                'classificacao' => $classificacao,
                'bucket_key' => $fonteId.'|'.$bucketCls,
                'valor' => $valor,
            ];
        }

        // Destaca todas as linhas sem saldo liberado, distinguindo o motivo:
        //  - 'valor': existe parametrização para a fonte/classificação, mas o valor liberado é zero (falta de valor);
        //  - 'fonte': não há parametrização para a fonte/classificação (fonte provavelmente errada).
        $liberadoPorBucket = [];
        $semParametrizacao = [];
        foreach ($aLancar as $item) {
            $key = $item['bucket_key'];
            if (! array_key_exists($key, $liberadoPorBucket)) {
                $liberadoPorBucket[$key] = $this->valorLiberadoCentavos($this->orcamentoId, $unidadeId, $item['fonte_id'], $item['classificacao'], $this->subunidadeId);
            }
            if ($liberadoPorBucket[$key] === 0) {
                $temParametrizacao = $this->parametrizacaoConfigurada($this->orcamentoId, $unidadeId, $item['fonte_id'], $item['classificacao'], $this->subunidadeId);
                $semParametrizacao[$item['despesa_id']] = $temParametrizacao ? 'valor' : 'fonte';
            }
        }

        if (! empty($semParametrizacao)) {
            $this->sugestoesSemParametrizacao[$loaAcaoId] = $semParametrizacao;

            $motivos = [];
            if (in_array('valor', $semParametrizacao, true)) {
                $motivos[] = 'falta o valor liberado para a fonte/classificação';
            }
            if (in_array('fonte', $semParametrizacao, true)) {
                $motivos[] = 'a fonte não está parametrizada (verifique se está errada)';
            }

            $this->addError(
                "sugestaoValores.{$loaAcaoId}",
                'Não é possível lançar: '.implode('; ', $motivos).'. Ajuste as linhas destacadas.'
            );

            return;
        }

        // Pré-valida o saldo acumulado antes de criar qualquer linha.
        $saldoAcumulado = [];
        foreach ($aLancar as $item) {
            $key = $item['bucket_key'];
            if (! isset($saldoAcumulado[$key])) {
                $preenchidoBucket = $this->totalPreenchidoCentavos($this->orcamentoId, $unidadeId, $item['fonte_id'], $item['classificacao'], null, $this->subunidadeId);
                $saldoAcumulado[$key] = $liberadoPorBucket[$key] - $preenchidoBucket;
            }

            $saldoAcumulado[$key] -= $item['valor'] * 100;

            if ($saldoAcumulado[$key] < 0) {
                $saldoAntes = ($saldoAcumulado[$key] + $item['valor'] * 100) / 100;
                $this->addError("sugestaoValores.{$loaAcaoId}", 'Saldo insuficiente. Disponível: R$ '.number_format($saldoAntes, 2, ',', '.').'. Ajuste os valores.');

                return;
            }
        }

        $criadas = 0;
        $ignoradas = 0;

        foreach ($aLancar as $item) {
            $exists = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
                ->where('loa_acao_id', $loaAcaoId)
                ->where('natureza_id', $item['natureza_id'])
                ->where('fonte_id', $item['fonte_id'])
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
                'natureza_id' => $item['natureza_id'],
                'fonte_id' => $item['fonte_id'],
                'detalhamento' => null,
                'valor' => $item['valor'],
                'observacao' => null,
            ]);
            $criadas++;

            // Fonte trocada: dispensa a sugestão original (natureza + fonte antiga)
            // para que ela não reapareça duplicada como pendente.
            if ($item['fonte_id'] !== $item['fonte_original_id']) {
                LoaSugestaoDispensada::firstOrCreate(
                    [
                        'orcamento_id' => $this->orcamentoId,
                        'loa_acao_id' => $loaAcaoId,
                        'natureza_id' => $item['natureza_id'],
                        'fonte_id' => $item['fonte_original_id'],
                    ],
                    [
                        'unidade_id' => $unidadeId,
                        'subunidade_id' => $this->subunidadeId,
                        'user_id' => auth()->id(),
                    ]
                );
            }
        }

        unset($this->sugestaoValores[$loaAcaoId], $this->sugestaoFontes[$loaAcaoId]);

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

        unset(
            $this->sugestaoValores[$loaAcaoId][$despesaImportadaId],
            $this->sugestaoFontes[$loaAcaoId][$despesaImportadaId]
        );

        // Remove o destaque da linha dispensada, se houver.
        unset($this->sugestoesSemParametrizacao[$loaAcaoId][$despesaImportadaId]);

        session()->flash('status', 'Sugestão removida. Esta natureza não aparecerá mais como pendente nesta ação.');
    }

    /**
     * Desfaz a remoção de uma sugestão (LOA anterior): apaga o registro de
     * dispensa para que a linha volte a aparecer como pendente na ação.
     */
    public function restaurarSugestao(int $loaAcaoId, int $dispensadaId): void
    {
        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $this->aplicarEscopoSubunidade();

        $unidadeId = auth()->user()->unidade_id;

        $removidas = LoaSugestaoDispensada::where('id', $dispensadaId)
            ->where('orcamento_id', $this->orcamentoId)
            ->where('loa_acao_id', $loaAcaoId)
            ->where('unidade_id', $unidadeId)
            ->where('subunidade_id', $this->subunidadeId)
            ->delete();

        if ($removidas > 0) {
            session()->flash('status', 'Sugestão restaurada. A linha voltou a aparecer para preenchimento.');
        }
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
        $unidadeId = auth()->user()->unidade_id;

        if (! $this->fonteId || ! $unidadeId) {
            $this->saldoDisponivelModalCentavos = null;
            $this->classificacoesLivreFonteModal = [];

            return;
        }

        // Dica: para quais classificações esta fonte tem orçamento livre.
        $this->classificacoesLivreFonteModal = $this->classificacoesOrcamentoLivreDaFonte($unidadeId, (int) $this->fonteId);

        if ($this->linhaClassificacao === '') {
            $this->saldoDisponivelModalCentavos = null;

            return;
        }

        $liberado = $this->valorLiberadoCentavos($this->orcamentoId, $unidadeId, (int) $this->fonteId, $this->linhaClassificacao, $this->subunidadeId);
        $preenchido = $this->totalPreenchidoCentavos($this->orcamentoId, $unidadeId, (int) $this->fonteId, $this->linhaClassificacao, null, $this->subunidadeId);
        $this->saldoDisponivelModalCentavos = $liberado - $preenchido;
    }

    /**
     * Classificações (com valor > 0) para as quais a fonte tem orçamento livre
     * — parametrização no nível da unidade (subunidade_id nula).
     *
     * @return list<array{slug: string, label: string}>
     */
    private function classificacoesOrcamentoLivreDaFonte(int $unidadeId, int $fonteId): array
    {
        if (! $this->unidadeTemOrcamentoLivre($unidadeId)) {
            return [];
        }

        return ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('fonte_id', $fonteId)
            ->whereNull('subunidade_id')
            ->where('valor_liberado', '>', 0)
            ->get()
            ->groupBy(fn ($param) => $param->classificacao->value)
            ->map(fn ($grupo, $slug) => [
                'slug' => (string) $slug,
                'label' => ParametrizacaoClassificacao::labelFor((string) $slug),
            ])
            ->values()
            ->all();
    }

    private function valorLiberadoCentavos(int $orcamentoId, int $unidadeId, int $fonteId, string $classificacaoSlug, ?int $subunidadeId = null): int
    {
        // Classificação específica tem precedência; na ausência dela, usa a 'geral'
        // (coringa que cobre qualquer natureza da fonte).
        if ($this->parametrizacaoExisteExata($orcamentoId, $unidadeId, $fonteId, $classificacaoSlug, $subunidadeId)) {
            return $this->somaLiberadoExata($orcamentoId, $unidadeId, $fonteId, $classificacaoSlug, $subunidadeId);
        }

        $geral = ParametrizacaoClassificacao::Geral->value;
        if ($classificacaoSlug !== $geral
            && $this->parametrizacaoExisteExata($orcamentoId, $unidadeId, $fonteId, $geral, $subunidadeId)) {
            return $this->somaLiberadoExata($orcamentoId, $unidadeId, $fonteId, $geral, $subunidadeId);
        }

        return 0;
    }

    /**
     * Indica se existe parametrização (mesmo com valor zero) para a fonte/classificação,
     * considerando a 'geral' como coringa. Serve para distinguir "falta de valor"
     * (parametrização existe) de "fonte errada" (não há parametrização).
     */
    private function parametrizacaoConfigurada(int $orcamentoId, int $unidadeId, int $fonteId, string $classificacaoSlug, ?int $subunidadeId = null): bool
    {
        if ($this->parametrizacaoExisteExata($orcamentoId, $unidadeId, $fonteId, $classificacaoSlug, $subunidadeId)) {
            return true;
        }

        $geral = ParametrizacaoClassificacao::Geral->value;

        return $classificacaoSlug !== $geral
            && $this->parametrizacaoExisteExata($orcamentoId, $unidadeId, $fonteId, $geral, $subunidadeId);
    }

    /**
     * Soma o valor específico da subunidade e o orçamento livre da unidade.
     * Para unidades com uma única subunidade, preserva o comportamento anterior
     * de usar a parametrização específica ou, na ausência dela, a linha nula.
     */
    private function somaLiberadoExata(int $orcamentoId, int $unidadeId, int $fonteId, string $classificacaoSlug, ?int $subunidadeId = null): int
    {
        $base = ParametrizacaoSecretaria::where('orcamento_id', $orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('fonte_id', $fonteId)
            ->where('classificacao', $classificacaoSlug);

        if ($subunidadeId && $this->unidadeTemOrcamentoLivre($unidadeId)) {
            return (int) (clone $base)
                ->where(function ($query) use ($subunidadeId) {
                    $query->whereNull('subunidade_id')
                        ->orWhere('subunidade_id', $subunidadeId);
                })
                ->sum('valor_liberado');
        }

        if ($subunidadeId && (clone $base)->where('subunidade_id', $subunidadeId)->exists()) {
            return (int) (clone $base)->where('subunidade_id', $subunidadeId)->sum('valor_liberado');
        }

        return (int) (clone $base)->whereNull('subunidade_id')->sum('valor_liberado');
    }

    /** Existe linha de parametrização para a classificação exata (mesmo com valor zero)? */
    private function parametrizacaoExisteExata(int $orcamentoId, int $unidadeId, int $fonteId, string $classificacaoSlug, ?int $subunidadeId = null): bool
    {
        $base = ParametrizacaoSecretaria::where('orcamento_id', $orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('fonte_id', $fonteId)
            ->where('classificacao', $classificacaoSlug);

        if ($subunidadeId && (clone $base)->where('subunidade_id', $subunidadeId)->exists()) {
            return true;
        }

        return (clone $base)->whereNull('subunidade_id')->exists();
    }

    /**
     * O saldo desta fonte/classificação vem do bucket 'geral' (coringa)? Ocorre
     * quando não há parametrização específica da classificação, mas há 'geral'.
     */
    private function usaBucketGeral(int $orcamentoId, int $unidadeId, int $fonteId, string $classificacaoSlug, ?int $subunidadeId = null): bool
    {
        $geral = ParametrizacaoClassificacao::Geral->value;
        if ($classificacaoSlug === $geral) {
            return true;
        }

        return ! $this->parametrizacaoExisteExata($orcamentoId, $unidadeId, $fonteId, $classificacaoSlug, $subunidadeId)
            && $this->parametrizacaoExisteExata($orcamentoId, $unidadeId, $fonteId, $geral, $subunidadeId);
    }

    /**
     * Naturezas cujas classificações têm cota própria nesta fonte. O consumo
     * delas sai do bucket específico, então precisa ficar de fora do pool 'geral'.
     *
     * @return Collection<int, int>
     */
    private function naturezaIdsComCotaPropria(int $orcamentoId, int $unidadeId, int $fonteId, ?int $subunidadeId = null): Collection
    {
        $geral = ParametrizacaoClassificacao::Geral->value;
        $servico = app(NaturezaClassificacaoService::class);

        return ParametrizacaoSecretaria::where('orcamento_id', $orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('fonte_id', $fonteId)
            ->pluck('classificacao')
            ->map(fn ($classificacao) => $classificacao instanceof ParametrizacaoClassificacao
                ? $classificacao->value
                : (string) $classificacao)
            ->unique()
            ->reject(fn (string $slug) => $slug === $geral)
            ->filter(fn (string $slug) => $this->parametrizacaoExisteExata($orcamentoId, $unidadeId, $fonteId, $slug, $subunidadeId))
            ->flatMap(fn (string $slug) => $servico->naturezasPorClassificacao($slug)->pluck('id'))
            ->unique()
            ->values();
    }

    private function totalPreenchidoCentavos(int $orcamentoId, int $unidadeId, int $fonteId, string $classificacaoSlug, ?int $excluirLinhaId = null, ?int $subunidadeId = null): int
    {
        $classificacaoBucket = $this->usaBucketGeral(
            $orcamentoId,
            $unidadeId,
            $fonteId,
            $classificacaoSlug,
            $subunidadeId
        )
            ? ParametrizacaoClassificacao::Geral->value
            : $classificacaoSlug;

        $query = LoaPreenchimento::where('orcamento_id', $orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('fonte_id', $fonteId)
            ->when($excluirLinhaId, fn ($q) => $q->where('id', '!=', $excluirLinhaId));

        if ($classificacaoBucket !== ParametrizacaoClassificacao::Geral->value) {
            $naturezaIds = app(NaturezaClassificacaoService::class)
                ->naturezasPorClassificacao($classificacaoBucket)
                ->pluck('id');
            $query->whereIn('natureza_id', $naturezaIds);
        } else {
            // O pool 'geral' é coringa apenas para as classificações sem cota
            // própria. O que tem parametrização específica é debitado do seu
            // bucket e não pode consumir o pool 'geral' também.
            $naturezaIdsComCota = $this->naturezaIdsComCotaPropria($orcamentoId, $unidadeId, $fonteId, $subunidadeId);
            if ($naturezaIdsComCota->isNotEmpty()) {
                $query->whereNotIn('natureza_id', $naturezaIdsComCota);
            }
        }

        $usadoPorSubunidade = $query
            ->selectRaw('subunidade_id, SUM(valor) as total')
            ->groupBy('subunidade_id')
            ->get()
            ->mapWithKeys(fn ($linha) => [
                (int) ($linha->subunidade_id ?? 0) => (int) $linha->total * 100,
            ]);
        $chaveSubunidadeAtual = (int) ($subunidadeId ?? 0);
        $usadoAtual = (int) $usadoPorSubunidade->get($chaveSubunidadeAtual, 0);

        if (! $subunidadeId || ! $this->unidadeTemOrcamentoLivre($unidadeId)) {
            return $usadoAtual;
        }

        $parametrizacoes = ParametrizacaoSecretaria::where('orcamento_id', $orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->where('fonte_id', $fonteId)
            ->where('classificacao', $classificacaoBucket)
            ->get(['subunidade_id', 'valor_liberado']);

        $orcamentoLivre = (int) $parametrizacoes
            ->whereNull('subunidade_id')
            ->sum('valor_liberado');

        if ($orcamentoLivre <= 0) {
            return $usadoAtual;
        }

        $dedicadoPorSubunidade = $parametrizacoes
            ->whereNotNull('subunidade_id')
            ->groupBy('subunidade_id')
            ->map(fn ($linhas) => (int) $linhas->sum('valor_liberado'));

        // Cada subunidade consome primeiro sua cota específica; somente o
        // excedente reduz o saldo livre compartilhado.
        $consumidoDoLivre = (int) $usadoPorSubunidade->sum(
            fn (int $usado, int $subId) => max(
                0,
                $usado - (int) $dedicadoPorSubunidade->get($subId, 0)
            )
        );
        $dedicadoAtual = (int) $dedicadoPorSubunidade->get($chaveSubunidadeAtual, 0);

        return min($usadoAtual, $dedicadoAtual) + $consumidoDoLivre;
    }

    private function unidadeTemOrcamentoLivre(int $unidadeId): bool
    {
        return Subunidade::where('unidade_id', $unidadeId)->count() > 1;
    }

    /**
     * Resumo único do orçamento livre da unidade. O consumo de cada bucket
     * (fonte + classificação) desconta primeiro as cotas específicas de cada
     * subunidade; apenas o excedente é considerado gasto compartilhado.
     *
     * @return array{
     *     liberado_centavos: int,
     *     consumido_centavos: int,
     *     saldo_centavos: int,
     *     percentual: int,
     *     por_fonte: array<int, array{
     *         label: string,
     *         liberado_centavos: int,
     *         consumido_centavos: int,
     *         saldo_centavos: int,
     *         percentual: int
     *     }>,
     *     por_subunidade: array<int, array{
     *         subunidade_id: int,
     *         label: string,
     *         consumido_centavos: int,
     *         percentual: int
     *     }>
     * }
     */
    private function resumoOrcamentoLivre(int $unidadeId): array
    {
        $vazio = [
            'liberado_centavos' => 0,
            'consumido_centavos' => 0,
            'saldo_centavos' => 0,
            'percentual' => 0,
            'por_fonte' => [],
            'por_subunidade' => [],
        ];

        if (! $this->unidadeTemOrcamentoLivre($unidadeId)) {
            return $vazio;
        }

        $parametrizacoes = ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->get(['subunidade_id', 'fonte_id', 'classificacao', 'valor_liberado']);

        $livrePorBucket = $parametrizacoes
            ->whereNull('subunidade_id')
            ->groupBy(fn ($param) => $param->fonte_id.'|'.$param->classificacao->value)
            ->map(fn ($linhas) => (int) $linhas->sum('valor_liberado'));

        if ($livrePorBucket->isEmpty()) {
            return $vazio;
        }

        $dedicadoPorBucket = $parametrizacoes
            ->whereNotNull('subunidade_id')
            ->groupBy(fn ($param) => $param->fonte_id.'|'.$param->classificacao->value)
            ->map(fn ($linhas) => $linhas
                ->groupBy('subunidade_id')
                ->map(fn ($subLinhas) => (int) $subLinhas->sum('valor_liberado')));

        $usadoPorBucket = [];
        $preenchimentos = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->with('natureza')
            ->get();

        foreach ($preenchimentos as $linha) {
            $classificacao = app(NaturezaClassificacaoService::class)
                ->classificacaoSlug($linha->natureza);

            if (! $classificacao) {
                continue;
            }

            $bucketClassificacao = $this->usaBucketGeral(
                $this->orcamentoId,
                $unidadeId,
                (int) $linha->fonte_id,
                $classificacao,
                $linha->subunidade_id
            )
                ? ParametrizacaoClassificacao::Geral->value
                : $classificacao;
            $bucket = $linha->fonte_id.'|'.$bucketClassificacao;

            if (! $livrePorBucket->has($bucket)) {
                continue;
            }

            $subunidadeId = (int) ($linha->subunidade_id ?? 0);
            $usadoPorBucket[$bucket][$subunidadeId] =
                ($usadoPorBucket[$bucket][$subunidadeId] ?? 0) + ((int) $linha->valor * 100);
        }

        $consumido = 0;
        $consumidoPorSubunidade = [];
        $consumidoPorFonte = [];
        $liberadoPorFonte = [];
        $classificacoesPorFonte = [];
        foreach ($livrePorBucket as $bucket => $valorLivre) {
            [$fonteId, $classificacaoSlug] = explode('|', $bucket, 2);
            $fonteId = (int) $fonteId;
            $liberadoPorFonte[$fonteId] = ($liberadoPorFonte[$fonteId] ?? 0) + (int) $valorLivre;
            // Guarda para qual classificação cada fonte do orçamento livre foi liberada.
            $classificacoesPorFonte[$fonteId][$classificacaoSlug] =
                ($classificacoesPorFonte[$fonteId][$classificacaoSlug] ?? 0) + (int) $valorLivre;
            $dedicados = $dedicadoPorBucket->get($bucket, collect());
            foreach ($usadoPorBucket[$bucket] ?? [] as $subunidadeId => $usado) {
                $gastoLivre = max(0, $usado - (int) $dedicados->get($subunidadeId, 0));
                $consumido += $gastoLivre;
                $consumidoPorFonte[$fonteId] = ($consumidoPorFonte[$fonteId] ?? 0) + $gastoLivre;
                $consumidoPorSubunidade[$subunidadeId] =
                    ($consumidoPorSubunidade[$subunidadeId] ?? 0) + $gastoLivre;
            }
        }

        $liberado = (int) $livrePorBucket->sum();
        $saldo = max(0, $liberado - $consumido);
        $porSubunidade = Subunidade::where('unidade_id', $unidadeId)
            ->with('unidade')
            ->orderBy('codigo')
            ->get()
            ->map(fn (Subunidade $subunidade) => [
                'subunidade_id' => $subunidade->id,
                'label' => $subunidade->rotulo,
                'consumido_centavos' => (int) ($consumidoPorSubunidade[$subunidade->id] ?? 0),
                'percentual' => $liberado > 0
                    ? (int) round((($consumidoPorSubunidade[$subunidade->id] ?? 0) / $liberado) * 100)
                    : 0,
            ])
            ->all();
        $fontes = FonteRecurso::whereIn('id', array_keys($liberadoPorFonte))
            ->get()
            ->keyBy('id');
        $porFonte = collect($liberadoPorFonte)
            ->map(function (int $valorLiberado, int $fonteId) use ($fontes, $consumidoPorFonte, $classificacoesPorFonte) {
                $fonte = $fontes->get($fonteId);
                $valorConsumido = (int) ($consumidoPorFonte[$fonteId] ?? 0);

                return [
                    'label' => trim(($fonte?->codigo ?? '—').' — '.($fonte?->descricao ?? 'Fonte não encontrada')),
                    // Classificações para as quais este orçamento livre pode ser usado.
                    'classificacoes' => collect($classificacoesPorFonte[$fonteId] ?? [])
                        ->map(fn (int $valor, string $slug) => [
                            'slug' => $slug,
                            'label' => ParametrizacaoClassificacao::labelFor($slug),
                            'liberado_centavos' => $valor,
                        ])
                        ->sortByDesc('liberado_centavos')
                        ->values()
                        ->all(),
                    'liberado_centavos' => $valorLiberado,
                    'consumido_centavos' => $valorConsumido,
                    'saldo_centavos' => max(0, $valorLiberado - $valorConsumido),
                    'percentual' => $valorLiberado > 0
                        ? (int) round(($valorConsumido / $valorLiberado) * 100)
                        : 0,
                ];
            })
            ->sortBy('label')
            ->values()
            ->all();

        return [
            'liberado_centavos' => $liberado,
            'consumido_centavos' => $consumido,
            'saldo_centavos' => $saldo,
            'percentual' => $liberado > 0 ? (int) round(($consumido / $liberado) * 100) : 0,
            'por_fonte' => $porFonte,
            'por_subunidade' => $porSubunidade,
        ];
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
        $resumoOrcamentoLivre = $unidade
            ? $this->resumoOrcamentoLivre($unidade->id)
            : [
                'liberado_centavos' => 0,
                'consumido_centavos' => 0,
                'saldo_centavos' => 0,
                'percentual' => 0,
                'por_fonte' => [],
                'por_subunidade' => [],
            ];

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

            // Os cards superiores representam somente a cota própria da
            // subunidade. O orçamento livre é exibido e contabilizado
            // separadamente no painel compartilhado.
            $hasSubParam = ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidade?->id)
                ->where('subunidade_id', $this->subunidadeId)
                ->exists();
            $temOrcamentoLivre = $unidade
                && $this->subunidadeId
                && $this->unidadeTemOrcamentoLivre($unidade->id);

            $totalLiberadoCentavos = (int) ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidade?->id)
                ->when(
                    $temOrcamentoLivre,
                    fn ($q) => $q->where('subunidade_id', $this->subunidadeId),
                    fn ($q) => $q->when(
                        $hasSubParam,
                        fn ($subQuery) => $subQuery->where('subunidade_id', $this->subunidadeId),
                        fn ($subQuery) => $subQuery->whereNull('subunidade_id')
                    )
                )
                ->sum('valor_liberado');

            $consumidoLivreSubunidade = $temOrcamentoLivre
                ? (int) (collect($resumoOrcamentoLivre['por_subunidade'])
                    ->firstWhere('subunidade_id', $this->subunidadeId)['consumido_centavos'] ?? 0)
                : 0;
            $totalPreenchidoCentavos = max(
                0,
                ($totalPreenchido * 100) - $consumidoLivreSubunidade
            );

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
        $dispensadasPorAcao = collect();
        if ($contextoPronto && $unidade && $orcamento = Orcamento::find($this->orcamentoId)) {
            $orcamentoAnterior = Orcamento::where('is_historico', true)
                ->where('ano', '<', $orcamento->ano)
                ->orderByDesc('ano')
                ->first();

            if ($orcamentoAnterior) {
                $dispensadas = LoaSugestaoDispensada::query()
                    ->where('orcamento_id', $this->orcamentoId)
                    ->where('unidade_id', $unidade->id)
                    ->where('subunidade_id', $this->subunidadeId)
                    ->with(['natureza', 'fonte'])
                    ->get();

                $dispensadasKeys = $dispensadas
                    ->map(fn (LoaSugestaoDispensada $d) => "{$d->loa_acao_id}:{$d->natureza_id}:{$d->fonte_id}")
                    ->flip();

                // Sugestões removidas, agrupadas por ação, para permitir restaurá-las.
                $dispensadasPorAcao = $dispensadas->groupBy('loa_acao_id');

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

        // Fontes com saldo liberado (>0) por classificação, no contexto atual.
        // Só oferecemos na troca de fonte as que realmente vão lançar; e mapeamos
        // a classificação de cada natureza sugerida para a view usar.
        $svc = app(NaturezaClassificacaoService::class);
        $fontesParametrizadas = collect();
        $classificacaoPorNatureza = collect();

        if ($contextoPronto && $unidade && $sugestoesPorAcao->isNotEmpty()) {
            $classificacaoPorNatureza = $sugestoesPorAcao->flatten(1)
                ->keyBy('natureza_id')
                ->map(fn ($s) => (string) $svc->classificacaoSlug($s->natureza));

            // Fontes candidatas: qualquer fonte com parametrização (inclusive 'geral').
            $candidatas = FonteRecurso::whereIn('id',
                ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)
                    ->where('unidade_id', $unidade->id)
                    ->pluck('fonte_id')->unique()
            )->orderBy('codigo')->get();

            // Para cada classificação das sugestões, mantém só as fontes que têm
            // saldo liberado (>0), usando a mesma regra do lançamento (com 'geral').
            $fontesParametrizadas = $classificacaoPorNatureza->values()->filter()->unique()
                ->mapWithKeys(fn ($cls) => [
                    $cls => $candidatas->filter(
                        fn ($f) => $this->valorLiberadoCentavos($this->orcamentoId, $unidade->id, (int) $f->id, $cls, $this->subunidadeId) > 0
                    )->values(),
                ]);

            // Pré-seleciona a fonte de cada sugestão pendente (sem sobrescrever uma
            // troca já feita pelo usuário), para o <select> exibir o valor correto.
            foreach ($sugestoesPorAcao as $laId => $sugestoesDaAcao) {
                foreach ($sugestoesDaAcao as $s) {
                    $this->sugestaoFontes[$laId][$s->id] ??= (int) $s->fonte_id;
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
            'resumoOrcamentoLivre' => $resumoOrcamentoLivre,
            'totalAcoes' => $totalAcoes,
            'acoesPreenchidas' => $acoesPreenchidas,
            'acoesPendentesNomes' => $acoesPendentesNomes,
            'podeEditar' => $this->podeEditarLoa(),
            'prazoFinal' => $this->prazoFinalLoa(),
            'sugestoesPorAcao' => $sugestoesPorAcao,
            'dispensadasPorAcao' => $dispensadasPorAcao,
            'fontesParametrizadas' => $fontesParametrizadas,
            'classificacaoPorNatureza' => $classificacaoPorNatureza,
            'tiposAcao' => TipoAcao::cases(),
        ]);
    }
}
