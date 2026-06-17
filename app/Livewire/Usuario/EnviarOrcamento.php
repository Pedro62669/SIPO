<?php

namespace App\Livewire\Usuario;

use App\Enums\EnvioOrcamentoStatus;
use App\Enums\LoaAcaoStatus;
use App\Enums\ParametrizacaoClassificacao;
use App\Livewire\Concerns\EnforceLoaEditavel;
use App\Models\EnvioOrcamento;
use App\Models\FonteRecurso;
use App\Models\LoaAcao;
use App\Models\LoaPreenchimento;
use App\Models\Orcamento;
use App\Models\ParametrizacaoSecretaria;
use App\Models\Subunidade;
use App\Services\NaturezaClassificacaoService;
use Livewire\Component;

class EnviarOrcamento extends Component
{
    use EnforceLoaEditavel;

    public int $orcamentoId;

    public function mount(int $orcamentoId): void
    {
        $this->orcamentoId = $orcamentoId;
    }

    public function enviar(): void
    {
        $unidadeId = auth()->user()->unidade_id;
        if (! $unidadeId) {
            session()->flash('error', 'Usuário sem unidade vinculada.');

            return;
        }

        if ($this->bloquearSeForaDoPrazo()) {
            return;
        }

        $pendencias = $this->subunidadesComPendencia($unidadeId);
        if ($pendencias->isNotEmpty()) {
            session()->flash(
                'error',
                'Preencha ao menos uma linha em todas as ações antes de enviar. '
                .'Subunidades com pendência: '.$pendencias->pluck('label')->implode('; ').'.'
            );

            return;
        }

        $envioExistente = EnvioOrcamento::where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->first();
        $eraReenvio = $envioExistente?->status === EnvioOrcamentoStatus::Enviado;

        EnvioOrcamento::updateOrCreate(
            [
                'orcamento_id' => $this->orcamentoId,
                'unidade_id' => $unidadeId,
            ],
            [
                'status' => EnvioOrcamentoStatus::Enviado,
                'enviado_em' => now(),
                'user_id' => auth()->id(),
            ]
        );

        session()->flash(
            'status',
            $eraReenvio ? 'Orçamento reenviado com sucesso.' : 'Orçamento enviado com sucesso.'
        );
    }

    /**
     * Retorna, por subunidade do usuário, a lista de ações ativas que ainda
     * não receberam nenhuma linha de preenchimento. Cada item:
     *   ['subunidade' => Subunidade, 'acoes' => Collection<string>, 'label' => string]
     */
    private function subunidadesComPendencia(int $unidadeId): \Illuminate\Support\Collection
    {
        $subunidades = Subunidade::where('unidade_id', $unidadeId)
            ->orderBy('codigo')
            ->get();

        $acoes = LoaAcao::where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->whereNot('status', LoaAcaoStatus::Excluida)
            ->get(['id', 'nome', 'subunidade_id']);

        $acoesComLinhasIds = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
            ->where('unidade_id', $unidadeId)
            ->pluck('loa_acao_id')
            ->unique();

        return $subunidades->map(function ($sub) use ($acoes, $acoesComLinhasIds) {
            $acoesSub = $acoes->where('subunidade_id', $sub->id);
            $pendentes = $acoesSub->whereNotIn('id', $acoesComLinhasIds)->pluck('nome')->values();

            return [
                'subunidade' => $sub,
                'total_acoes' => $acoesSub->count(),
                'acoes_pendentes' => $pendentes,
                'label' => trim(($sub->codigo ? $sub->codigo.' — ' : '').$sub->descricao),
            ];
        })->filter(fn ($row) => $row['acoes_pendentes']->isNotEmpty())
            ->values();
    }

    private function classificacaoForLine(LoaPreenchimento $line): string
    {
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

        $slug = app(NaturezaClassificacaoService::class)->classificacaoSlug($line->natureza);
        if ($slug !== null) {
            return $slug;
        }

        $raw = $line->natureza?->classificacao;
        if (is_string($raw) && ($enum = ParametrizacaoClassificacao::tryFrom($raw))) {
            return $enum->value;
        }

        return 'outros';
    }

