<?php

namespace App\Console\Commands;

use App\Models\Subunidade;
use Illuminate\Console\Command;

class NomearSubunidadesPlaceholder extends Command
{
    protected $signature = 'sipo:nomear-placeholders
                            {--force : Aplica as alterações (sem isso, apenas mostra a prévia)}';

    protected $description = 'Renomeia subunidades placeholder (código 0 com descrição vazia/"Subunidade 0") para o nome da própria secretaria. Não apaga nada.';

    public function handle(): int
    {
        $placeholders = Subunidade::query()
            ->where('codigo', 0)
            ->where(function ($q) {
                $q->whereNull('descricao')
                    ->orWhereRaw("TRIM(descricao) = ''")
                    ->orWhere('descricao', 'Subunidade 0');
            })
            ->with('unidade')
            ->orderBy('unidade_id')
            ->get();

        if ($placeholders->isEmpty()) {
            $this->info('Nenhum placeholder de subunidade para renomear.');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');
        $rows = [];

        foreach ($placeholders as $s) {
            $novoNome = $s->unidade?->descricao ?? ('Unidade '.$s->unidade_id);
            $rows[] = [
                $s->id,
                $s->unidade_id,
                '"'.($s->descricao ?? '').'"',
                $novoNome,
            ];

            if ($force) {
                $s->update(['descricao' => $novoNome]);
            }
        }

        $this->table(['Sub ID', 'Unidade', 'Antes', 'Depois'], $rows);

        if ($force) {
            $this->info(count($rows).' subunidade(s) renomeada(s).');
        } else {
            $this->newLine();
            $this->warn('Prévia (dry-run) — nada foi alterado. Rode com --force para aplicar.');
        }

        return self::SUCCESS;
    }
}
