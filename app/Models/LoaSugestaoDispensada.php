<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoaSugestaoDispensada extends Model
{
    protected $table = 'loa_sugestoes_dispensadas';

    protected $guarded = [];

    public function orcamento(): BelongsTo
    {
        return $this->belongsTo(Orcamento::class);
    }

    public function loaAcao(): BelongsTo
    {
        return $this->belongsTo(LoaAcao::class, 'loa_acao_id');
    }

    public function natureza(): BelongsTo
    {
        return $this->belongsTo(Natureza::class);
    }

    public function fonte(): BelongsTo
    {
        return $this->belongsTo(FonteRecurso::class, 'fonte_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
