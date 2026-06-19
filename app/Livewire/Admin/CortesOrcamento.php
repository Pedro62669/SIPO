<?php

namespace App\Livewire\Admin;

use App\Enums\ParametrizacaoClassificacao;
use App\Models\Corte;
use App\Models\FonteRecurso;
use App\Models\LoaPreenchimento;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Unidade;
use App\Services\NaturezaClassificacaoService;
use App\Services\ReceitaDisponivelService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class CortesOrcamento extends Component
{
    use WithPagination;

    public int $orcamentoId;

    public ?int $filtroUnidadeId = null;

    public ?int $filtroFonteId = null;

    public ?int $filtroNaturezaId = null;

    public ?string $filtroClassificacao = null;

    public bool $showCorteModal = false;

    public ?int $cortePreenchimentoId = null;

    public int $corteValorAtual = 0;

    public int $corteNovoValor = 0;

    public string $corteJustificativa = '';

    public string $corteTipo = Corte::TIPO_CORTE;

    public function mount(int $orcamentoId): void
    {
        $this->orcamentoId = $orcamentoId;
    }

    public function updatedFiltroUnidadeId(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroFonteId(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroNaturezaId(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroClassificacao(): void
    {
        $this->resetPage();
    }

    private function classificacaoForLine(LoaPreenchimento $line): string
    {
        // A classificação de uma linha é definida pela natureza escolhida
        // (o preenchimento valida que a natureza pertence à classificação).
        // A parametrização entra só como fallback quando a natureza não tem
        // vínculo direto — caso contrário, fontes com mais de uma classificação
        // (ex.: Pessoal e Custeio na mesma fonte) agrupariam tudo na primeira.
        $slug = app(NaturezaClassificacaoService::class)->classificacaoSlug($line->natureza);
        if ($slug !== null) {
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

    public function openCorteModal(int $preenchimentoId, string $tipo = Corte::TIPO_CORTE): void
    {
        $line = LoaPreenchimento::query()
            ->where('orcamento_id', $this->orcamentoId)
            ->findOrFail($preenchimentoId);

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
            'cortePreenchimentoId' => ['required', Rule::exists('loa_preenchimentos', 'id')->where('orcamento_id', $this->orcamentoId)],
            'corteNovoValor' => ['required', 'integer', 'min:0'],
            'corteJustificativa' => ['nullable', 'string', 'max:2000'],
            'corteTipo' => ['required', Rule::in([Corte::TIPO_CORTE, Corte::TIPO_ADITIVO])],
        ]);

        DB::transaction(function (): void {
            $line = LoaPreenchimento::query()
                ->where('orcamento_id', $this->orcamentoId)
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
            ? 'Aditivo aplicado e linha do LOA atualizada.'
            : 'Corte aplicado e linha do LOA atualizada.');
        $this->closeCorteModal();
        $this->resetPage();
    }

    /**
     * @return Collection<int, array{unidade: Unidade, liberado_centavos: int, preenchido_centavos: int, diferenca_centavos: int}>
     */
    private function resumoPorUnidade(): Collection
    {
        return Unidade::query()
            ->orderBy('descricao')
            ->get()
            ->map(function (Unidade $u) {
                $lib = (int) ParametrizacaoSecretaria::query()
                    ->where('orcamento_id', $this->orcamentoId)
                    ->where('unidade_id', $u->id)
                    ->sum('valor_liberado');

                $pre = (int) LoaPreenchimento::query()
                    ->where('orcamento_id', $this->orcamentoId)
                    ->where('unidade_id', $u->id)
                    ->get()
                    ->sum(fn (LoaPreenchimento $l) => (int) $l->valor * 100);

                return [
                    'unidade' => $u,
                    'liberado_centavos' => $lib,
                    'preenchido_centavos' => $pre,
                    'diferenca_centavos' => $lib - $pre,
                ];
            })
            ->filter(fn (array $row) => $row['liberado_centavos'] > 0 || $row['preenchido_centavos'] > 0)
            ->values();
    }

    /**
     * @return Collection<int, array{classificacao: string, liberado_centavos: int, preenchido_centavos: int, diferenca_centavos: int}>
     */
    private function resumoPorClassificacao(): Collection
    {
        $params = ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)->get();
        $liberado = $params->groupBy(fn ($p) => $p->classificacao->value)
            ->map(fn ($group) => (int) $group->sum('valor_liberado'));

        $preenchidoPorClass = [];
        $preenchimentos = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
            ->with('natureza')
            ->get();

        foreach ($preenchimentos as $line) {
            $key = $this->classificacaoForLine($line);
            $preenchidoPorClass[$key] = ($preenchidoPorClass[$key] ?? 0) + ((int) $line->valor * 100);
        }

        $preenchido = collect($preenchidoPorClass);

        $keys = $liberado->keys()
            ->merge($preenchido->keys())
            ->unique()
            ->sort()
            ->values();

        return $keys->map(function (string $key) use ($liberado, $preenchido) {
            $lib = (int) ($liberado[$key] ?? 0);
            $pre = (int) ($preenchido[$key] ?? 0);

            return [
                'classificacao' => $key,
                'liberado_centavos' => $lib,
                'preenchido_centavos' => $pre,
                'diferenca_centavos' => $lib - $pre,
            ];
        });
    }

    private function totaisGlobais(): array
    {
        $lib = (int) ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)->sum('valor_liberado');
        $pre = (int) LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
            ->get()
            ->sum(fn (LoaPreenchimento $l) => (int) $l->valor * 100);

        return [
            'liberado_centavos' => $lib,
            'preenchido_centavos' => $pre,
            'diferenca_centavos' => $lib - $pre,
        ];
    }

    private function totaisFonte(int $fonteId, ?FonteRecurso $fonte = null): array
    {
        $fonte ??= FonteRecurso::find($fonteId);

        $lib = (int) ParametrizacaoSecretaria::query()
            ->where('orcamento_id', $this->orcamentoId)
            ->where('fonte_id', $fonteId)
            ->sum('valor_liberado');

        $pre = (int) LoaPreenchimento::query()
            ->where('orcamento_id', $this->orcamentoId)
            ->where('fonte_id', $fonteId)
            ->get()
            ->sum(fn (LoaPreenchimento $l) => (int) $l->valor * 100);

        $receita = $fonte
            ? app(ReceitaDisponivelService::class)
                ->totalReceitaCentavosPorCodigoFonte($this->orcamentoId, (string) $fonte->codigo)
            : 0;

        return [
            'receita_centavos' => $receita,
            'liberado_centavos' => $lib,
            'preenchido_centavos' => $pre,
            'diferenca_centavos' => $lib - $pre,
            'saldo_receita_centavos' => $receita - $pre,
        ];
    }

    /**
     * @return LengthAwarePaginator<int, LoaPreenchimento>
     */
    private function linhasPaginadas(): LengthAwarePaginator
    {
        $naturezaIdsClassificacao = $this->filtroClassificacao
            ? app(NaturezaClassificacaoService::class)
                ->naturezasPorClassificacao($this->filtroClassificacao)
                ->pluck('id')
            : null;

        return LoaPreenchimento::query()
            ->where('orcamento_id', $this->orcamentoId)
            ->when($this->filtroUnidadeId, fn ($q) => $q->where('unidade_id', $this->filtroUnidadeId))
            ->when($this->filtroFonteId, fn ($q) => $q->where('fonte_id', $this->filtroFonteId))
            ->when($this->filtroNaturezaId, fn ($q) => $q->where('natureza_id', $this->filtroNaturezaId))
            ->when($naturezaIdsClassificacao, fn ($q) => $q->whereIn('natureza_id', $naturezaIdsClassificacao))
            ->with(['unidade', 'subunidade', 'loaAcao', 'fonte', 'natureza', 'corte.admin'])
            ->orderBy('unidade_id')
            ->orderBy('subunidade_id')
            ->orderBy('id')
            ->paginate(25);
    }

    public function render()
    {
        $orcamento = Orcamento::find($this->orcamentoId);

        $linhas = $orcamento ? $this->linhasPaginadas() : null;

        $classificacaoRows = $orcamento ? $this->resumoPorClassificacao() : collect();
        $unidadeRows = $orcamento ? $this->resumoPorUnidade() : collect();
        $totais = $orcamento ? $this->totaisGlobais() : ['liberado_centavos' => 0, 'preenchido_centavos' => 0, 'diferenca_centavos' => 0];

        $unidadesFiltro = Unidade::query()->orderBy('descricao')->get();

        $fontesFiltro = FonteRecurso::query()
            ->whereIn('id', LoaPreenchimento::query()
                ->where('orcamento_id', $this->orcamentoId)
                ->select('fonte_id'))
            ->orderBy('codigo')
            ->get();

        $naturezasFiltro = \App\Models\Natureza::query()
            ->whereIn('id', LoaPreenchimento::query()
                ->where('orcamento_id', $this->orcamentoId)
                ->select('natureza_id'))
            ->orderBy('codigo')
            ->get();

        $classificacoesFiltro = ParametrizacaoClassificacao::cases();

        $fonteSelecionada = $this->filtroFonteId
            ? $fontesFiltro->firstWhere('id', $this->filtroFonteId)
                ?? FonteRecurso::find($this->filtroFonteId)
            : null;

        $totaisFonte = $orcamento && $this->filtroFonteId
            ? $this->totaisFonte((int) $this->filtroFonteId, $fonteSelecionada)
            : null;

        $cortesRegistrados = $orcamento
            ? Corte::query()
                ->where('orcamento_id', $this->orcamentoId)
                ->with(['loaPreenchimento.unidade', 'admin'])
                ->latest('updated_at')
                ->limit(50)
                ->get()
            : collect();

        return view('livewire.admin.cortes-orcamento', [
            'orcamento' => $orcamento,
            'linhas' => $linhas,
            'classificacaoRows' => $classificacaoRows,
            'unidadeRows' => $unidadeRows,
            'totais' => $totais,
            'unidadesFiltro' => $unidadesFiltro,
            'fontesFiltro' => $fontesFiltro,
            'naturezasFiltro' => $naturezasFiltro,
            'classificacoesFiltro' => $classificacoesFiltro,
            'fonteSelecionada' => $fonteSelecionada,
            'totaisFonte' => $totaisFonte,
            'cortesRegistrados' => $cortesRegistrados,
        ]);
    }
}
