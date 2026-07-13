<?php

namespace Tests\Unit\Support;

use App\Support\ImportacaoDadoValidator;
use Tests\TestCase;

class ImportacaoDadoValidatorTest extends TestCase
{
    public function test_reconhece_valores_monetarios_em_qualquer_formato(): void
    {
        $monetarios = [
            '199.889,88',   // brasileiro com milhar
            '12,00',        // brasileiro simples
            '1.234,5',      // uma casa decimal
            '70467.51',     // ponto decimal (float cru — como o host lê)
            '0.00',
            '1,234,567.89', // US com milhar
        ];

        foreach ($monetarios as $texto) {
            $this->assertTrue(ImportacaoDadoValidator::pareceValorMonetario($texto), $texto);
        }
    }

    public function test_nao_marca_codigos_e_nomes_como_monetarios(): void
    {
        $naoMonetarios = [
            '1500',                              // código de fonte
            'SECRETARIA MUNICIPAL DE GOVERNO',   // nome de secretaria
            '',
        ];

        foreach ($naoMonetarios as $texto) {
            $this->assertFalse(ImportacaoDadoValidator::pareceValorMonetario($texto), $texto);
        }
    }

    public function test_descricao_puramente_numerica_e_invalida(): void
    {
        // Colunas trocadas: descrição da secretaria caiu como número/valor.
        $this->assertTrue(ImportacaoDadoValidator::descricaoUnidadeInvalida('1002'));
        $this->assertTrue(ImportacaoDadoValidator::descricaoUnidadeInvalida('0'));
        $this->assertTrue(ImportacaoDadoValidator::descricaoUnidadeInvalida('70467.51'));
    }

    public function test_descricao_valida_e_vazia_nao_sao_invalidas(): void
    {
        $this->assertFalse(ImportacaoDadoValidator::descricaoUnidadeInvalida('SECRETARIA MUNICIPAL DE OBRAS'));
        $this->assertFalse(ImportacaoDadoValidator::descricaoUnidadeInvalida(''));
        $this->assertFalse(ImportacaoDadoValidator::descricaoUnidadeInvalida(null));
    }
}
