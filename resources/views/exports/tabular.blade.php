<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $report->title }}</title>
    <style>
        @include('pdf.partials.report-styles')
        @page { margin: 12mm 8mm; }
        td { padding: 3.5px 8px; border: 1px solid #dde3ed; vertical-align: top; word-wrap: break-word; }
        tbody tr:nth-child(even) td { background: #fafbfd; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .kpi-row td { border: 1px solid #dbeafe; }
        .note { margin: 6px 0; padding: 5px 8px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 9px; }
        @if($mode === 'html')
        body { background: #fff; }
        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; gap: 8px; justify-content: flex-end; padding: 8px 26px; background: #263B8B; }
        .toolbar button { font: 600 12px sans-serif; padding: 6px 14px; border-radius: 6px; border: 1px solid rgba(255,255,255,.4); background: transparent; color: #fff; cursor: pointer; }
        .toolbar button.primary { background: #fff; color: #263B8B; }
        @media print {
            @page { size: A4 {{ $report->orientation }}; margin: 10mm; }
            .toolbar { display: none; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
        @endif
    </style>
</head>
<body>
    @if($mode === 'html')
        <div class="toolbar">
            <button class="primary" onclick="window.print()">Print</button>
            <button onclick="window.close()">Close</button>
        </div>
    @endif

    @include('pdf.partials.report-head', ['company' => null, 'mode' => $mode])

    <div class="pdf-body">
        <div class="report-title">{{ $report->title }}</div>
        <p class="meta-line">
            Report Ref: {{ $report->reference() }}
            @foreach($report->filters as $label => $value)
                &nbsp;&middot;&nbsp; {{ $label }}: {{ $value }}
            @endforeach
            &nbsp;&middot;&nbsp; Generated: {{ now()->format('d F Y, h:i A') }} by {{ auth()->user()?->username ?? 'System' }}
        </p>

        @if(count($report->kpis))
            @php $__w = round(100 / count($report->kpis), 2); @endphp
            <div class="section-title">Executive Summary</div>
            <table class="kpi-row">
                <tr>
                    @foreach($report->kpis as [$label, $value])
                        <td class="kpi" style="width:{{ $__w }}%">
                            <div class="kpi-label">{{ $label }}</div>
                            <div class="kpi-value">{{ $value }}</div>
                        </td>
                    @endforeach
                </tr>
            </table>
        @endif

        <div class="section-title">Detailed Report &mdash; {{ number_format($report->total) }} {{ $report->total === 1 ? 'Record' : 'Records' }}</div>
        @if($report->note)
            <div class="note">{{ $report->note }}</div>
        @endif
        <table>
            <thead>
                <tr>
                    @foreach($report->columns as $col)
                        <th style="text-align:{{ $col[1] ?? 'left' }}">{{ $col[0] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($report->rows as $row)
                    <tr>
                        @foreach($row as $i => $cell)
                            @php
                                $type = $report->columns[$i][2] ?? null;
                                $display = match (true) {
                                    $cell === null || $cell === '' => '—',
                                    $type === 'money' => number_format((float) $cell, 2),
                                    $type === 'int' => number_format((float) $cell),
                                    default => $cell,
                                };
                            @endphp
                            <td style="text-align:{{ $report->columns[$i][1] ?? 'left' }}">{{ $display }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($report->columns) }}" class="muted" style="text-align:center">No records found for the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pdf-footer-text">
        KENYA | UGANDA | TANZANIA | This is a computer-generated report.<br>
        LOLC Microfinance Bank &middot; www.micglobalrisks.com
    </div>

    @if($mode === 'html' && ($autoPrint ?? false))
        <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });</script>
    @endif
</body>
</html>
