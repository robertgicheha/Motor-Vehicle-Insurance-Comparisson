<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
<link rel="icon" type="image/png" href="{{ asset('favicon-lolc.png') }}">
    <title>Insurance Certificate - {{ $sticker->sticker_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 9.5px; color: #1a1a2e; margin: 0; padding: 0; background: #fff; }
        .mic-banner { text-align: center; padding: 6px 0 4px; }
        .mic-banner img { max-height: 36px; }
        .letterhead { display: flex; justify-content: space-between; align-items: stretch; min-height: 64px; border-bottom: 1.5px solid #dde3ed; }
        .lh-left { display: flex; flex-direction: column; align-items: flex-start; justify-content: center; padding: 8px 26px; min-width: 220px; }
        .lh-left img { max-height: 34px; max-width: 180px; object-fit: contain; }
        .lh-left .lh-fallback-name { font-size: 18px; font-weight: 800; color: #1a1a2e; display: none; }
        .lh-left .lh-caption { margin-top: 4px; font-size: 10px; }
        .lh-left .lh-caption .lh-company-name { font-weight: 700; color: #1a1a2e; }
        .lh-right { flex: 1; display: flex; align-items: center; justify-content: flex-end; padding: 8px 26px; text-align: right; }
        .lh-right p { font-size: 10px; line-height: 1.4; color: #6b7280; margin: 0; }
        .pdf-body { padding: 10px 26px; }
        .report-title { font-size: 15px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; margin: 8px 0 2px; text-decoration: underline; }
        .meta-line { font-size: 9.5px; color: #6b7280; margin: 0 0 8px; line-height: 1.5; }
        .section-title { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #1a1a2e; margin: 10px 0 4px; padding-bottom: 3px; border-bottom: 1.5px solid #dde3ed; }
        table { width: 100%; border-collapse: collapse; margin: 5px 0; font-size: 9.5px; }
        th { background: #f0f4fa; padding: 4px 8px; text-align: left; font-size: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; border: 1px solid #dde3ed; width: 22%; }
        td { padding: 4px 8px; border: 1px solid #dde3ed; }
        .total-row td { background: #263B8B; color: #fff; font-weight: bold; font-size: 11px; }
        .pdf-footer-text { padding: 8px 26px; background: #f8f9fb; border-top: 1px solid #dde3ed; font-size: 9px; color: #6b7280; line-height: 1.4; }

        /* Cut-out windscreen sticker */
        .cutout-hint { margin: 14px 26px 4px; font-size: 8.5px; color: #94a3b8; text-align: center; letter-spacing: .05em; text-transform: uppercase; }
        .sticker { margin: 0 26px 12px; border: 2px dashed #263B8B; border-radius: 8px; padding: 10px 14px; page-break-inside: avoid; }
        .sticker .top { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #dde3ed; padding-bottom: 6px; margin-bottom: 6px; }
        .sticker .brand { font-weight: 800; font-size: 12px; color: #263B8B; }
        .sticker .num { font-family: 'Courier New', monospace; font-size: 18px; font-weight: 900; letter-spacing: 1px; }
        .sticker .grid { display: flex; flex-wrap: wrap; gap: 4px 18px; font-size: 9.5px; }
        .sticker .grid b { color: #64748b; font-weight: 600; text-transform: uppercase; font-size: 7.5px; display: block; }
        .notice { margin-top: 8px; padding: 5px 8px; background: #fef9c3; border: 1px solid #facc15; color: #854d0e; font-size: 8.5px; font-weight: 600; text-align: center; }

        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; gap: 8px; justify-content: flex-end; padding: 8px 26px; background: #263B8B; }
        .toolbar button { font: 600 12px sans-serif; padding: 6px 14px; border-radius: 6px; border: 1px solid rgba(255,255,255,.4); background: transparent; color: #fff; cursor: pointer; }
        .toolbar button.primary { background: #fff; color: #263B8B; }
        @media print {
            .toolbar { display: none; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    @php
        $company = $sticker->company;
        $generated = $sticker->generated_at ?? $sticker->created_at;
        $fmtDate = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y') : '—';
    @endphp

    <div class="toolbar">
        <button class="primary" onclick="window.print()">Print</button>
        <button onclick="window.close()">Close</button>
    </div>

    @include('pdf.partials.report-head', ['company' => $company, 'mode' => 'html'])

    <div class="pdf-body">
        <div class="report-title">Motor Insurance Certificate</div>
        <p class="meta-line">
            Certificate Ref: {{ $sticker->sticker_number }}
            @if($sticker->underwriter_sticker_no)&nbsp;&middot;&nbsp; Underwriter Ref: {{ $sticker->underwriter_sticker_no }}@endif
            &nbsp;&middot;&nbsp; Underwriter: {{ $company->name }}
            &nbsp;&middot;&nbsp; Generated: {{ $generated->format('d F Y, h:i A') }}
        </p>

        <div class="section-title">Vehicle Details</div>
        <table>
            <tr><th>Registration</th><td>{{ $sticker->vehicle_registration ?? 'N/A' }}</td><th>Vehicle</th><td>{{ $sticker->car_make }} {{ $sticker->car_model }} ({{ $sticker->car_year }})</td></tr>
            <tr><th>Chassis No.</th><td>{{ $sticker->chassis_number ?? '—' }}</td><th>Engine No.</th><td>{{ $sticker->engine_number ?? '—' }}</td></tr>
            <tr><th>Colour</th><td>{{ $sticker->color ?? '—' }}</td><th>Client Type</th><td>{{ ucfirst($sticker->client_type ?? 'individual') }}</td></tr>
        </table>

        <div class="section-title">Cover Details</div>
        <table>
            <tr><th>Cover Type</th><td>{{ $sticker->cover_type ?? '—' }}</td><th>Valuation</th><td>KES {{ number_format((float) $sticker->car_valuation) }}</td></tr>
            <tr><th>Cover Start</th><td>{{ $fmtDate($sticker->cover_start_date) }}</td><th>Cover End</th><td>{{ $fmtDate($sticker->cover_end_date) }}</td></tr>
            <tr class="total-row"><td colspan="2">Premium Paid</td><td colspan="2" style="text-align:right">KES {{ number_format((float) $sticker->premium) }}</td></tr>
        </table>
    </div>

    <div class="cutout-hint">&#9986; Cut along the dashed border and affix to the inside of the windscreen</div>
    <div class="sticker">
        <div class="top">
            <span class="brand">{{ $company->name }}</span>
            <span class="num">{{ $sticker->sticker_number }}</span>
        </div>
        <div class="grid">
            <div><b>Registration</b>{{ $sticker->vehicle_registration ?? 'N/A' }}</div>
            <div><b>Vehicle</b>{{ $sticker->car_make }} {{ $sticker->car_model }}</div>
            <div><b>Cover</b>{{ $sticker->cover_type ?? '—' }}</div>
            <div><b>Valid Until</b>{{ $fmtDate($sticker->cover_end_date) }}</div>
        </div>
        <div class="notice">This sticker must be displayed on the vehicle windscreen at all times.</div>
    </div>

    <div class="pdf-footer-text">
        KENYA | UGANDA | TANZANIA | Policy subject to {{ $company->name }} standard terms and conditions.<br>
        LOLC Microfinance Bank &middot; www.micglobalrisks.com
    </div>

    <script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 500); });</script>
</body>
</html>
