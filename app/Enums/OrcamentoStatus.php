<?php

namespace App\Enums;

enum OrcamentoStatus: string
{
    case Rascunho = 'rascunho';
    case Aberto = 'aberto';
    case Finalizado = 'finalizado';
}
