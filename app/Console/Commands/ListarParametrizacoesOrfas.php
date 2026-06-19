<?php

namespace App\Console\Commands;

use App\Models\ParametrizacaoSecretaria;
use App\Models\Subunidade;
use App\Models\Unidade;
use Illuminate\Console\Command;

class ListarParametrizacoesOrfas extends Command
{
    protected $signature = 'sipo:orfas
                            {--orcamento= : Filtra por um orçamento específico}
                            {--delete : Exclui as parametrizações órfãs encontradas}';

    protected $description = 'Lista parametrizações sem subunidade em unidades que possuem subunidades (valor "órfão" que não aparece em nenhuma tela de preenchimento)';

    public function handle(): int
    {
        $query = ParametrizacaoSecretaria::query()->whereNull('subunidade_id');

        if ($orcamentoId = $this->option('orcamento')) {
            $query->where('orcamento_id', (int) $orcamentoId);
        }

        $nulas = $query
            ->with('unidade')
            ->orderBy('orcamento_id')
            ->orderBy('unidade_id')
            ->get();

        // Uma parametrização nula só fica INVISÍVEL (órfã de fato) quando TODAS as
        // subunidades da unidade têm parametrização própria — aí nenhuma cai no
        // fallback do nulo. Se ao menos uma subunidade não tem específica, o valor
        // nulo aparece no preenchimento dessa subunidade, então não é órfão.
        $orfas = $nulas->filter(function (ParametrizacaoSecretaria $p) {
            $subIds = Subunidade::where('unidade_id', $p->unidade_id)->pluck('id');

            if ($subIds->isEmpty()) {
                return false; // unidade sem subunidades: nulo é o caminho normal
            }

            $subsComParamEspecifica = ParametrizacaoSecretaria::query()
                ->where('orcamento_id', $p->orcamento_id)
                ->where('unidade_id', $p->unidade_id)
                ->whereNotNull('subunidade_id')
                ->distinct()
                ->pluck('subunidade_id');

            // Órfã só se todas as subunidades têm parametrização específica.
            return $subIds->every(fn ($id) => $subsComParamEspecifica->contains($id));
        })->values();

        if ($orfas->isEmpty()) {
            $this->info('Nenhuma parametrização órfã de verdade encontrada.');
            $this->line('('.$nulas->count().' parametrização(ões) sem subunidade existem, mas aparecem via fallback — não são órfãs.)');

            return self::SUCCESS;
        }

        $this->warn($orfas->count().' parametrização(ões) órfã(s) encontrada(s):');
        $this->newLine();

        $this->table(
            ['ID', 'Orçamento', 'Unidade', 'Fonte', 'Classificação', 'Valor liberado'],
            $orfas->map(fn (ParametrizacaoSecretaria $p) => [
                $p->id,
                $p->orcamento_id,
                ($p->unidade?->descricao ?? '#'.$p->unidade_id),
                $p->fonte_id,
                $p->classificacao->value,
                'R$ '.number_format($p->valor_liberado / 100, 2, ',', '.'),
            ])->all()
        );

        $total = (int) $orfas->sum('valor_liberado');
        $this->line('Total órfão: <fg=yellow>R$ '.number_format($total / 100, 2, ',', '.').'</>');

        if (! $this->option('delete')) {
            $this->newLine();
            $this->line('Para excluir todas, rode novamente com <fg=cyan>--delete</>.');
            $this->line('Ou corrija pela tela: Parametrização → Valores por Secretaria → Editar (atribuir subunidade).');

            return self::SUCCESS;
        }

        if (! $this->confirm('Excluir as '.$orfas->count().' parametrização(ões) órfã(s) listada(s)?', false)) {
            $this->info('Nada foi excluído.');

            return self::SUCCESS;
        }

        $ids = $orfas->pluck('id')->all();
        $deletadas = ParametrizacaoSecretaria::whereIn('id', $ids)->delete();

        $this->info($deletadas.' parametrização(ões) órfã(s) excluída(s).');

        return self::SUCCESS;
    }
}
