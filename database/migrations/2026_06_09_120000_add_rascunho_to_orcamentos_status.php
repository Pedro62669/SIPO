<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE orcamentos MODIFY COLUMN status ENUM('rascunho', 'aberto', 'finalizado') NOT NULL DEFAULT 'aberto'");
    }

    public function down(): void
    {
        DB::statement("UPDATE orcamentos SET status = 'aberto' WHERE status = 'rascunho'");
        DB::statement("ALTER TABLE orcamentos MODIFY COLUMN status ENUM('aberto', 'finalizado') NOT NULL DEFAULT 'aberto'");
    }
};
