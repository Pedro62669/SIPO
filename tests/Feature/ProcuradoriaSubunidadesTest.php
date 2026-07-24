<?php

namespace Tests\Feature;

use App\Models\Subunidade;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\UnidadeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcuradoriaSubunidadesTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_cadastra_somente_a_subunidade_zero_na_procuradoria(): void
    {
        $this->seed(UnidadeSeeder::class);

        $procuradoria = Unidade::where('codigo', 2)->firstOrFail();
        $subunidades = Subunidade::where('unidade_id', $procuradoria->id)->get();

        $this->assertCount(1, $subunidades);
        $this->assertSame(0, $subunidades->first()->codigo);
        $this->assertSame(
            'PROCURADORIA JURIDICA DO MUNICIPIO',
            $subunidades->first()->descricao
        );
    }

    public function test_migration_consolida_referencias_e_remove_subunidades_da_camara(): void
    {
        $procuradoria = Unidade::create([
            'codigo' => 2,
            'descricao' => 'PROCURADORIA JURIDICA DO MUNICIPIO',
        ]);
        $subunidadeIndevida = Subunidade::create([
            'unidade_id' => $procuradoria->id,
            'codigo' => 1,
            'descricao' => 'DEPTO DE PESSOAL',
            'is_fundo' => true,
        ]);
        $usuario = User::factory()->create([
            'unidade_id' => $procuradoria->id,
            'subunidade_id' => $subunidadeIndevida->id,
        ]);

        $migration = require database_path(
            'migrations/2026_07_24_150000_fix_procuradoria_subunidades.php'
        );
        $migration->up();

        $subunidades = Subunidade::where('unidade_id', $procuradoria->id)->get();
        $subunidadeCorreta = $subunidades->first();

        $this->assertCount(1, $subunidades);
        $this->assertSame(0, $subunidadeCorreta->codigo);
        $this->assertFalse($subunidadeCorreta->is_fundo);
        $this->assertSame($subunidadeCorreta->id, $usuario->refresh()->subunidade_id);
        $this->assertDatabaseMissing('subunidades', ['id' => $subunidadeIndevida->id]);
    }
}
