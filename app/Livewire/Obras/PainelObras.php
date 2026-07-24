<?php

namespace App\Livewire\Obras;

use App\Enums\LoaAcaoStatus;
use App\Enums\OrcamentoStatus;
use App\Enums\TipoAcao;
use App\Models\FonteRecurso;
use App\Models\LoaAcao;
use App\Models\LoaPreenchimento;
use App\Models\Natureza;
use App\Models\Orcamento;
use App\Models\Subunidade;
use App\Models\Unidade;
use App\Services\ObrasConsultaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Painel do setor de Obras: consulta consolidada + CRUD de linhas de obra
 * na LOA em elaboração (natureza restrita a CODIGOS_OBRAS).
 * LOAs históricas permanecem somente-leitura.
 *
 * Fonte de recurso permitida no CRUD: apenas 1708.
 */
class PainelObras extends Component
{
    use WithPagination;

    /** Única fonte permitida ao criar/editar obras pelo setor. */
    public const FONTE_OBRAS_CODIGO = '1708';

    /** Base de dados exibida: 'elaboracao' (LOA atual) ou 'historica' (importadas). */
    #[Url]
    public string $fonte = 'elaboracao';

    #[Url]
    public ?int $orcamento_id = null;

    #[Url]
    public ?int $unidade_id = null;

    #[Url]
    public string $busca = '';

    // --- Modal criar / editar ---
    public bool $showFormModal = false;

    public ?int $editandoId = null;

    public ?int $formUnidadeId = null;

    public ?int $formSubunidadeId = null;

    public ?int $formAcaoId = null;

    /** Se true, cria uma LoaAcao nova (tipo Projeto) em vez de usar formAcaoId. */
    public bool $formCriarAcao = false;

    public string $formNovaAcaoNome = '';

    public ?int $formNaturezaId = null;

    public ?int $formFonteId = null;

    public int $formValor = 0;

    public string $formDetalhamento = '';

    public function mount(ObrasConsultaService $obras): void
    {
        $this->definirOrcamentoPadrao($obras);
    }

    public function updatedFonte(ObrasConsultaService $obras): void
    {
        $this->orcamento_id = null;
        $this->unidade_id = null;
        $this->busca = '';
        $this->closeFormModal();
        $this->resetPage();
        $this->definirOrcamentoPadrao($obras);
    }

    public function updatingOrcamentoId(): void
    {
        $this->resetPage();
        $this->unidade_id = null;
        $this->closeFormModal();
    }

    public function updatingUnidadeId(): void
    {
        $this->resetPage();
    }

    public function updatingBusca(): void
    {
        $this->resetPage();
    }

    public function updatedFormUnidadeId(): void
    {
        $this->formSubunidadeId = null;
        $this->formAcaoId = null;
        $this->formCriarAcao = false;
        $this->formNovaAcaoNome = '';
    }

    public function updatedFormSubunidadeId(): void
    {
        $this->formAcaoId = null;
    }

    public function updatedFormCriarAcao(bool $value): void
    {
        if ($value) {
            $this->formAcaoId = null;
        } else {
            $this->formNovaAcaoNome = '';
        }
    }

    private function ehHistorico(): bool
    {
        return $this->fonte === 'historica';
    }

    private function definirOrcamentoPadrao(ObrasConsultaService $obras): void
    {
        if ($this->orcamento_id) {
            return;
        }

        $primeiro = ($this->ehHistorico()
            ? $obras->orcamentosHistoricos()
            : $obras->orcamentosElaboracao())->first();

        $this->orcamento_id = $primeiro?->id;
    }

    /**
     * Escrita só na LOA em elaboração (aberta, não histórica).
     */
    private function podeEditarObras(): bool
    {
        if ($this->ehHistorico() || ! $this->orcamento_id) {
            return false;
        }

        $orcamento = Orcamento::find($this->orcamento_id);

        return $orcamento
            && ! $orcamento->is_historico
            && $orcamento->status === OrcamentoStatus::Aberto;
    }

    private function bloquearSeNaoEditavel(): bool
    {
        if ($this->podeEditarObras()) {
            return false;
        }

        session()->flash('error', 'Só é possível alterar obras na LOA em elaboração (orçamento aberto).');

        return true;
    }

    /**
     * Base de leitura/escrita: linhas de obras do orçamento atual.
     */
    private function obrasQuery(): Builder
    {
        return LoaPreenchimento::query()
            ->where('orcamento_id', $this->orcamento_id)
            ->whereIn('natureza_id', app(ObrasConsultaService::class)->naturezaIds());
    }

