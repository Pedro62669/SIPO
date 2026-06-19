<?php

namespace App\Console\Commands;

use App\Models\DespesaImportada;
use App\Models\FonteRecurso;
use App\Models\LoaAcao;
use App\Models\LoaPreenchimento;
use App\Models\LoaSugestaoDispensada;
use App\Models\ParametrizacaoSecretaria;
use App\Models\RegraPercentual;
use App\Models\Subunidade;
use App\Support\ImportacaoDadoValidator;
use Illuminate\Console\Command;

class LimparDadosImportacaoInvalidos extends Command
{
    protected $signature = 'sipo:limpar-dados-importacao-invalidos
                            {--dry-run : Apenas lista, não exclui}
                            {--force : Exclui registros inválidos sem vínculos}
                            {--tabela= : subunidades, fontes ou todas (padrão: todas)}';

    protected $description = 'Remove subunidades e fontes criadas com dados monetários por erro de importação';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $tabela = $this->option('tabela') ?: 'todas';

        if (! $dryRun && ! $force) {
            $this->warn('Use --dry-run para ver o que seria removido ou --force para excluir apenas os sem vínculos.');

            return self::FAILURE;
        }

        $ok = true;

        if (in_array($tabela, ['todas', 'subunidades'], true)) {
            $ok = $this->limparSubunidades($dryRun, $force) && $ok;
        }

        if (in_array($tabela, ['todas', 'fontes'], true)) {
            $ok = $this->limparFontes($dryRun, $force) && $ok;
        }

        if (! in_array($tabela, ['todas', 'subunidades', 'fontes'], true)) {
            $this->error('Opção --tabela inválida. Use: subunidades, fontes ou todas.');

            return self::FAILURE;
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    private function limparSubunidades(bool $dryRun, bool $force): bool
    {
        $this->info('=== Subunidades ===');

        $invalidas = Subunidade::query()
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Subunidade $s) => ImportacaoDadoValidator::pareceValorMonetario($s->descricao));

        if ($invalidas->isEmpty()) {
            $this->line('Nenhuma subunidade inválida.');

            return true;
        }

        return $this->processarExclusoes(
            $invalidas,
            $dryRun,
            $force,
            fn (Subunidade $s) => $this->contarVinculosSubunidade($s->id),
            fn (Subunidade $s) => [$s->id, $s->unidade_id, $s->codigo, $s->descricao],
            ['ID', 'Unidade', 'Código', 'Descrição'],
            'subunidade'
        );
    }

    private function limparFontes(bool $dryRun, bool $force): bool
    {
        $this->newLine();
        $this->info('=== Fontes de recurso ===');

        $invalidas = FonteRecurso::query()
            ->orderByDesc('id')
            ->get()
            ->filter(fn (FonteRecurso $f) => ImportacaoDadoValidator::fonteRecursoInvalida($f->codigo, $f->descricao));

        if ($invalidas->isEmpty()) {
            $this->line('Nenhuma fonte inválida.');

            return true;
        }

        return $this->processarExclusoes(
            $invalidas,
            $dryRun,
            $force,
            fn (FonteRecurso $f) => $this->contarVinculosFonte($f->id),
            fn (FonteRecurso $f) => [$f->id, $f->codigo, $f->descricao],
            ['ID', 'Código', 'Descrição'],
            'fonte'
        );
    }

    /**
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  \Illuminate\Support\Collection<int, T>  $invalidas
     * @param  callable(T): array{total: int}  $contarVinculos
     * @param  callable(T): array<int, mixed>  $linhaTabela
     */
    private function processarExclusoes(
        $invalidas,
        bool $dryRun,
        bool $force,
        callable $contarVinculos,
        callable $linhaTabela,
        array $headers,
        string $rotulo
    ): bool {
        $this->line("Encontrado(s): {$invalidas->count()} {$rotulo}(s) inválido(s).");

        $semVinculos = collect();
        $comVinculos = 0;

        $rows = $invalidas->map(function ($item) use ($contarVinculos, $linhaTabela, &$semVinculos, &$comVinculos) {
            $refs = $contarVinculos($item);
            if ($refs['total'] === 0) {
                $semVinculos->push($item);
            } else {
                $comVinculos++;
            }

            return array_merge($linhaTabela($item), [$refs['total']]);
        });

        $this->table(array_merge($headers, ['Vínculos']), $rows->all());
        $this->line("Sem vínculos: {$semVinculos->count()} | Com vínculos: {$comVinculos}");

        if ($dryRun) {
            $this->comment('Dry-run: nada excluído.');

            return true;
        }

        $excluidas = 0;
        foreach ($semVinculos as $item) {
            $item->delete();
            $excluidas++;
        }

        $this->info("{$excluidas} {$rotulo}(s) excluído(s).");

        if ($comVinculos > 0) {
            $this->warn("{$comVinculos} {$rotulo}(s) com vínculos mantidos — apague despesas/LOA do orçamento e rode de novo.");
        }

        return true;
    }

    /**
     * @return array{despesas: int, loa_acoes: int, preenchimentos: int, parametrizacoes: int, sugestoes: int, total: int}
     */
    private function contarVinculosSubunidade(int $subunidadeId): array
    {
        $despesas = DespesaImportada::where('subunidade_id', $subunidadeId)->count();
        $loaAcoes = LoaAcao::where('subunidade_id', $subunidadeId)->count();
        $preenchimentos = LoaPreenchimento::where('subunidade_id', $subunidadeId)->count();
        $parametrizacoes = ParametrizacaoSecretaria::where('subunidade_id', $subunidadeId)->count();
        $sugestoes = LoaSugestaoDispensada::where('subunidade_id', $subunidadeId)->count();
        $total = $despesas + $loaAcoes + $preenchimentos + $parametrizacoes + $sugestoes;

        return compact('despesas', 'loaAcoes', 'preenchimentos', 'parametrizacoes', 'sugestoes', 'total');
    }

    /**
     * @return array{despesas: int, preenchimentos: int, parametrizacoes: int, sugestoes: int, regras: int, total: int}
     */
    private function contarVinculosFonte(int $fonteId): array
    {
        $despesas = DespesaImportada::where('fonte_id', $fonteId)->count();
        $preenchimentos = LoaPreenchimento::where('fonte_id', $fonteId)->count();
        $parametrizacoes = ParametrizacaoSecretaria::where('fonte_id', $fonteId)->count();
        $sugestoes = LoaSugestaoDispensada::where('fonte_id', $fonteId)->count();
        $regras = RegraPercentual::where('fonte_id', $fonteId)->count();
        $total = $despesas + $preenchimentos + $parametrizacoes + $sugestoes + $regras;

        return compact('despesas', 'preenchimentos', 'parametrizacoes', 'sugestoes', 'regras', 'total');
    }
}
