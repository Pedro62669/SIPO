<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class ObrasUserSeeder extends Seeder
{
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'obras', 'guard_name' => 'web']);

        // Conta especial do setor de Obras: não pertence a nenhuma secretaria
        // (unidade_id nulo). Enxerga apenas o painel consolidado de obras.
        $obras = User::firstOrCreate(
            ['email' => 'obras@sipo.gov.br'],
            [
                'name' => 'Setor de Obras',
                'password' => bcrypt('sipo2026'),
                'active' => true,
                'is_principal' => false,
            ]
        );

        $obras->syncRoles(['obras']);
    }
}
