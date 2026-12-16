<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $unit ?? 'Stickers' }} Report</title>
    <style>
        @include('pdf.partials.report-styles')
    </style>
</head>
<body>
    @include('pdf.partials.watermark')
    @include('pdf.partials.report-head', ['company' => $company ?? null])

    <div class="pdf-body">
        @php
            $__period = ($request->date_from ?: 'All time') . ' to ' . ($request->date_to ?: 'Present');
        @endphp
        <div class="report-title">{{ $unit }} Report</div>
        <p class="meta-line">
            Report Ref: MR-{{ strtoupper(substr($unit, 0, 3)) }}-{{ now()->format('Ymd-His') }}
            &nbsp;&middot;&nbsp; Period: {{ $__period }}
            &nbsp;&middot;&nbsp; Underwriter: {{ $company->name ?? 'All Underwriters' }}
            &nbsp;&middot;&nbsp; Generated: {{ now()->format('d F Y, h:i A') }} by {{ auth()->user()?->username ?? 'System' }}
        </p>

        @include('pdf.partials.report-analytics', ['analytics' => $analytics, 'unit' => $unit, 'showDownloads' => true])

        <div class="page-break"></div>
        <div class="section-title">Detailed Report &mdash; {{ $stickers->count() }} Records</div>
        <table>
            <thead><tr>
                <th>Sticker ID</th><th>Company</th><th>Registration</th><th>Vehicle</th>
                <th style="text-align:right">Valuation</th><th style="text-align:right">Premium</th><th>Rate</th><th>Status</th><th>Date</th>
            </tr></thead>
            <tbody>
                @forelse($stickers as $s)
                    <tr>
                        <td class="mono">{{ $s->sticker_number }}</td>
                        <td>{{ $s->company?->name ?? 'N/A' }}</td>
                        <td>{{ $s->vehicle_registration ?? '—' }}</td>
                        <td>{{ $s->car_make }} {{ $s->car_model }} ({{ $s->car_year }})</td>
                        <td style="text-align:right">{{ number_format($s->car_valuation, 0) }}</td>
                        <td style="text-align:right;font-weight:bold">{{ number_format($s->premium, 2) }}</td>
                        <td>{{ $s->premium_rate }}%</td>
                        <td>{{ ucfirst($s->status) }}</td>
                        <td>{{ $s->created_at->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="muted" style="text-align:center">No records found for the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pdf-footer-text">
        KENYA | UGANDA | TANZANIA | This is a computer-generated report.<br>
        LOLC Microfinance Bank &middot; www.micglobalrisks.com
    </div>
</body>
</html>
