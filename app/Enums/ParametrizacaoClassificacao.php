<?php

namespace App\Enums;

enum ParametrizacaoClassificacao: string
{
    case Geral = 'geral';
    case Pessoal = 'pessoal';
    case JurosEncargos = 'juros_encargos';
    case Custeio = 'custeio';
    case Investimento = 'investimento';
    case InversoesFinanceiras = 'inversoes_financeiras';
    case AmortizacaoDivida = 'amortizacao_divida';
    case ReservaContingencia = 'reserva_contingencia';
    case Terceirizacao = 'terceirizacao';

    public function label(): string
    {
        return match ($this) {
            self::Geral => 'Geral',
            self::Pessoal => 'Pessoal',
            self::JurosEncargos => 'Juros e Encargos',
            self::Custeio => 'Custeio',
            self::Investimento => 'Investimentos/Obras',
            self::InversoesFinanceiras => 'Inversões Financeiras',
            self::AmortizacaoDivida => 'Amortização da Dívida',
            self::ReservaContingencia => 'Reserva de Contingência',
            self::Terceirizacao => 'Terceirização',
        };
    }

    public static function labelFor(string $key): string
    {
        $enum = self::tryFrom($key);

        if ($enum) {
            return $enum->label();
        }

        return $key === 'outros' ? 'Outros / sem vínculo' : ucfirst($key);
    }
}
