<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $unit ?? 'Quotations' }} Report</title>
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

        @include('pdf.partials.report-analytics', ['analytics' => $analytics, 'unit' => $unit, 'showDownloads' => false])

        <div class="page-break"></div>
        <div class="section-title">Detailed Report &mdash; {{ $quotations->count() }} Records</div>
        <table>
            <thead><tr>
                <th>Quotation #</th><th>Username</th><th>Company</th><th>Registration</th><th>Vehicle</th>
                <th style="text-align:right">Valuation</th><th style="text-align:right">Premium</th><th style="text-align:right">Total</th>
                <th>Status</th><th>Date</th>
            </tr></thead>
            <tbody>
                @forelse($quotations as $q)
                    <tr>
                        <td class="mono">{{ $q->quotation_number }}</td>
                        <td>{{ $q->user?->username ?? 'N/A' }}</td>
                        <td>{{ $q->company?->name ?? 'N/A' }}</td>
                        <td>{{ $q->car_registration ?? '—' }}</td>
                        <td>{{ $q->car_make }} {{ $q->car_model }} ({{ $q->car_year }})</td>
                        <td style="text-align:right">{{ number_format($q->car_valuation, 0) }}</td>
                        <td style="text-align:right">{{ number_format($q->premium, 2) }}</td>
                        <td style="text-align:right;font-weight:bold">{{ number_format($q->total_premium, 2) }}</td>
                        <td>{{ ucfirst($q->status) }}</td>
                        <td>{{ $q->created_at->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="muted" style="text-align:center">No records found for the selected filters.</td></tr>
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
