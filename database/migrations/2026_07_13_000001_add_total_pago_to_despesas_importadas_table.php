<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('despesas_importadas') || Schema::hasColumn('despesas_importadas', 'total_pago')) {
            return;
        }

        Schema::table('despesas_importadas', function (Blueprint $table) {
            $table->bigInteger('total_pago')->default(0)->after('pago');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('despesas_importadas') || ! Schema::hasColumn('despesas_importadas', 'total_pago')) {
            return;
        }

        Schema::table('despesas_importadas', function (Blueprint $table) {
            $table->dropColumn('total_pago');
        });
    }
};
