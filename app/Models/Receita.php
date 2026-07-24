<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Receita extends Model implements AuditableContract
{
    use Auditable;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valor' => 'integer',
            'eh_deducao' => 'boolean',
            'percentual_projecao' => 'decimal:2',
            'valor_projetado' => 'integer',
        ];
    }

    public function orcamento(): BelongsTo
    {
        return $this->belongsTo(Orcamento::class);
    }

    public function ehDeducaoEfetiva(): bool
    {
        return $this->eh_deducao
            || (int) $this->valor < 0
            || self::descricaoIndicaDeducao((string) $this->descricao);
    }

    public static function descricaoIndicaDeducao(string $descricao): bool
    {
        $normalizada = Str::of($descricao)->ascii()->lower()->squish()->toString();

        return str_contains($normalizada, 'deducao');
    }
}
