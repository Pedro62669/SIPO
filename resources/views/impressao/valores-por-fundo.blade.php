<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Valores por fundo — {{ $orcamento->tipo->value }} {{ $orcamento->ano }}</title>
    @php
        $reais = fn (int $v) => number_format($v / 100, 2, ',', '.');
        $clsLabel = fn (string $k) => \App\Enums\ParametrizacaoClassificacao::labelFor($k);
        $totalDiferenca = $totalLiberadoCentavos - $totalPreenchidoCentavos;
    @endphp
    <style>
        :root {
            --text: #111827;
            --muted: #6b7280;
            --border: #d1d5db;
            --head: #f3f4f6;
            --zebra: #f9fafb;
            --group: #eef2ff;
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

        .header h1 { margin: 0 0 2px; font-size: 12pt; text-transform: uppercase; }
        .header p { margin: 0; font-size: 8pt; color: var(--muted); }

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
        .doc-meta .label { font-size: 7pt; text-transform: uppercase; color: var(--muted); margin-right: 4px; }

        .totais-linha {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            table-layout: fixed;
            max-width: 520px;
        }

        .totais-linha td { border: 1px solid var(--border); padding: 4px 6px; text-align: center; }
        .totais-linha .label { display: block; font-size: 7pt; text-transform: uppercase; color: var(--muted); }
        .totais-linha .value { display: block; font-size: 9.5pt; font-weight: bold; margin-top: 1px; }

        table.tbl {
            width: 100%;
            max-width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            font-size: 8.5pt;
            line-height: 1.25;
        }

        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }

        table.tbl th,
        table.tbl td {
            border: 1px solid var(--border);
            padding: 3px 6px;
            vertical-align: top;
            overflow: hidden;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.tbl th {
            background: var(--head);
            font-size: 7.5pt;
            text-transform: uppercase;
            text-align: left;
            line-height: 1.1;
        }

        table.tbl th.num,
        table.tbl td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }

        tr.grupo td { background: var(--group); font-weight: bold; }
        tr.grupo .badge {
            display: inline-block;
            margin-left: 6px;
            padding: 0 5px;
            border-radius: 8px;
            background: #d1fae5;
            color: #065f46;
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
        }

        td.detalhe-nome { padding-left: 18px; color: #374151; }
        td.detalhe-nome .cls { font-weight: 600; }
        td.detalhe-nome .fonte {
            font-family: Consolas, 'Courier New', monospace;
            font-size: 7.5pt;
            color: var(--muted);
        }

        tfoot td { background: var(--head); font-weight: bold; }

        .footer {
            margin-top: 10px;
            font-size: 8pt;
            color: var(--muted);
            display: flex;
            justify-content: space-between;
        }

        @page {
            size: A4 portrait;
            margin: 8mm 8mm 14mm 8mm;

            @bottom-left {
                content: "SIPO — Valores por fundo — {{ $orcamento->tipo->value }} {{ $orcamento->ano }}";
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
                width: 210mm;
                min-height: 297mm;
                padding: 8mm;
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
    <h1>Valores por Fundo</h1>
    <p>Liberado x preenchido por fundo/subunidade — SIPO · Emitido em {{ now()->format('d/m/Y H:i') }}</p>
</header>

<div class="doc-meta">
    <span><span class="label">LOA</span>{{ $orcamento->tipo->value }} {{ $orcamento->ano }}</span>
    <span><span class="label">Secretaria</span>{{ $unidade ? trim($unidade->codigo.' — '.$unidade->descricao) : '—' }}</span>
    <span><span class="label">Fundos/subunidades</span>{{ $rowsPorFundo->count() }}</span>
</div>

<table class="totais-linha">
    <tr>
        <td>
            <span class="label">Total liberado</span>
            <span class="value">R$ {{ $reais($totalLiberadoCentavos) }}</span>
        </td>
        <td>
            <span class="label">Total preenchido</span>
            <span class="value">R$ {{ $reais($totalPreenchidoCentavos) }}</span>
        </td>
        <td>
            <span class="label">Diferença</span>
            <span class="value">R$ {{ $reais($totalDiferenca) }}</span>
        </td>
    </tr>
</table>

<table class="tbl">
    <colgroup>
        <col style="width: 46%;">
        <col style="width: 18%;">
        <col style="width: 18%;">
        <col style="width: 18%;">
    </colgroup>
    <thead>
        <tr>
            <th>Fundo / Subunidade · Classificação / Fonte</th>
            <th class="num">Liberado</th>
            <th class="num">Preenchido</th>
            <th class="num">Diferença</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rowsPorFundo as $fundo)
            <tr class="grupo">
                <td>
                    {{ $fundo['label'] }}
                    @if ($fundo['is_fundo'])<span class="badge">fundo</span>@endif
                </td>
                <td class="num">R$ {{ $reais($fundo['liberado_centavos']) }}</td>
                <td class="num">R$ {{ $reais($fundo['preenchido_centavos']) }}</td>
                <td class="num">R$ {{ $reais($fundo['diferenca_centavos']) }}</td>
            </tr>
            @foreach ($fundo['detalhes'] as $det)
                <tr>
                    <td class="detalhe-nome">
                        <span class="cls">{{ $clsLabel($det['classificacao']) }}</span>
                        <span class="fonte">· {{ $det['fonte_codigo'] }} — {{ \Illuminate\Support\Str::limit($det['fonte_descricao'], 48) }}</span>
                    </td>
                    <td class="num">R$ {{ $reais($det['liberado_centavos']) }}</td>
                    <td class="num">R$ {{ $reais($det['preenchido_centavos']) }}</td>
                    <td class="num">R$ {{ $reais($det['diferenca_centavos']) }}</td>
                </tr>
            @endforeach
        @empty
            <tr>
                <td colspan="4" style="text-align:center;padding:16px;color:#9ca3af;">
                    Nenhum valor por fundo para exibir.
                </td>
            </tr>
        @endforelse
    </tbody>
    @if ($rowsPorFundo->isNotEmpty())
        <tfoot>
            <tr>
                <td style="text-align:right;">Total geral</td>
                <td class="num">R$ {{ $reais($totalLiberadoCentavos) }}</td>
                <td class="num">R$ {{ $reais($totalPreenchidoCentavos) }}</td>
                <td class="num">R$ {{ $reais($totalDiferenca) }}</td>
            </tr>
        </tfoot>
    @endif
</table>

<footer class="footer">
    <span>Documento gerado pelo SIPO — {{ $orcamento->tipo->value }} {{ $orcamento->ano }}</span>
    <span>{{ $rowsPorFundo->count() }} fundo(s)/subunidade(s)</span>
</footer>

</div>
</div>

</body>
</html>