    /**
     * ID da fonte 1708 (resolvido sob demanda).
     */
    private function fonteObrasId(): ?int
    {
        return FonteRecurso::where('codigo', self::FONTE_OBRAS_CODIGO)->value('id');
    }

    public function openCreateModal(): void
    {
        if ($this->bloquearSeNaoEditavel()) {
            return;
        }

        $this->resetForm();
        $this->formUnidadeId = $this->unidade_id;
        $this->formFonteId = $this->fonteObrasId();
        $this->editandoId = null;
        $this->showFormModal = true;
    }

    public function openEditModal(int $preenchimentoId): void
    {
        if ($this->bloquearSeNaoEditavel()) {
            return;
        }

        $line = $this->obrasQuery()->findOrFail($preenchimentoId);

        $this->resetForm();
        $this->editandoId = $line->id;
        $this->formUnidadeId = $line->unidade_id;
        $this->formSubunidadeId = $line->subunidade_id;
        $this->formAcaoId = $line->loa_acao_id;
        $this->formCriarAcao = false;
        $this->formNovaAcaoNome = '';
        $this->formNaturezaId = $line->natureza_id;
        $this->formFonteId = $this->fonteObrasId() ?? $line->fonte_id;
        $this->formValor = (int) $line->valor;
        $this->formDetalhamento = (string) ($line->detalhamento ?? '');
        $this->showFormModal = true;
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->editandoId = null;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->formUnidadeId = null;
        $this->formSubunidadeId = null;
        $this->formAcaoId = null;
        $this->formCriarAcao = false;
        $this->formNovaAcaoNome = '';
        $this->formNaturezaId = null;
        $this->formFonteId = null;
        $this->formValor = 0;
        $this->formDetalhamento = '';
        $this->resetValidation();
    }

    public function salvarObra(): void
    {
        if ($this->bloquearSeNaoEditavel()) {
            return;
        }

        $naturezaIds = app(ObrasConsultaService::class)->naturezaIds();
        $fonteObrasId = $this->fonteObrasId();

        if (! $fonteObrasId) {
            session()->flash('error', 'Fonte 1708 não cadastrada no sistema. Cadastre a fonte antes de gerenciar obras.');

            return;
        }

        $rules = [
            'formUnidadeId' => ['required', Rule::exists('unidades', 'id')],
            'formSubunidadeId' => ['nullable', Rule::exists('subunidades', 'id')->where('unidade_id', $this->formUnidadeId)],
            'formNaturezaId' => ['required', Rule::in($naturezaIds)],
            'formFonteId' => ['required', Rule::in([$fonteObrasId])],
            'formValor' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'formDetalhamento' => ['nullable', 'string', 'max:255'],
        ];

        if ($this->formCriarAcao && ! $this->editandoId) {
            $rules['formNovaAcaoNome'] = ['required', 'string', 'min:3', 'max:255'];
        } else {
            $rules['formAcaoId'] = [
                'required',
                Rule::exists('loa_acoes', 'id')
                    ->where('orcamento_id', $this->orcamento_id)
                    ->where('unidade_id', $this->formUnidadeId),
            ];
        }

        $this->validate($rules);

        if ($this->editandoId) {
            $this->atualizarObra();
        } else {
            $this->validarCotaFonte1708();
            $this->criarObra();
        }
    }

