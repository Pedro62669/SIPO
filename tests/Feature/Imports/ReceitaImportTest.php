<?php

namespace Tests\Feature\Imports;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Imports\ReceitaImport;
use App\Models\Orcamento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReceitaImportTest extends TestCase
{
    use RefreshDatabase;

    private function novoOrcamento(): Orcamento
    {
        return Orcamento::create([
            'ano' => 2027,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Rascunho,
            'prazo_preenchimento' => Carbon::today()->addDays(30),
            'is_historico' => false,
        ]);
    }

    public function test_resolve_fonte_mesmo_com_slug_de_cabecalho_diferente(): void
    {
        $orcamento = $this->novoOrcamento();
        $import = new ReceitaImport($orcamento->id);

        // Slug alternativo: 'fonte_recurso' (sem "de") e 'natureza' (sem "da receita").
        // O código antigo procurava exatamente 'fonte_de_recurso'/'fonte' e devolvia
        // fonte_recurso vazio — exatamente o bug do host.
        $receita = $import->model([
            'natureza' => '1.1.1.0.00',
            'descricao' => 'Receita de teste',
            'fonte_recurso' => '1500',
            'valor' => '28.000.000,00',
        ]);

        $this->assertNotNull($receita);
        $this->assertSame('1500', $receita->fonte_recurso);
        $this->assertSame(2_800_000_000, (int) $receita->valor);
    }

    public function test_le_valor_float_bruto_como_o_host_faz(): void
    {
        $orcamento = $this->novoOrcamento();
        $import = new ReceitaImport($orcamento->id);

        $receita = $import->model([
            'natureza_da_receita' => '1.1.1.0.00',
            'descricao' => 'Receita de teste',
            'fonte_de_recurso' => '1500',
            'valor' => 70467.51,
        ]);

        $this->assertNotNull($receita);
        $this->assertSame('1500', $receita->fonte_recurso);
        $this->assertSame(7_046_751, (int) $receita->valor);
    }
}
