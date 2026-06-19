<?php

namespace App\Console\Commands;

use App\Models\Unidade;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Cria/atualiza os logins do novo modelo de acesso:
 *  - 1 usuário PRINCIPAL por secretaria (login por e-mail), que vê a LOA
 *    completa, preenche a sede e envia;
 *  - 1 usuário de FUNDO por subunidade marcada como fundo (login por username,
 *    sem e-mail), restrito ao seu fundo.
 *
 * Idempotente: reaproveita usuários existentes da secretaria como principal e
 * casa fundos por username/(unidade, subunidade). Sem --force só mostra a prévia.
 */
class GerarLoginsSecretariasFundos extends Command
{
    protected $signature = 'sipo:gerar-logins
                            {--force : Aplica as alterações (sem isso, apenas mostra a prévia)}
                            {--senha=sipo2026 : Senha padrão dos logins criados}';

    protected $description = 'Gera um login principal (e-mail) por secretaria e um login de fundo (usuário) por subunidade-fundo. Idempotente.';

    private const DOMINIO = '@saogoncalo.mg.gov.br';

    public function handle(): int
    {
        $force = (bool) $this->option('force');
        $senha = (string) $this->option('senha');

        $unidades = Unidade::with(['subunidades' => fn ($q) => $q->where('is_fundo', true)->orderBy('codigo')])
            ->orderBy('codigo')
            ->get();

        $emailsUsados = [];
        $rows = [];

        foreach ($unidades as $unidade) {
            // -------- Principal (login por e-mail) --------
            $email = $this->emailUnico($unidade, $emailsUsados);

            $principal = User::where('unidade_id', $unidade->id)
                ->where(fn ($q) => $q->where('is_principal', true)->orWhereNull('subunidade_id'))
                ->orderByDesc('is_principal')
                ->first()
                ?? User::where('email', $email)->first();

            $acao = $principal ? 'reaproveitado' : 'criado';

            if ($force) {
                $novo = $principal === null;
                $principal ??= new User;
                $principal->fill([
                    'name' => $principal->name ?: $unidade->descricao,
                    'email' => $email,
                    'username' => null,
                    'unidade_id' => $unidade->id,
                    'subunidade_id' => null,
                    'is_principal' => true,
                    'active' => true,
                ]);
                if ($novo) {
                    $principal->password = $senha; // cast 'hashed' aplica o hash
                }
                $principal->email_verified_at ??= now();
                $principal->save();
                if (! $principal->hasRole('usuario')) {
                    $principal->assignRole('usuario');
                }
            }

            $rows[] = [$unidade->codigo, 'Principal', $email, '—', $acao];

            // -------- Fundos (login por username) --------
            foreach ($unidade->subunidades as $fundo) {
                $username = 'fundo.'.$unidade->codigo.'.'.$fundo->codigo;

                $userFundo = User::where('username', $username)->first()
                    ?? User::where('unidade_id', $unidade->id)->where('subunidade_id', $fundo->id)->first();

                $acaoFundo = $userFundo ? 'reaproveitado' : 'criado';

                if ($force) {
                    $novoFundo = $userFundo === null;
                    $userFundo ??= new User;
                    $userFundo->fill([
                        'name' => $fundo->descricao,
                        'email' => null,
                        'username' => $username,
                        'unidade_id' => $unidade->id,
                        'subunidade_id' => $fundo->id,
                        'is_principal' => false,
                        'active' => true,
                    ]);
                    if ($novoFundo) {
                        $userFundo->password = $senha;
                    }
                    $userFundo->save();
                    if (! $userFundo->hasRole('usuario')) {
                        $userFundo->assignRole('usuario');
                    }
                }

                $rows[] = [$unidade->codigo, 'Fundo', $username, $fundo->descricao, $acaoFundo];
            }
        }

        $this->table(['Unidade', 'Tipo', 'Login', 'Fundo', 'Ação'], $rows);

        if ($force) {
            $this->info(count($rows).' login(s) processado(s). Senha padrão dos novos: "'.$senha.'" — oriente a troca no primeiro acesso.');
        } else {
            $this->newLine();
            $this->warn('Prévia (dry-run) — nada foi alterado. Rode com --force para aplicar.');
        }

        return self::SUCCESS;
    }

    /**
     * E-mail do principal a partir do nome da secretaria, garantindo unicidade
     * (acrescenta o código da unidade em caso de colisão).
     *
     * @param  array<string, true>  $usados
     */
    private function emailUnico(Unidade $unidade, array &$usados): string
    {
        $base = Str::slug($unidade->descricao, '.') ?: ('unidade.'.$unidade->codigo);
        $email = $base.self::DOMINIO;

        $colideOutraUnidade = isset($usados[$email])
            || User::where('email', $email)->where('unidade_id', '!=', $unidade->id)->exists();

        if ($colideOutraUnidade) {
            $email = $base.'.'.$unidade->codigo.self::DOMINIO;
        }

        $usados[$email] = true;

        return $email;
    }
}
