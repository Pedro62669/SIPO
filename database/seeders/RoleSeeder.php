<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'usuario', 'guard_name' => 'web']);
        // Setor de Obras: acesso somente-leitura ao painel consolidado de obras
        // de todas as secretarias (naturezas 4.4.x.51 e 4.4.x.61).
        Role::firstOrCreate(['name' => 'obras', 'guard_name' => 'web']);
    }
}
