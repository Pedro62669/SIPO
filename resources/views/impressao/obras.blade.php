<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Obras — LOA {{ $orcamento->ano }}</title>
    <style>
        :root {
            --text: #111827;
            --muted: #6b7280;
            --border: #d1d5db;
            --head: #f3f4f6;
            --zebra: #f9fafb;
        }

        * { box-sizing: border-box; }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            color: var(--text);
            margin: 0;
        }

        .no-print {
            position: sticky;
            top: 0;
            z-index: 10;
            padding: 12px;
            background: #525659;
            text-align: center;
        }

        .btn-print {
            background: #1d4ed8;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 10pt;
        }

        .page { padding: 10px 14px; }

        .header {
            text-align: center;
            margin-bottom: 6px;
            border-bottom: 1px solid var(--border);
            padding-bottom: 4px;
        }

        .header h1 {
            margin: 0 0 2px;
            font-size: 11pt;
            text-transform: uppercase;
        }

        .header p {
            margin: 0;
            font-size: 7.5pt;
            color: var(--muted);
        }

        .doc-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 14px;
            align-items: baseline;
            font-size: 8pt;
            margin-bottom: 6px;
        }

        .doc-meta .label {
            font-size: 6.5pt;
            text-transform: uppercase;
            color: var(--muted);
            margin-right: 4px;
        }

        .totais-linha {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            table-layout: fixed;
        }

        .totais-linha td {
            border: 1px solid var(--border);
            padding: 3px 4px;
            text-align: center;
            vertical-align: top;
        }

        .totais-linha .label {
            display: block;
            font-size: 6.5pt;
            text-transform: uppercase;
            color: var(--muted);
            line-height: 1.1;
        }

        .totais-linha .value {
            display: block;
            font-size: 8pt;
            font-weight: bold;
            margin-top: 1px;
        }

        /* Sem overflow:hidden — ele recortaria a borda direita na impressão. */
        .table-wrap { overflow: visible; }

        table.table-obras {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            /* Borda externa explícita garante o contorno (inclusive o lado direito). */
            border: 1px solid var(--border);
        }

        table.table-obras th,
        table.table-obras td {
            border: 1px solid var(--border);
            padding: 2px 4px;
            vertical-align: top;
        }

        table.table-obras th {
            background: var(--head);
            text-align: left;
            font-size: 7.5pt;
            text-transform: uppercase;
            white-space: normal;
            word-break: break-word;
        }

        table.table-obras td { white-space: normal; word-break: break-word; }
        table.table-obras td.num { text-align: right; white-space: nowrap; font-size: 8pt; }
        table.table-obras tbody tr:nth-child(even) { background: var(--zebra); }

        .mono { font-family: 'Courier New', monospace; color: var(--muted); }

        @page { size: A4 landscape; margin: 8mm; }

        @media print {
            .no-print { display: none; }
            .page { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">Imprimir / Salvar PDF</button>
    </div>

    <div class="page">
        <div class="header">
            <h1>Obras — {{ $historico ? 'LOA '.$orcamento->ano : 'Orçamento '.$orcamento->ano.' (em elaboração)' }}</h1>
            <p>Naturezas de obras e instalações / aquisição de imóveis — todas as secretarias</p>
        </div>

        <div class="doc-meta">
            <span><span class="label">Secretaria</span>{{ $unidade?->descricao ?? 'Todas' }}</span>
            @if ($busca !== '')
                <span><span class="label">Busca</span>{{ $busca }}</span>
            @endif
            <span><span class="label">Linhas</span>{{ $obras->count() }}</span>
            <span><span class="label">Emissão</span>{{ now()->format('d/m/Y H:i') }}</span>
        </div>

        {{-- Totalizadores --}}
        @if ($historico)
            <table class="totais-linha">
                <tr>
                    <td><span class="label">Dotação Inicial</span><span class="value">{{ number_format(($totais->total_inicial ?? 0) / 100, 2, ',', '.') }}</span></td>
                    <td><span class="label">Dotação Atualizada</span><span class="value">{{ number_format(($totais->total_dotacao_atualizada ?? 0) / 100, 2, ',', '.') }}</span></td>
                    <td><span class="label">Empenhado</span><span class="value">{{ number_format(($totais->total_empenhado ?? 0) / 100, 2, ',', '.') }}</span></td>
                    <td><span class="label">Liquidado</span><span class="value">{{ number_format(($totais->total_liquidado ?? 0) / 100, 2, ',', '.') }}</span></td>
                    <td><span class="label">Total Pago</span><span class="value">{{ number_format(($totais->total_pago ?? 0) / 100, 2, ',', '.') }}</span></td>
                </tr>
            </table>
        @else
            <table class="totais-linha">
                <tr>
                    <td><span class="label">Total planejado em obras</span><span class="value">{{ number_format(($totais->total_planejado ?? 0), 2, ',', '.') }}</span></td>
                </tr>
            </table>
        @endif

        <div class="table-wrap">
            <table class="table-obras">
                <colgroup>
                    @if ($historico)
                        <col style="width: 11%"><col style="width: 8%"><col style="width: 11%"><col style="width: 11%">
                        <col style="width: 4%"><col style="width: 6%"><col style="width: 4%">
                        <col style="width: 6.5%"><col style="width: 6.5%"><col style="width: 6.5%"><col style="width: 6.5%">
                        <col style="width: 6.5%"><col style="width: 6.5%"><col style="width: 6.5%"><col style="width: 6.5%"><col style="width: 6.5%">
                    @else
                        <col style="width: 18%"><col style="width: 14%"><col style="width: 40%"><col style="width: 12%"><col style="width: 6%"><col style="width: 10%">
                    @endif
                </colgroup>
                <thead>
                    <tr>
                        <th>Secretaria</th>
                        <th>Subunidade</th>
                        @if ($historico)
                            <th>Programa</th>
                            <th>Ação</th>
                            <th>Ficha</th>
                            <th>Natureza</th>
                            <th>Fonte</th>
                            <th>Dot. Inicial</th>
                            <th>Total Créd. Adicionais</th>
                            <th>Redução de Créditos</th>
                            <th>Dot. Atualizada</th>
                            <th>Empenhado</th>
                            <th>Liquidado</th>
                            <th>Total Pago</th>
                            <th>Saldo a Liquidar</th>
                            <th>Saldo Disponível</th>
                        @else
                            <th>Ação / Obra</th>
                            <th>Natureza</th>
                            <th>Fonte</th>
                            <th>Valor Planejado</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($obras as $o)
                        <tr>
                            <td><span class="mono">{{ $o->unidade?->codigo }}</span> {{ $o->unidade?->descricao }}</td>
                            <td>{{ $o->subunidade?->rotulo }}</td>
                            @if ($historico)
                                @php
                                    $creditosAdicionais = $o->total_creditos_adicionais ?: ($o->credito_suplementar + $o->credito_especial);
                                    $totalPago = $o->total_pago ?: $o->pago;
                                    $saldoALiquidar = $o->saldo_a_liquidar ?: ($o->empenhado - $o->liquidado);
                                @endphp
                                <td>{{ $o->programa?->descricao }}</td>
                                <td><span class="mono">{{ $o->acao?->codigo }}</span> {{ $o->acao?->descricao }}</td>
                                <td class="mono">{{ $o->numero_despesa }}</td>
                                <td class="mono" title="{{ $o->natureza?->descricao }}">{{ $o->natureza?->codigo }}</td>
                                <td class="mono">{{ $o->fonte?->codigo }}</td>
                                <td class="num">{{ number_format($o->valor_inicial / 100, 2, ',', '.') }}</td>
                                <td class="num">{{ number_format($creditosAdicionais / 100, 2, ',', '.') }}</td>
                                <td class="num">{{ number_format($o->reducao_creditos / 100, 2, ',', '.') }}</td>
                                <td class="num">{{ number_format($o->dotacao_atualizada / 100, 2, ',', '.') }}</td>
                                <td class="num">{{ number_format($o->empenhado / 100, 2, ',', '.') }}</td>
                                <td class="num">{{ number_format($o->liquidado / 100, 2, ',', '.') }}</td>
                                <td class="num">{{ number_format($totalPago / 100, 2, ',', '.') }}</td>
                                <td class="num">{{ number_format($saldoALiquidar / 100, 2, ',', '.') }}</td>
                                <td class="num">{{ number_format($o->saldo_disponivel / 100, 2, ',', '.') }}</td>
                            @else
                                <td>
                                    {{ $o->loaAcao?->nome ?? $o->loaAcao?->acaoOriginal?->descricao }}
                                    @if ($o->detalhamento)<br><span class="mono">{{ $o->detalhamento }}</span>@endif
                                </td>
                                <td class="mono" title="{{ $o->natureza?->descricao }}">{{ $o->natureza?->codigo }}</td>
                                <td class="mono">{{ $o->fonte?->codigo }}</td>
                                <td class="num">{{ number_format($o->valor, 2, ',', '.') }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $historico ? 16 : 6 }}" style="text-align:center; color: var(--muted); padding: 12px;">
                                Nenhuma obra encontrada.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
