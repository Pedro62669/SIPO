<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LOA {{ $orcamento->ano }} — Impressão</title>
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
            padding: 3px 0;
        }

        .doc-meta span {
            white-space: nowrap;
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
            line-height: 1.2;
        }

        .section-title {
            font-size: 8.5pt;
            font-weight: bold;
            margin: 4px 0 3px;
            text-transform: uppercase;
        }

        .table-wrap {
            width: 100%;
            max-width: 100%;
            /* Sem overflow:hidden — ele recortava a borda direita da última coluna na impressão. */
            overflow: visible;
        }

        table.table-despesas {
            width: 100%;
            max-width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            /* Borda externa explícita garante o contorno (inclusive o lado direito) no PDF. */
            border: 1px solid var(--border);
            font-size: 8pt;
            line-height: 1.2;
        }

        thead { display: table-header-group; }

        tr { page-break-inside: avoid; }

        table.table-despesas th,
        table.table-despesas td {
            border: 1px solid var(--border);
            padding: 2px 3px;
            vertical-align: top;
            overflow: hidden;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        /* Todos os nomes de coluna usam o mesmo tamanho e podem quebrar linha
           (nomes longos como "Saldo a Liquidar" não saem cortados). */
        table.table-despesas th {
            background: var(--head);
            font-size: 6.5pt;
            text-transform: uppercase;
            text-align: left;
            line-height: 1.1;
            white-space: normal;
            word-break: break-word;
        }

        table.table-despesas th.num,
        table.table-despesas td.num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            padding: 2px 2px;
        }

        table.table-despesas th.num {
            white-space: normal;
        }

        /* Apenas os valores (dados) mantêm corpo maior e sem quebra. */
        table.table-despesas td.num {
            white-space: nowrap;
            font-size: 8pt;
        }

        table.table-despesas .col-natureza {
            font-family: Consolas, 'Courier New', monospace;
            font-size: 7pt;
            letter-spacing: -0.03em;
        }

        tbody tr:nth-child(even) { background: var(--zebra); }

        .param-table { margin-bottom: 14px; font-size: 8pt; }

        .footer {
            margin-top: 10px;
            font-size: 7.5pt;
            color: var(--muted);
            display: flex;
            justify-content: space-between;
        }

        @page {
            size: A4 landscape;
            margin: 5mm 4mm 14mm 4mm;

            @bottom-left {
                content: "SIPO — LOA {{ $orcamento->ano }} — {{ $despesas->count() }} registro(s)";
                font-family: Arial, Helvetica, sans-serif;
                font-size: 7.5pt;
                color: #6b7280;
                vertical-align: top;
                padding-top: 2mm;
            }

            @bottom-right {
                content: "Página " counter(page) " de " counter(pages);
                font-family: Arial, Helvetica, sans-serif;
                font-size: 7.5pt;
                color: #6b7280;
                vertical-align: top;
                padding-top: 2mm;
            }
        }

        @media screen {
            body {
                padding: 24px 0;
                background: #525659;
            }

            .print-canvas {
                display: flex;
                flex-direction: column;
                align-items: center;
            }

            .print-sheet {
                width: 297mm;
                min-height: 210mm;
                padding: 5mm 4mm 10mm 4mm;
                background: #fff;
                box-shadow: 0 2px 12px rgba(0, 0, 0, 0.35);
                box-sizing: border-box;
            }
        }

        @media print {
            body {
                padding: 0;
                background: #fff;
            }

            .print-canvas { display: block; }

            .print-sheet {
                width: auto;
                min-height: auto;
                padding: 0;
                box-shadow: none;
            }

            .no-print { display: none !important; }
            .footer { display: none; }
        }
    </style>
</head>
<body>

<div class="no-print">
    <button type="button" class="btn-print" onclick="window.print()">Imprimir / Salvar PDF</button>
</div>

<div class="print-canvas">
<div class="print-sheet">

<header class="header">
    <h1>Lei Orçamentária Anual — LOA {{ $orcamento->ano }}</h1>
    <p>Consulta de despesas importadas — SIPO · Emitido em {{ now()->format('d/m/Y H:i') }}</p>
</header>

<div class="doc-meta">
    <span><span class="label">LOA</span>{{ $orcamento->ano }}</span>
    <span>
        <span class="label">{{ $mostrarSecretaria ? 'Secretaria' : 'Unidade' }}</span>
        @if ($unidade)
            {{ $unidade->codigo }} — {{ $unidade->descricao }}
        @else
            Todas
        @endif
    </span>
    @if ($busca !== '')
        <span><span class="label">Busca</span>{{ $busca }}</span>
    @endif
    <span><span class="label">Registros</span>{{ $despesas->count() }} linha(s)</span>
</div>

