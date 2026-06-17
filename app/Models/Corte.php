<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Corte extends Model implements AuditableContract
{
    use Auditable;

    protected $guarded = [];

    public const TIPO_CORTE = 'corte';

    public const TIPO_ADITIVO = 'aditivo';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor_original' => 'integer',
            'valor_cortado' => 'integer',
        ];
    }

    public function isAditivo(): bool
    {
        return $this->tipo === self::TIPO_ADITIVO;
    }

    public function delta(): int
    {
        return (int) $this->valor_cortado - (int) $this->valor_original;
    }

    public function orcamento(): BelongsTo
    {
        return $this->belongsTo(Orcamento::class);
    }

    public function loaPreenchimento(): BelongsTo
    {
        return $this->belongsTo(LoaPreenchimento::class, 'loa_preenchimento_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
