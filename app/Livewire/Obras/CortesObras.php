<?php

namespace App\Livewire\Obras;

use App\Models\Corte;
use App\Models\LoaPreenchimento;
use App\Services\ObrasConsultaService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Cortes/aditivos de obras para o setor de Obras: opera sobre a LOA em
 * elaboração (LoaPreenchimento) de TODAS as secretarias, mas restrito às
 * naturezas de obras (mesmas do painel). A restrição de natureza é aplicada
 * em toda leitura e em toda escrita — o usuário não consegue tocar linhas
 * fora de obras nem por ID direto.
 */
class CortesObras extends Component
{
    use WithPagination;

    #[Url]
    public ?int $orcamentoId = null;

    #[Url]
    public ?int $filtroUnidadeId = null;

    public bool $showCorteModal = false;

    public ?int $cortePreenchimentoId = null;

    public int $corteValorAtual = 0;

    public int $corteNovoValor = 0;

    public string $corteJustificativa = '';

    public string $corteTipo = Corte::TIPO_CORTE;

    public function mount(ObrasConsultaService $obras): void
    {
        if (! $this->orcamentoId) {
            $this->orcamentoId = $obras->orcamentosElaboracao()->first()?->id;
        }
    }

    public function updatedOrcamentoId(): void
    {
        $this->filtroUnidadeId = null;
        $this->resetPage();
    }

    public function updatedFiltroUnidadeId(): void
    {
        $this->resetPage();
    }

    /**
     * Base de todas as leituras/escritas: linhas de obras do orçamento atual.
     */
    private function obrasQuery(): Builder
    {
        return LoaPreenchimento::query()
            ->where('orcamento_id', $this->orcamentoId)
            ->whereIn('natureza_id', app(ObrasConsultaService::class)->naturezaIds());
    }

    public function openCorteModal(int $preenchimentoId, string $tipo = Corte::TIPO_CORTE): void
    {
        $line = $this->obrasQuery()->findOrFail($preenchimentoId);

        $this->cortePreenchimentoId = $line->id;
        $this->corteValorAtual = (int) $line->valor;
        $this->corteNovoValor = (int) $line->valor;
        $this->corteJustificativa = '';
        $this->corteTipo = in_array($tipo, [Corte::TIPO_CORTE, Corte::TIPO_ADITIVO], true)
            ? $tipo
            : Corte::TIPO_CORTE;
        $this->showCorteModal = true;
    }

    public function closeCorteModal(): void
    {
        $this->showCorteModal = false;
        $this->cortePreenchimentoId = null;
        $this->corteValorAtual = 0;
        $this->corteNovoValor = 0;
        $this->corteJustificativa = '';
        $this->corteTipo = Corte::TIPO_CORTE;
    }

    public function aplicarCorte(): void
    {
        $this->validate([
            'cortePreenchimentoId' => ['required', 'integer'],
            'corteNovoValor' => ['required', 'integer', 'min:0'],
            'corteJustificativa' => ['nullable', 'string', 'max:2000'],
            'corteTipo' => ['required', Rule::in([Corte::TIPO_CORTE, Corte::TIPO_ADITIVO])],
        ]);

        DB::transaction(function (): void {
            // findOrFail sobre obrasQuery garante que a linha é de obras e do orçamento.
            $line = $this->obrasQuery()
                ->lockForUpdate()
                ->findOrFail($this->cortePreenchimentoId);

            $antes = (int) $line->valor;

            if ($this->corteTipo === Corte::TIPO_CORTE) {
                if ($this->corteNovoValor > $antes) {
                    throw ValidationException::withMessages([
                        'corteNovoValor' => 'O novo valor não pode ser maior que o valor atual da linha em um corte.',
                    ]);
                }

                if ($this->corteNovoValor === $antes) {
                    throw ValidationException::withMessages([
                        'corteNovoValor' => 'Informe um valor menor que o atual para registrar um corte.',
                    ]);
                }
            } else {
                if ($this->corteNovoValor < $antes) {
                    throw ValidationException::withMessages([
                        'corteNovoValor' => 'O novo valor não pode ser menor que o valor atual da linha em um aditivo.',
                    ]);
                }

                if ($this->corteNovoValor === $antes) {
                    throw ValidationException::withMessages([
                        'corteNovoValor' => 'Informe um valor maior que o atual para registrar um aditivo.',
                    ]);
                }
            }

            $line->update(['valor' => $this->corteNovoValor]);

            Corte::updateOrCreate(
                ['loa_preenchimento_id' => $line->id],
                [
                    'orcamento_id' => $this->orcamentoId,
                    'tipo' => $this->corteTipo,
                    'valor_original' => $antes,
                    'valor_cortado' => $this->corteNovoValor,
                    'justificativa' => $this->corteJustificativa !== '' ? $this->corteJustificativa : null,
                    'admin_id' => auth()->id(),
                ]
            );
        });

        session()->flash('status', $this->corteTipo === Corte::TIPO_ADITIVO
            ? 'Aditivo aplicado e linha de obra atualizada.'
            : 'Corte aplicado e linha de obra atualizada.');
        $this->closeCorteModal();
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, LoaPreenchimento>
     */
    private function linhasPaginadas(): LengthAwarePaginator
    {
        return $this->obrasQuery()
            ->when($this->filtroUnidadeId, fn ($q) => $q->where('unidade_id', $this->filtroUnidadeId))
            ->with(['unidade', 'subunidade', 'loaAcao.acaoOriginal', 'fonte', 'natureza', 'corte.admin'])
            ->orderBy('unidade_id')
            ->orderBy('subunidade_id')
            ->orderBy('id')
            ->paginate(25);
    }

    public function render(ObrasConsultaService $obras)
    {
        $orcamentos = $obras->orcamentosElaboracao();
        $unidades = $obras->unidadesComObras(false, $this->orcamentoId);

        $linhas = $this->orcamentoId ? $this->linhasPaginadas() : null;

        // Totais (valores em REAIS inteiros nas linhas → converte p/ centavos na exibição).
        $totalPlanejado = (int) ($this->orcamentoId
            ? (clone $this->obrasQuery())
                ->when($this->filtroUnidadeId, fn ($q) => $q->where('unidade_id', $this->filtroUnidadeId))
                ->sum('valor')
            : 0);

        $cortesRegistrados = $this->orcamentoId
            ? Corte::query()
                ->where('orcamento_id', $this->orcamentoId)
                ->whereHas('loaPreenchimento', fn ($q) => $q->whereIn('natureza_id', $obras->naturezaIds()))
                ->with(['loaPreenchimento.unidade', 'admin'])
                ->latest('updated_at')
                ->limit(50)
                ->get()
            : collect();

        return view('livewire.obras.cortes-obras', [
            'orcamentos' => $orcamentos,
            'unidades' => $unidades,
            'linhas' => $linhas,
            'totalPlanejado' => $totalPlanejado,
            'cortesRegistrados' => $cortesRegistrados,
        ]);
    }
}