    private function validarCotaFonte1708(?LoaPreenchimento $linhaAtual = null): void
    {
        $obras = app(ObrasConsultaService::class);
        $distribuicao = $obras->saldoFonte($this->orcamento_id, self::FONTE_OBRAS_CODIGO);

        if (! $distribuicao) {
            throw ValidationException::withMessages([
                'formFonteId' => 'Não foi possível calcular a disponibilidade da fonte 1708.',
            ]);
        }

        $destinoDesenvolvimento = $obras->ehDestinoDesenvolvimentoEconomico(
            $this->formUnidadeId,
            $this->formSubunidadeId
        );

        $limite = $destinoDesenvolvimento
            ? $distribuicao['reserva_desenvolvimento_centavos']
            : $distribuicao['limite_obras_centavos'];
        $alocado = $destinoDesenvolvimento
            ? $distribuicao['alocado_desenvolvimento_centavos']
            : $distribuicao['alocado_obras_centavos'];

        // Ao editar, substitui o valor atual em vez de somá-lo novamente.
        if ($linhaAtual && $linhaAtual->fonte_id === $this->fonteObrasId()) {
            $linhaEraDesenvolvimento = $obras->ehDestinoDesenvolvimentoEconomico(
                $linhaAtual->unidade_id,
                $linhaAtual->subunidade_id
            );
            if ($linhaEraDesenvolvimento === $destinoDesenvolvimento) {
                $alocado -= (int) $linhaAtual->valor * 100;
            }
        }

        $novoTotal = $alocado + ($this->formValor * 100);
        if ($novoTotal <= $limite) {
            return;
        }

        $disponivel = max(0, $limite - $alocado);
        $destino = $destinoDesenvolvimento
            ? 'a reserva obrigatória de 15% do Fundo Municipal de Desenvolvimento Econômico'
            : 'o limite de 85% destinado às obras';

        throw ValidationException::withMessages([
            'formValor' => sprintf(
                'O valor ultrapassa %s. Disponível: R$ %s.',
                $destino,
                number_format($disponivel / 100, 2, ',', '.')
            ),
        ]);
    }

    private function criarObra(): void
    {
        try {
            DB::transaction(function (): void {
                if ($this->formCriarAcao) {
                    $acao = LoaAcao::create([
                        'orcamento_id' => $this->orcamento_id,
                        'unidade_id' => $this->formUnidadeId,
                        'subunidade_id' => $this->formSubunidadeId,
                        'acao_original_id' => null,
                        'tipo_acao' => TipoAcao::Obras,
                        'nome' => trim($this->formNovaAcaoNome),
                        'status' => LoaAcaoStatus::Nova,
                    ]);
                } else {
                    $acao = LoaAcao::query()
                        ->where('id', $this->formAcaoId)
                        ->where('orcamento_id', $this->orcamento_id)
                        ->where('unidade_id', $this->formUnidadeId)
                        ->where('subunidade_id', $this->formSubunidadeId)
                        ->whereNot('status', LoaAcaoStatus::Excluida)
                        ->first();

                    if (! $acao) {
                        throw ValidationException::withMessages([
                            'formAcaoId' => 'Ação inválida para a unidade/subunidade selecionada.',
                        ]);
                    }
                }

                $existe = LoaPreenchimento::query()
                    ->where('orcamento_id', $this->orcamento_id)
                    ->where('loa_acao_id', $acao->id)
                    ->where('natureza_id', $this->formNaturezaId)
                    ->where('fonte_id', $this->formFonteId)
                    ->exists();

                if ($existe) {
                    throw ValidationException::withMessages([
                        'formNaturezaId' => 'Já existe uma linha de obra com esta natureza + fonte nesta ação.',
                    ]);
                }

                LoaPreenchimento::create([
                    'orcamento_id' => $this->orcamento_id,
                    'unidade_id' => $this->formUnidadeId,
                    'subunidade_id' => $this->formSubunidadeId,
                    'loa_acao_id' => $acao->id,
                    'natureza_id' => $this->formNaturezaId,
                    'fonte_id' => $this->formFonteId,
                    'detalhamento' => $this->formDetalhamento !== '' ? $this->formDetalhamento : null,
                    'valor' => $this->formValor,
                    'observacao' => 'Linha de obra adicionada pelo setor de Obras.',
                ]);
            });
        } catch (ValidationException $e) {
            throw $e;
        }

        session()->flash('status', 'Obra adicionada à LOA com sucesso.');
        $this->closeFormModal();
        $this->resetPage();
    }

    private function atualizarObra(): void
    {
        $line = $this->obrasQuery()->findOrFail($this->editandoId);
        $this->validarCotaFonte1708($line);

        $duplicata = LoaPreenchimento::query()
            ->where('orcamento_id', $this->orcamento_id)
            ->where('loa_acao_id', $line->loa_acao_id)
            ->where('natureza_id', $this->formNaturezaId)
            ->where('fonte_id', $this->formFonteId)
            ->where('id', '!=', $line->id)
            ->exists();

        if ($duplicata) {
            $this->addError('formNaturezaId', 'Já existe outra linha de obra com esta natureza + fonte nesta ação.');

            return;
        }

        $line->update([
            'natureza_id' => $this->formNaturezaId,
            'fonte_id' => $this->formFonteId,
            'detalhamento' => $this->formDetalhamento !== '' ? $this->formDetalhamento : null,
            'valor' => $this->formValor,
        ]);

        session()->flash('status', 'Obra atualizada com sucesso.');
        $this->closeFormModal();
        $this->resetPage();
    }

