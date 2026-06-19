<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LOA {{ $orcamento->ano }} — Impressão</title>
    @php
        $reais = fn (int $v) => number_format($v, 2, ',', '.');
    @endphp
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
            font-size: 9pt;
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
            font-size: 12pt;
            text-transform: uppercase;
        }

        .header p {
            margin: 0;
            font-size: 8pt;
            color: var(--muted);
        }

        .doc-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 16px;
            align-items: baseline;
            font-size: 8.5pt;
            margin-bottom: 6px;
            padding: 3px 0;
        }

        .doc-meta span { white-space: nowrap; }

        .doc-meta .label {
            font-size: 7pt;
            text-transform: uppercase;
            color: var(--muted);
            margin-right: 4px;
        }

        .totais-linha {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            table-layout: fixed;
            max-width: 520px;
        }

        .totais-linha td {
            border: 1px solid var(--border);
            padding: 4px 6px;
            text-align: center;
        }

        .totais-linha .label {
            display: block;
            font-size: 7pt;
            text-transform: uppercase;
            color: var(--muted);
        }

        .totais-linha .value {
            display: block;
            font-size: 9.5pt;
            font-weight: bold;
            margin-top: 1px;
        }

        .section-title {
            font-size: 9pt;
            font-weight: bold;
            margin: 4px 0 3px;
            text-transform: uppercase;
        }

        table.table-loa {
            width: 100%;
            max-width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 8pt;
            line-height: 1.2;
        }

        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }

        table.table-loa th,
        table.table-loa td {
            border: 1px solid var(--border);
            padding: 2px 4px;
            vertical-align: top;
            overflow: hidden;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.table-loa th {
            background: var(--head);
            font-size: 7pt;
            text-transform: uppercase;
            text-align: left;
            line-height: 1.1;
        }

        table.table-loa th.num,
        table.table-loa td.num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        table.table-loa .mono {
            font-family: Consolas, 'Courier New', monospace;
            font-size: 7.5pt;
            letter-spacing: -0.02em;
        }

        tbody tr:nth-child(even) { background: var(--zebra); }

        tfoot td {
            background: var(--head);
            font-weight: bold;
        }

        .footer {
            margin-top: 10px;
            font-size: 8pt;
            color: var(--muted);
            display: flex;
            justify-content: space-between;
        }

        @page {
            size: A4 landscape;
            margin: 6mm 5mm 14mm 5mm;

            @bottom-left {
                content: "SIPO — LOA {{ $orcamento->ano }} — {{ $linhas->count() }} registro(s)";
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
            body { padding: 24px 0; background: #525659; }
            .print-canvas { display: flex; flex-direction: column; align-items: center; }
            .print-sheet {
                width: 297mm;
                min-height: 210mm;
                padding: 6mm 5mm 10mm 5mm;
                background: #fff;
                box-shadow: 0 2px 12px rgba(0, 0, 0, 0.35);
                box-sizing: border-box;
            }
        }

        @media print {
            body { padding: 0; background: #fff; }
            .print-canvas { display: block; }
            .print-sheet { width: auto; min-height: auto; padding: 0; box-shadow: none; }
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
    <p>Valores preenchidos no sistema (após cortes/aditivos) — SIPO · Emitido em {{ now()->format('d/m/Y H:i') }}</p>
</header>

<div class="doc-meta">
    <span><span class="label">LOA</span>{{ $orcamento->tipo->value }} {{ $orcamento->ano }}</span>
    <span><span class="label">Status</span>{{ ucfirst($orcamento->status->value) }}</span>
    <span>
        <span class="label">{{ $mostrarSecretaria ? 'Secretaria' : 'Unidade' }}</span>
        @if ($unidade)
            {{ $unidade->codigo }} — {{ $unidade->descricao }}
        @else
            Todas
        @endif
    </span>
    <span><span class="label">Registros</span>{{ $linhas->count() }} linha(s)</span>
</div>

<table class="totais-linha">
    <tr>
        <td>
            <span class="label">Total preenchido</span>
            <span class="value">R$ {{ $reais($totalPreenchido) }}</span>
        </td>
        <td>
            <span class="label">Valor final (após cortes)</span>
            <span class="value">R$ {{ $reais($totalFinal) }}</span>
        </td>
        <td>
            <span class="label">Diferença</span>
            <span class="value">R$ {{ $reais($totalFinal - $totalPreenchido) }}</span>
        </td>
    </tr>
</table>

<p class="section-title">Despesas preenchidas</p>

<table class="table-loa">
    <colgroup>
        @if ($mostrarSecretaria)
            <col style="width: 11%;">
        @endif
        <col style="width: {{ $mostrarSecretaria ? '10' : '11' }}%;"> {{-- Subunidade --}}
        <col style="width: {{ $mostrarSecretaria ? '7' : '7' }}%;">   {{-- Função --}}
        <col style="width: {{ $mostrarSecretaria ? '7' : '8' }}%;">   {{-- Subfunção --}}
        <col style="width: {{ $mostrarSecretaria ? '9' : '10' }}%;">  {{-- Programa --}}
        <col style="width: {{ $mostrarSecretaria ? '12' : '14' }}%;"> {{-- Ação --}}
        <col style="width: {{ $mostrarSecretaria ? '11' : '12' }}%;"> {{-- Natureza --}}
        <col style="width: {{ $mostrarSecretaria ? '4' : '5' }}%;">   {{-- Fonte --}}
        <col style="width: {{ $mostrarSecretaria ? '10' : '11' }}%;"> {{-- Detalhamento --}}
        <col style="width: {{ $mostrarSecretaria ? '9' : '11' }}%;">  {{-- Preenchido --}}
        <col style="width: {{ $mostrarSecretaria ? '10' : '11' }}%;"> {{-- Valor final --}}
    </colgroup>
    <thead>
        <tr>
            @if ($mostrarSecretaria)
                <th>Secretaria</th>
            @endif
            <th>Subunidade</th>
            <th>Função</th>
            <th>Subfunção</th>
            <th>Programa</th>
            <th>Ação</th>
            <th>Natureza</th>
            <th class="num">Fonte</th>
            <th>Detalhamento</th>
            <th class="num">Preenchido</th>
            <th class="num">Valor final</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($linhas as $linha)
            @php
                $preenchido = (int) ($linha->corte?->valor_original ?? $linha->valor);
                $final = (int) $linha->valor;
                $programa = $linha->loaAcao?->acaoOriginal?->programa;
                $acaoCodigo = $linha->loaAcao?->acaoOriginal?->codigo;
            @endphp
            <tr>
                @if ($mostrarSecretaria)
                    <td>{{ $linha->unidade ? trim($linha->unidade->codigo.' — '.$linha->unidade->descricao) : '' }}</td>
                @endif
                <td>{{ $linha->subunidade?->rotulo }}</td>
                <td></td>
                <td></td>
                <td>{{ $programa ? trim($programa->codigo.' — '.$programa->descricao) : '—' }}</td>
                <td>{{ $acaoCodigo ? $acaoCodigo.' — ' : '' }}{{ $linha->loaAcao?->nome }}</td>
                <td class="mono">{{ $linha->natureza ? trim($linha->natureza->codigo.' — '.$linha->natureza->descricao) : '—' }}</td>
                <td class="num">{{ $linha->fonte?->codigo }}</td>
                <td>{{ $linha->detalhamento ?: '—' }}</td>
                <td class="num">{{ $reais($preenchido) }}</td>
                <td class="num">{{ $reais($final) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ $mostrarSecretaria ? 11 : 10 }}" style="text-align:center;padding:16px;color:#9ca3af;">
                    Nenhum dado preenchido para esta LOA.
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <td class="num" colspan="{{ $mostrarSecretaria ? 9 : 8 }}" style="text-align:right;">Totais</td>
            <td class="num">R$ {{ $reais($totalPreenchido) }}</td>
            <td class="num">R$ {{ $reais($totalFinal) }}</td>
        </tr>
    </tfoot>
</table>

<footer class="footer">
    <span>Documento gerado pelo SIPO — LOA {{ $orcamento->ano }}</span>
    <span>{{ $linhas->count() }} registro(s)</span>
</footer>

</div>
</div>

</body>
</html>
