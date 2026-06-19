<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements AuditableContract
{
    /** @use HasFactory<UserFactory> */
    use Auditable;
    use HasFactory;
    use HasRoles;
    use Notifiable;

    protected $guarded = [];

    /**
     * @var list<string>
     */
    protected $auditExclude = [
        'password',
        'remember_token',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
            'is_principal' => 'boolean',
        ];
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function subunidade(): BelongsTo
    {
        return $this->belongsTo(Subunidade::class);
    }

    /**
     * Usuário principal da secretaria: vê a LOA completa, envia e preenche a
     * parte da própria secretaria (sede / subunidades não-fundo). Usuários de
     * fundo (login por username, escopados a uma subunidade) retornam false.
     */
    public function ehPrincipal(): bool
    {
        return (bool) $this->is_principal;
    }

    /**
     * Subunidades que este usuário pode preencher na LOA.
     * - Principal: TODAS as subunidades da sua unidade (sede, departamentos e
     *   fundos) — ele vê e edita a LOA inteira antes de enviar.
     * - Fundo: apenas a própria subunidade.
     *
     * @return Collection<int, Subunidade>
     */
    public function subunidadesEditaveis(): Collection
    {
        if ($this->ehPrincipal()) {
            return $this->unidade
                ? $this->unidade->subunidades()->orderBy('codigo')->get()
                : new Collection;
        }

        return $this->subunidade ? new Collection([$this->subunidade]) : new Collection;
    }

    /**
     * Principal de secretaria sem nenhuma subunidade preenche no nível da
     * unidade (subunidade_id = null, "sede"). Fundos nunca operam neste nível.
     */
    public function preencheNivelUnidade(): bool
    {
        return $this->ehPrincipal()
            && $this->unidade !== null
            && $this->subunidadesEditaveis()->isEmpty();
    }
}