@if ($totais)
    <table class="totais-linha">
        <tr>
            <td>
                <span class="label">Dotação Inicial</span>
                <span class="value">R$ {{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) ($totais->total_inicial ?? 0)) }}</span>
            </td>
            <td>
                <span class="label">Dotação Atualizada</span>
                <span class="value">R$ {{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) ($totais->total_dotacao_atualizada ?? 0)) }}</span>
            </td>
            <td>
                <span class="label">Empenhado</span>
                <span class="value">R$ {{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) ($totais->total_empenhado ?? 0)) }}</span>
            </td>
            <td>
                <span class="label">Liquidado</span>
                <span class="value">R$ {{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) ($totais->total_liquidado ?? 0)) }}</span>
            </td>
            <td>
                <span class="label">Pago</span>
                <span class="value">R$ {{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) ($totais->total_pago ?? 0)) }}</span>
            </td>
            <td>
                <span class="label">Saldo da Dotação</span>
                <span class="value">R$ {{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) ($totais->total_saldo_dotacao ?? 0)) }}</span>
            </td>
        </tr>
    </table>
@endif

<p class="section-title">Despesas</p>

<div class="table-wrap">
<table class="table-despesas">
    <colgroup>
        @if ($mostrarSecretaria)
            <col style="width: 7%;">
        @endif
        <col style="width: 7%;">
        <col style="width: 8%;">
        <col style="width: {{ $mostrarSecretaria ? '9' : '11' }}%;">
        <col style="width: 3%;">
        <col style="width: {{ $mostrarSecretaria ? '7' : '8' }}%;">
        <col style="width: 4%;">
        <col style="width: 6%;">
        <col style="width: 6%;">
        <col style="width: 6%;">
        <col style="width: 6%;">
        <col style="width: 6%;">
        <col style="width: 6%;">
        <col style="width: 6%;">
        <col style="width: 6%;">
        <col style="width: 6%;">
    </colgroup>
    <thead>
        <tr>
            @if ($mostrarSecretaria)
                <th>Secretaria</th>
            @endif
            <th>Subunidade</th>
            <th>Programa</th>
            <th>Ação</th>
            <th>Ficha</th>
            <th>Natureza</th>
            <th class="num">Fonte</th>
            <th class="num">Dot. Inicial</th>
            <th class="num">Créd. Adic.</th>
            <th class="num">Red. Créd.</th>
            <th class="num">Dot. Atual.</th>
            <th class="num">Empenhado</th>
            <th class="num">Liquidado</th>
            <th class="num">Total Pago</th>
            <th class="num">Saldo a Liquidar</th>
            <th class="num">Saldo Disp.</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($despesas as $d)
            <tr>
                @if ($mostrarSecretaria)
                    <td>{{ $d->unidade?->codigo }} {{ $d->unidade?->descricao }}</td>
                @endif
                <td>{{ $d->subunidade?->rotulo }}</td>
                <td>{{ $d->programa?->descricao }}</td>
                <td>{{ $d->acao?->codigo }} {{ $d->acao?->descricao }}</td>
                <td>{{ $d->numero_despesa }}</td>
                <td class="col-natureza">{{ $d->natureza?->codigo }}</td>
                <td class="num">{{ $d->fonte?->codigo }}</td>
                <td class="num">{{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) $d->valor_inicial) }}</td>
                <td class="num">{{ \App\Services\LoaHistoricaConsultaService::formatarReais(\App\Services\LoaHistoricaConsultaService::creditosAdicionaisCentavos($d)) }}</td>
                <td class="num">{{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) $d->reducao_creditos) }}</td>
                <td class="num">{{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) $d->dotacao_atualizada) }}</td>
                <td class="num">{{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) $d->empenhado) }}</td>
                <td class="num">{{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) $d->liquidado) }}</td>
                <td class="num">{{ \App\Services\LoaHistoricaConsultaService::formatarReais(\App\Services\LoaHistoricaConsultaService::totalPagoCentavos($d)) }}</td>
                <td class="num">{{ \App\Services\LoaHistoricaConsultaService::formatarReais(\App\Services\LoaHistoricaConsultaService::saldoALiquidarCentavos($d)) }}</td>
                <td class="num">{{ \App\Services\LoaHistoricaConsultaService::formatarReais((int) $d->saldo_disponivel) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ $mostrarSecretaria ? 16 : 15 }}" style="text-align:center;padding:16px;color:#9ca3af;">
                    Nenhum registro para os filtros selecionados.
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
</div>

<footer class="footer">
    <span>Documento gerado pelo SIPO — LOA {{ $orcamento->ano }}</span>
    <span>{{ $despesas->count() }} registro(s)</span>
</footer>

</div>
</div>

</body>
</html>