    public function excluirObra(int $preenchimentoId): void
    {
        if ($this->bloquearSeNaoEditavel()) {
            return;
        }

        $line = $this->obrasQuery()->findOrFail($preenchimentoId);
        $line->delete();

        session()->flash('status', 'Obra removida da LOA.');
        $this->resetPage();
    }

    public function render(ObrasConsultaService $obras)
    {
        $historico = $this->ehHistorico();
        $podeEditar = $this->podeEditarObras();

        $orcamentos = $historico
            ? $obras->orcamentosHistoricos()
            : $obras->orcamentosElaboracao();

        // Na LOA em elaboração, o setor precisa poder selecionar qualquer
        // secretaria, inclusive as que ainda não possuem obra cadastrada.
        // No histórico, mantemos apenas as unidades presentes na importação.
        $unidades = $historico
            ? $obras->unidadesComObras(true, $this->orcamento_id)
            : Unidade::orderBy('codigo')->orderBy('descricao')->get();

        $query = $historico
            ? $obras->historicaQuery($this->orcamento_id, $this->unidade_id, $this->busca)
            : $obras->elaboracaoQuery($this->orcamento_id, $this->unidade_id, $this->busca);

        if ($historico) {
            $totais = (clone $query)->reorder()->selectRaw(
                'SUM(valor_inicial) as total_inicial, '.
                'SUM(dotacao_atualizada) as total_dotacao_atualizada, '.
                'SUM(empenhado) as total_empenhado, '.
                'SUM(liquidado) as total_liquidado, '.
                'SUM(CASE WHEN total_pago <> 0 THEN total_pago ELSE pago END) as total_pago'
            )->first();

            $obras_rows = $query->orderBy('unidade_id')->orderBy('subunidade_id')->orderBy('acao_id')->paginate(50);
        } else {
            $totais = (clone $query)->reorder()->selectRaw('SUM(valor) as total_planejado')->first();

            $obras_rows = $query->orderBy('unidade_id')->orderBy('subunidade_id')->orderBy('loa_acao_id')->paginate(50);
        }

        // Dados do formulário (só quando o modal está aberto, na LOA em elaboração).
        $formUnidades = $this->showFormModal && ! $historico
            ? Unidade::orderBy('descricao')->get()
            : collect();

        $formSubunidades = $this->showFormModal && $this->formUnidadeId
            ? Subunidade::where('unidade_id', $this->formUnidadeId)->orderBy('codigo')->get()
            : collect();

        $formAcoes = $this->showFormModal && $this->formUnidadeId && ! $this->formCriarAcao
            ? LoaAcao::where('orcamento_id', $this->orcamento_id)
                ->where('unidade_id', $this->formUnidadeId)
                ->where('subunidade_id', $this->formSubunidadeId)
                ->whereNot('status', LoaAcaoStatus::Excluida)
                ->with('acaoOriginal')
                ->orderBy('nome')
                ->get()
            : collect();

        $formNaturezas = $this->showFormModal
            ? Natureza::whereIn('id', $obras->naturezaIds())->orderBy('codigo')->get()
            : collect();

        $formFontes = $this->showFormModal
            ? FonteRecurso::where('codigo', self::FONTE_OBRAS_CODIGO)->orderBy('codigo')->get()
            : collect();

        // Saldo da fonte de obras (1708): receita prevista − o que já foi alocado
        // na LOA (toda a fonte). Só se aplica à LOA em elaboração — LOAs históricas
        // importadas não têm receita/preenchimento, então o card não é exibido.
        $saldoFonte = ($this->orcamento_id && ! $historico)
            ? $obras->saldoFonte($this->orcamento_id, self::FONTE_OBRAS_CODIGO)
            : null;

        return view('livewire.obras.painel-obras', [
            'historico' => $historico,
            'podeEditar' => $podeEditar,
            'orcamentos' => $orcamentos,
            'unidades' => $unidades,
            'obras' => $obras_rows,
            'totais' => $totais,
            'saldoFonte' => $saldoFonte,
            'formUnidades' => $formUnidades,
            'formSubunidades' => $formSubunidades,
            'formAcoes' => $formAcoes,
            'formNaturezas' => $formNaturezas,
            'formFontes' => $formFontes,
        ]);
    }
}
