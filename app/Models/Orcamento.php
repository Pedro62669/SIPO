<?php

namespace App\Models;

use App\Enums\EnvioOrcamentoStatus;
use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Orcamento extends Model implements AuditableContract
{
    use Auditable;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ano' => 'integer',
            'tipo' => OrcamentoTipo::class,
            'status' => OrcamentoStatus::class,
            'periodo_ppa_inicio' => 'integer',
            'periodo_ppa_fim' => 'integer',
            'prazo_preenchimento' => 'date',
            'is_historico' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receitas(): HasMany
    {
        return $this->hasMany(Receita::class);
    }

    public function despesasImportadas(): HasMany
    {
        return $this->hasMany(DespesaImportada::class);
    }

    public function loaPreenchimentos(): HasMany
    {
        return $this->hasMany(LoaPreenchimento::class);
    }

    public function orcamentoPrazos(): HasMany
    {
        return $this->hasMany(OrcamentoPrazo::class);
    }

    public function cortes(): HasMany
    {
        return $this->hasMany(Corte::class);
    }

    public function regrasFonte(): HasMany
    {
        return $this->hasMany(RegraFonte::class);
    }

    public function fonteUnidadeRestricoes(): HasMany
    {
        return $this->hasMany(FonteUnidadeRestricao::class);
    }

    public function parametrizacoesSecretaria(): HasMany
    {
        return $this->hasMany(ParametrizacaoSecretaria::class);
    }

    public function regrasPercentual(): HasMany
    {
        return $this->hasMany(RegraPercentual::class);
    }

    public function loaAcoes(): HasMany
    {
        return $this->hasMany(LoaAcao::class);
    }

    public function enviosOrcamento(): HasMany
    {
        return $this->hasMany(EnvioOrcamento::class);
    }

    /**
     * Retorna o prazo efetivo de preenchimento para uma unidade:
     * prazo estendido da unidade (se houver) tem precedência sobre o prazo geral.
     */
    public function prazoFinalParaUnidade(?int $unidadeId): ?Carbon
    {
        $prazoUnidade = null;
        if ($unidadeId) {
            $prazoUnidade = $this->orcamentoPrazos()
                ->where('unidade_id', $unidadeId)
                ->value('prazo_estendido');
        }

        return $prazoUnidade ?? $this->prazo_preenchimento;
    }

    /**
     * IDs das unidades "envolvidas" no orçamento: as que receberam parametrização
     * (valor liberado) do admin para esta LOA.
     *
     * @return Collection<int, int>
     */
    public function unidadesEnvolvidasIds(): Collection
    {
        return $this->parametrizacoesSecretaria()
            ->whereNotNull('unidade_id')
            ->pluck('unidade_id')
            ->unique()
            ->values();
    }

    /**
     * Indica se a unidade participa deste orçamento, isto é, recebeu
     * parametrização (valor liberado) do admin. Unidades sem liberação não
     * devem ver nem preencher a LOA no painel — a LOA só aparece para as
     * secretarias efetivamente liberadas.
     */
    public function unidadeEnvolvida(?int $unidadeId): bool
    {
        if (! $unidadeId) {
            return false;
        }

        return $this->unidadesEnvolvidasIds()->contains($unidadeId);
    }

    /**
     * IDs das unidades envolvidas que ainda NÃO enviaram esta LOA.
     *
     * @return Collection<int, int>
     */
    public function unidadesPendentesEnvioIds(): Collection
    {
        $envolvidas = $this->unidadesEnvolvidasIds();
        if ($envolvidas->isEmpty()) {
            return $envolvidas;
        }

        $enviadas = $this->enviosOrcamento()
            ->where('status', EnvioOrcamentoStatus::Enviado)
            ->pluck('unidade_id')
            ->unique();

        return $envolvidas->reject(fn (int $id) => $enviadas->contains($id))->values();
    }

    /**
     * Indica se o prazo geral do orçamento já expirou.
     */
    public function prazoExpirado(): bool
    {
        return $this->prazo_preenchimento && today()->gt($this->prazo_preenchimento);
    }

    /**
     * Indica se o admin já pode encerrar (finalizar) este orçamento.
     * Regras: orçamento aberto (não histórico, não finalizado) E
     * (prazo expirado OU todas as unidades envolvidas já enviaram).
     */
    public function podeEncerrar(): bool
    {
        if ($this->is_historico) {
            return false;
        }

        if ($this->status !== OrcamentoStatus::Aberto) {
            return false;
        }

        if ($this->prazoExpirado()) {
            return true;
        }

        $envolvidas = $this->unidadesEnvolvidasIds();
        if ($envolvidas->isEmpty()) {
            return false;
        }

        return $this->unidadesPendentesEnvioIds()->isEmpty();
    }

    /**
     * Indica se uma unidade ainda pode editar o preenchimento desta LOA.
     * Regras: orçamento aberto, não histórico e dentro do prazo (geral ou estendido).
     */
    public function podeEditarPorUnidade(?int $unidadeId): bool
    {
        if ($this->is_historico) {
            return false;
        }

        if ($this->status !== OrcamentoStatus::Aberto) {
            return false;
        }

        $prazo = $this->prazoFinalParaUnidade($unidadeId);
        if ($prazo === null) {
            return true;
        }

        return today()->lte($prazo);
    }
}
