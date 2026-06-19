<?php

namespace Database\Seeders;

use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Recria os usuários das secretarias a partir da planilha (Documentos/usuarios.xlsx).
 *
 * - Todos como principal, exceto os 2 do Fundo da Habitação (tipo fundo).
 * - E-mail repetido em mais de uma pessoa → e-mail vazio + login por username.
 * - Senha padrão 123456 (apenas em usuários novos; não sobrescreve senha existente).
 *
 * Idempotente: reaproveita usuário por e-mail (ou nome+unidade quando sem e-mail).
 * Mapeia a secretaria por CÓDIGO da unidade, então funciona mesmo que os IDs
 * difiram entre ambientes.
 */
class UsuariosPlanilhaSeeder extends Seeder
{
    private const SENHA_PADRAO = '123456';

    public function run(): void
    {
        // [codigo_unidade, nome, e-mail bruto (ou null), é fundo da Habitação?]
        $entries = [
            [11, 'Inalbes Maria', 'agricultura@saogoncalo.mg.gov.br', false],
            [20, 'Gislaine de Fátima Martins Aurélio', 'gislaine.smct@saogoncalo.mg.gov.br', false],
            [20, 'Cesár Antônio de Sousa', 'cesar.smct@saogoncalo.mg.gov.br', false],
            [16, 'Cecília Fonseca', 'cecilia.cultura@saogoncalo.mg.gov.br', false],
            [16, 'Jéssica Souza dos Santos', 'cultura@saogoncalo.mg.gov.br', false],
            [18, 'Jaqueline Rodrigues', 'ouvidoria@saogoncalo.mg.gov.br', false],
            [18, 'Napoliana Aparecida', 'controladoria@saogoncalo.mg.gov.br', false],
            [17, 'Sofia Helena Dias dos Santos', 'desenvolimento@saogoncalo.mg.gov.br', false],
            [17, 'Marciana de Fátima Martins', 'gabinetesedec@saogoncalo.mg.gov.br', false],
            [7, 'Lucinda Imaculada de Barcelos Santos', 'educacao@saogoncalo.mg.gov.br', false],
            [7, 'Luciana Paula Ribeiro', 'lucianapmsg@yahoo.com.br', false],
            [7, 'Juliana Lopes Bicalho', null, false],
            [8, 'Joceline Maria Keles', 'jokeles@gmail.com', false],
            [8, 'Eliane de Fátima Souza', 'efs18439@gmail.com', false],
            [8, 'Gislaine Quaresma de Morais', 'gislaine.quaresmaa@gmail.com', false],
            [4, 'Júlio Couto', 'fazenda@saogoncalo.mg.gov.br', false],
            [23, 'Ananda Aparecida Gonçalves', 'nandaaagg25@gmail.com', false],
            [23, 'Sandra Mara Vaz', 'gabinete@saogoncalo.mg.gov.br', false],
            [1, 'Juliana Joyce Silva Lage', 'julllysilva@yahoo.com.br', false],
            [1, 'Ananda Aparecida Gonçalves Gomes', 'governo@saogoncalo.mg.gov.br', false],
            [24, 'Raquel Keles', 'raquelseguranca.2019@gmail.com', false],
            [24, 'Valesca Medrado', 'valescamedrado@yahoo.com.br', false],
            [10, 'Vanilda Maria Dias', 'meioambiente@saogoncalo.mg.gov.br', false],
            [5, 'Diego Barcelos', 'obras.secretario@saogoncalo.mg.gov.br', false],
            [5, 'Lorraine Santos', 'obras@saogoncalo.mg.gov.br', false],
            [6, 'Kelly Mara Braga Ribeiro', 'gestor.saude@saogoncalo.mg.gov.br', false],
            [15, 'Elksson Santos', null, false],
            [9, 'Paula Fernanda da Costa', 'acaosocial@saogoncalo.mg.gov.br', false],
            [13, 'Paula Fernanda da Costa', 'acaosocial@saogoncalo.mg.gov.br', false],
            [12, 'Fernanda da Conceição Lopes', 'acaosocial@saogoncalo.mg.gov.br', false],
            [26, 'Fernanda da Conceição Lopes', 'acaosocial@saogoncalo.mg.gov.br', false],
            [22, 'Fabiana Ribeiro Duarte Teixeira', 'acaosocial@saogoncalo.mg.gov.br', false],
            [9, 'Fernanda Mendes dos Santos', 'habitacao@saogoncalo.mg.gov.br', true],
            [9, 'Thaismara Cristina das Graças', 'habitacao@saogoncalo.mg.gov.br', true],
            [12, 'Maria Geralda Magna dos Santos', 'cras@saogoncalo.mg.gov.br', false],
            [12, 'Solange Fausta', 'cras@saogoncalo.mg.gov.br', false],
            [25, 'Thony Ângelo Ambrósio Medeiros', 'transporte.adm@saogoncalo.mg.gov.br', false],
        ];

        // Conta e-mails para detectar os repetidos (compartilhados por >1 pessoa).
        $norm = fn ($e) => $e === null ? null : strtolower(trim($e));
        $contagem = [];
        foreach ($entries as [$cod, $nome, $email, $hab]) {
            if ($e = $norm($email)) {
                $contagem[$e] = ($contagem[$e] ?? 0) + 1;
            }
        }

        $usados = [];
        $proximoUsername = function (string $nome) use (&$usados): string {
            $base = Str::slug($nome, '.') ?: 'usuario';
            $u = $base;
            $i = 1;
            while (isset($usados[$u]) || User::where('username', $u)->exists()) {
                $u = $base.'.'.(++$i);
            }
            $usados[$u] = true;

            return $u;
        };

        $criados = 0;
        $mantidos = 0;
        foreach ($entries as [$cod, $nome, $email, $habitacao]) {
            $nome = trim($nome);
            $unidade = Unidade::where('codigo', $cod)->first();
            if (! $unidade) {
                $this->command?->warn("Unidade código {$cod} não encontrada — pulando {$nome}.");

                continue;
            }

            $e = $norm($email);
            $emailFinal = ($e && $contagem[$e] === 1) ? $e : null;

            // Fundo da Habitação: vincula à subunidade-fundo da unidade.
            $subunidadeId = null;
            $ehPrincipal = true;
            if ($habitacao) {
                $sub = Subunidade::where('unidade_id', $unidade->id)
                    ->where('is_fundo', true)
                    ->where('descricao', 'like', '%HABITA%')
                    ->first();
                if ($sub) {
                    $subunidadeId = $sub->id;
                    $ehPrincipal = false;
                } else {
                    $this->command?->warn("Fundo da Habitação não encontrado na unidade {$cod} — {$nome} ficará como principal.");
                }
            }

            $existente = $emailFinal
                ? User::where('email', $emailFinal)->first()
                : User::where('name', $nome)->where('unidade_id', $unidade->id)->whereNull('email')->first();

            if ($existente) {
                // Garante o tipo correto (principal/fundo) sem mexer na senha.
                $existente->update([
                    'unidade_id' => $unidade->id,
                    'subunidade_id' => $subunidadeId,
                    'is_principal' => $ehPrincipal,
                    'active' => true,
                ]);
                if (! $existente->hasRole('usuario')) {
                    $existente->assignRole('usuario');
                }
                $mantidos++;

                continue;
            }

            $user = new User;
            $user->fill([
                'name' => $nome,
                'email' => $emailFinal,
                'username' => $emailFinal ? null : $proximoUsername($nome),
                'unidade_id' => $unidade->id,
                'subunidade_id' => $subunidadeId,
                'is_principal' => $ehPrincipal,
                'active' => true,
            ]);
            $user->password = self::SENHA_PADRAO;
            $user->email_verified_at = now();
            $user->save();
            $user->assignRole('usuario');
            $criados++;
        }

        $this->command?->info("Usuários da planilha: {$criados} criado(s), {$mantidos} já existente(s) ajustado(s). Senha padrão dos novos: ".self::SENHA_PADRAO);
    }
}
