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
        // Só o usuário principal vê a LOA completa montada e a envia.
        // Usuários de fundo preenchem apenas a sua parte.
        abort_unless(auth()->user()?->ehPrincipal(), 403);

        $this->orcamentoId = $orcamentoId;
    }

    public function enviar(): void
    {
        abort_unless(auth()->user()?->ehPrincipal(), 403);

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
                'label' => $sub->rotulo,
            ];
        })->filter(fn ($row) => $row['acoes_pendentes']->isNotEmpty())
            ->values();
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

    public function render()
    {
        $unidadeId = auth()->user()->unidade_id;
        $orcamento = Orcamento::find($this->orcamentoId);

        $params = collect();
        $preenchimentos = collect();
        $totalLiberado = 0;
        $totalPreenchido = 0;
        $rows = collect();

        if ($unidadeId) {
            $params = ParametrizacaoSecretaria::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidadeId)
                ->get();
            $totalLiberado = (int) $params->sum('valor_liberado');

            $preenchimentos = LoaPreenchimento::where('orcamento_id', $this->orcamentoId)
                ->where('unidade_id', $unidadeId)
                ->with(['natureza', 'fonte', 'subunidade'])
                ->get();
            $totalPreenchido = (int) $preenchimentos->sum(fn ($l) => (int) $l->valor * 100);

            // Liberado por classificação e por classificação|fonte
            $liberadoPorCls = $params->groupBy(fn ($p) => $p->classificacao->value)
                ->map(fn ($g) => (int) $g->sum('valor_liberado'));
            $liberadoPorClsFonte = $params->groupBy(fn ($p) => $p->classificacao->value.'|'.$p->fonte_id)
                ->map(fn ($g) => (int) $g->sum('valor_liberado'));

            // Preenchido por classificação e por classificação|fonte
            $preenchidoPorCls = [];
            $preenchidoPorClsFonte = [];
            foreach ($preenchimentos as $line) {
                $cls = $this->classificacaoForLine($line);
                $preenchidoPorCls[$cls] = ($preenchidoPorCls[$cls] ?? 0) + ((int) $line->valor * 100);
                $preenchidoPorClsFonte[$cls.'|'.$line->fonte_id] = ($preenchidoPorClsFonte[$cls.'|'.$line->fonte_id] ?? 0) + ((int) $line->valor * 100);
            }
            $preenchidoPorCls = collect($preenchidoPorCls);
            $preenchidoPorClsFonte = collect($preenchidoPorClsFonte);

            $allFonteIds = $params->pluck('fonte_id')
                ->merge($preenchimentos->pluck('fonte_id'))
                ->filter()->unique();
            $fontes = FonteRecurso::whereIn('id', $allFonteIds)->get()->keyBy('id');

            $clsKeys = $liberadoPorCls->keys()
                ->merge($preenchidoPorCls->keys())
                ->unique()->sort()->values();

            $rows = $clsKeys->map(function (string $cls) use ($liberadoPorCls, $preenchidoPorCls, $liberadoPorClsFonte, $preenchidoPorClsFonte, $fontes) {
                $lib = (int) ($liberadoPorCls[$cls] ?? 0);
                $pre = (int) ($preenchidoPorCls[$cls] ?? 0);

                $libFonteIds = $liberadoPorClsFonte->keys()
                    ->filter(fn ($k) => str_starts_with($k, $cls.'|'))
                    ->map(fn ($k) => (int) explode('|', $k, 2)[1]);
                $preFonteIds = $preenchidoPorClsFonte->keys()
                    ->filter(fn ($k) => str_starts_with($k, $cls.'|'))
                    ->map(fn ($k) => (int) explode('|', $k, 2)[1]);

                $fonteDetails = $libFonteIds->merge($preFonteIds)->filter()->unique()
                    ->map(function ($fonteId) use ($cls, $liberadoPorClsFonte, $preenchidoPorClsFonte, $fontes) {
                        $fonte = $fontes->get($fonteId);
                        $fLib = (int) ($liberadoPorClsFonte[$cls.'|'.$fonteId] ?? 0);
                        $fPre = (int) ($preenchidoPorClsFonte[$cls.'|'.$fonteId] ?? 0);

                        return [
                            'fonte_id' => $fonteId,
                            'codigo' => $fonte?->codigo ?? '—',
                            'descricao' => $fonte?->descricao ?? 'Fonte não encontrada',
                            'liberado_centavos' => $fLib,
                            'preenchido_centavos' => $fPre,
                            'diferenca_centavos' => $fLib - $fPre,
                        ];
                    })->sortBy('codigo')->values();

                return [
                    'classificacao' => $cls,
                    'liberado_centavos' => $lib,
                    'preenchido_centavos' => $pre,
                    'diferenca_centavos' => $lib - $pre,
                    'fontes' => $fonteDetails,
                ];
            });
        }

        $envio = $unidadeId
            ? EnvioOrcamento::where('orcamento_id', $this->orcamentoId)->where('unidade_id', $unidadeId)->first()
            : null;

        $pendencias = $unidadeId ? $this->subunidadesComPendencia($unidadeId) : collect();
        $preenchimentoCompleto = $pendencias->isEmpty() && $preenchimentos->isNotEmpty();

        return view('livewire.usuario.enviar-orcamento', [
            'orcamento' => $orcamento,
            'unidade' => auth()->user()->unidade,
            'rows' => $rows,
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
