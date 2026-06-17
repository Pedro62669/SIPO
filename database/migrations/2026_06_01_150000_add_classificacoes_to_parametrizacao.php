<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE parametrizacoes_secretaria MODIFY COLUMN classificacao ENUM('geral','pessoal','juros_encargos','custeio','investimento','inversoes_financeiras','amortizacao_divida','reserva_contingencia','terceirizacao') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE parametrizacoes_secretaria MODIFY COLUMN classificacao ENUM('geral','custeio','pessoal','investimento','terceirizacao') NOT NULL");
    }
};
