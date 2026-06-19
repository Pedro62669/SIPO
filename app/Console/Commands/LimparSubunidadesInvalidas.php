<?php

namespace App\Console\Commands;

/**
 * @deprecated Use sipo:limpar-dados-importacao-invalidos
 */
class LimparSubunidadesInvalidas extends LimparDadosImportacaoInvalidos
{
    protected $signature = 'sipo:limpar-subunidades-invalidas
                            {--dry-run : Apenas lista, não exclui}
                            {--force : Exclui subunidades inválidas sem vínculos}';

    protected $description = '[Legado] Use sipo:limpar-dados-importacao-invalidos --tabela=subunidades';

    public function handle(): int
    {
        $this->warn('Comando legado. Preferir: php artisan sipo:limpar-dados-importacao-invalidos --tabela=subunidades');
        $this->input->setOption('tabela', 'subunidades');

        return parent::handle();
    }
}
