<?php

namespace Tests\Feature\Imports;

use App\Enums\OrcamentoStatus;
use App\Enums\OrcamentoTipo;
use App\Imports\DespesaImport;
use App\Models\Orcamento;
use App\Models\Unidade;
use App\Services\ImportacaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class DespesaImportTest extends TestCase
{
    use RefreshDatabase;

    private function novoOrcamentoHistorico(): Orcamento
    {
        return Orcamento::create([
            'ano' => 2026,
            'tipo' => OrcamentoTipo::LOA,
            'status' => OrcamentoStatus::Finalizado,
            'prazo_preenchimento' => Carbon::today()->addDays(30),
            'is_historico' => true,
        ]);
    }

    /** @param list<mixed> $cells */
    private function linha(array $cells): Collection
    {
        return collect($cells);
    }

    public function test_mapeia_colunas_por_cabecalho_mesmo_com_coluna_extra(): void
    {
        // Cabeçalho com uma coluna "Extra" (índice 2) que NÃO é "desdobrada":
        // o código antigo (posição fixa + offset só p/ "desdobrada") deslocava tudo
        // e gerava secretaria/subunidade com número no lugar do nome.
        $header = $this->linha([
            'Ano', 'Despesa', 'Extra', 'Natureza', 'Fonte',
            'Unidade', 'Descrição', 'Subunidade', 'Descrição',
            'Programa', 'Descrição', 'Ação', 'Descrição',
        ]);
        $data = $this->linha([
            2026, 7, 'zzz', '3.3.90.30.00', '1500',
            9, 'SECRETARIA MUNICIPAL TESTE', 2, 'DEPARTAMENTO TESTE',
            100, 'PROGRAMA TESTE', 200, 'ACAO TESTE',
        ]);

        $import = new DespesaImport(1);
        $import->collection(collect([$header, $data]));

        $this->assertCount(1, $import->importedRows);
        $row = $import->importedRows->first();

        $this->assertSame(2026, $row['ano']);
        $this->assertSame(7, $row['numero_despesa']);
        $this->assertSame('3.3.90.30.00', $row['natureza_codigo']);
        $this->assertSame('1500', $row['fonte_codigo']);
        $this->assertSame(9, $row['unidade_codigo']);
        $this->assertSame('SECRETARIA MUNICIPAL TESTE', $row['unidade_descricao']);
        $this->assertSame(2, $row['subunidade_codigo']);
        $this->assertSame('DEPARTAMENTO TESTE', $row['subunidade_descricao']);
        $this->assertSame(200, $row['acao_codigo']);
        $this->assertSame('ACAO TESTE', $row['acao_descricao']);
    }

    public function test_processar_despesas_nao_cria_unidade_com_descricao_numerica(): void
    {
        $orcamento = $this->novoOrcamentoHistorico();

        // Linha "suja" como a que aparece no host: descrição da unidade é número
        // e a subunidade recebeu um valor monetário no formato ponto decimal.
        $rows = collect([
            [
                'ano' => 2026,
                'numero_despesa' => 1,
                'natureza_codigo' => '3.3.90.30.00',
                'fonte_codigo' => '1500',
                'unidade_codigo' => 501,
                'unidade_descricao' => '1002',
                'subunidade_codigo' => 399000,
                'subunidade_descricao' => '70467.51',
                'programa_codigo' => 100,
                'programa_descricao' => 'PROG',
                'acao_codigo' => 200,
                'acao_descricao' => 'ACAO',
            ],
        ]);

        $result = app(ImportacaoService::class)->processarDespesas($orcamento->id, $rows, aplicarRegrasFonte: false);

        $this->assertSame(0, $result['created']);
        $this->assertNotEmpty($result['errors']);
        $this->assertFalse(Unidade::where('codigo', 501)->exists());
    }

    public function test_processar_despesas_cria_unidade_valida(): void
    {
        $orcamento = $this->novoOrcamentoHistorico();

        $rows = collect([
            [
                'ano' => 2026,
                'numero_despesa' => 1,
                'natureza_codigo' => '3.3.90.30.00',
                'fonte_codigo' => '1500',
                'unidade_codigo' => 9,
                'unidade_descricao' => 'SECRETARIA MUNICIPAL TESTE',
                'subunidade_codigo' => 0,
                'subunidade_descricao' => 'Subunidade 0',
                'programa_codigo' => 100,
                'programa_descricao' => 'PROG',
                'acao_codigo' => 200,
                'acao_descricao' => 'ACAO',
            ],
        ]);

        $result = app(ImportacaoService::class)->processarDespesas($orcamento->id, $rows, aplicarRegrasFonte: false);

        $this->assertSame(1, $result['created']);
        $this->assertSame([], $result['errors']);
        $this->assertTrue(
            Unidade::where('codigo', 9)->where('descricao', 'SECRETARIA MUNICIPAL TESTE')->exists()
        );
    }
}