    public function render()
    {
        $unidadeId = auth()->user()->unidade_id;
        $orcamento = Orcamento::find($this->orcamentoId);

        $liberado = collect();
        $totalLiberado = 0;
        if ($unidadeId) {
            $params = ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidadeId)
                ->get();
            $liberado = $params->groupBy(fn ($p) => $p->classificacao->value)
                ->map(fn ($group) => (int) $group->sum('valor_liberado'));
            $totalLiberado = (int) $params->sum('valor_liberado');
        }

        $preenchimentos = collect();
        $preenchidoPorClass = [];
        if ($unidadeId) {
            $preenchimentos = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidadeId)
                ->with(['natureza', 'fonte', 'subunidade'])
                ->get();

            // valor_liberado (parametrização) está em centavos; LoaPreenchimento.valor em reais inteiros.
            foreach ($preenchimentos as $line) {
                $key = $this->classificacaoForLine($line);
                $preenchidoPorClass[$key] = ($preenchidoPorClass[$key] ?? 0) + ((int) $line->valor * 100);
            }
        }

        $preenchido = collect($preenchidoPorClass);
        $totalPreenchido = (int) $preenchimentos->sum(fn (LoaPreenchimento $line) => (int) $line->valor * 100);

        $keys = $liberado->keys()
            ->merge($preenchido->keys())
            ->unique()
            ->sort()
            ->values();

        $rows = $keys->map(function (string $key) use ($liberado, $preenchido) {
            $lib = (int) ($liberado[$key] ?? 0);
            $pre = (int) ($preenchido[$key] ?? 0);

            return [
                'classificacao' => $key,
                'liberado_centavos' => $lib,
                'preenchido_centavos' => $pre,
                'diferenca_centavos' => $lib - $pre,
            ];
        });

        $envio = null;
        if ($unidadeId) {
            $envio = EnvioOrcamento::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidadeId)
                ->first();
        }

        // Resumo por fonte (em centavos): liberado vem da parametrização, preenchido vem das linhas da LOA.
        $fonteRows = collect();
        if ($unidadeId) {
            $liberadoPorFonte = ($params ?? collect())
                ->groupBy('fonte_id')
                ->map(fn ($g) => (int) $g->sum('valor_liberado'));

            $preenchidoPorFonte = $preenchimentos
                ->groupBy('fonte_id')
                ->map(fn ($g) => (int) $g->sum(fn ($line) => (int) $line->valor * 100));

            $fonteIds = $liberadoPorFonte->keys()
                ->merge($preenchidoPorFonte->keys())
                ->filter()
                ->unique();

            $fontes = FonteRecurso::whereIn('id', $fonteIds)->get()->keyBy('id');

            $fonteRows = $fonteIds
                ->map(function ($fonteId) use ($liberadoPorFonte, $preenchidoPorFonte, $fontes) {
                    $fonte = $fontes->get($fonteId);
                    $lib = (int) ($liberadoPorFonte[$fonteId] ?? 0);
                    $pre = (int) ($preenchidoPorFonte[$fonteId] ?? 0);

                    return [
                        'fonte_id' => $fonteId,
                        'codigo' => $fonte?->codigo ?? '—',
                        'descricao' => $fonte?->descricao ?? 'Fonte não encontrada',
                        'liberado_centavos' => $lib,
                        'preenchido_centavos' => $pre,
                        'diferenca_centavos' => $lib - $pre,
                    ];
                })
                ->sortBy('codigo')
                ->values();
        }

        $pendencias = $unidadeId ? $this->subunidadesComPendencia($unidadeId) : collect();
        $preenchimentoCompleto = $pendencias->isEmpty() && $preenchimentos->isNotEmpty();

        return view('livewire.usuario.enviar-orcamento', [
            'orcamento' => $orcamento,
            'unidade' => auth()->user()->unidade,
            'rows' => $rows,
            'fonteRows' => $fonteRows,
            'totalLiberadoCentavos' => $totalLiberado,
            'totalPreenchidoCentavos' => $totalPreenchido,
            'envio' => $envio,
            'podeEditar' => $this->podeEditarLoa(),
            'prazoFinal' => $this->prazoFinalLoa(),
            'pendencias' => $pendencias,
            'preenchimentoCompleto' => $preenchimentoCompleto,
        ]);
    }
}
