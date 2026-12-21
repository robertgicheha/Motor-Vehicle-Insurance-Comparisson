<x-emails.process-notification
    :message="$message"
    title="Insurance Quotation Generated"
    :subtitle="$quotation->quotation_number"
>
    <p>Dear Customer,</p>

    <p>A quotation with the quotation no <strong>{{ $quotation->quotation_number }}</strong> has been generated successfully.</p>

    <p>Thank you for choosing <strong>{{ $quotation->company->name }}</strong>. Please find a summary of your quotation below.</p>

    @php $_epRate = $breakdown['premium_rate'] ?? 6.5; @endphp
    <div class="premium-box">
        <div class="label">Total Premium</div>
        <div class="amount">KES {{ number_format($breakdown['total_premium'] ?? $quotation->total_premium, 2) }}</div>
    </div>
    <p style="font-size:11px;color:#94a3b8;text-align:center">The amount above is subject to the underwriter's confirmation.</p>

    <table class="details-table">
        <tr><td>Quotation Number</td><td>{{ $quotation->quotation_number }}</td></tr>
        <tr><td>Insurance Company</td><td>{{ $quotation->company->name }}</td></tr>
        <tr><td>Vehicle</td><td>{{ $quotation->car_make }} {{ $quotation->car_model }} ({{ $quotation->car_year }})</td></tr>
        <tr><td>Registration</td><td>{{ $quotation->car_registration ?? 'N/A' }}</td></tr>
        <tr><td>Vehicle Valuation</td><td>KES {{ number_format($quotation->car_valuation, 2) }}</td></tr>
        <tr><td>Basic Premium ({{ $_epRate }}%)</td><td>KES {{ number_format($breakdown['basic_premium'] ?? $quotation->premium, 2) }}</td></tr>
        @if(($breakdown['pvt_premium'] ?? 0) > 0)
        <tr><td>&nbsp;&nbsp;&nbsp;PVT</td><td>KES {{ number_format($breakdown['pvt_premium'], 2) }}</td></tr>
        @endif
        @if(($breakdown['pll_total'] ?? 0) > 0)
        <tr><td>&nbsp;&nbsp;&nbsp;PLL</td><td>KES {{ number_format($breakdown['pll_total'], 2) }}</td></tr>
        @endif
        @if(($breakdown['levis'] ?? 0) > 0)
        <tr><td>&nbsp;&nbsp;&nbsp;Levies</td><td>KES {{ number_format($breakdown['levis'], 2) }}</td></tr>
        @endif
        <tr><td>Cover Type</td><td>Comprehensive</td></tr>
        <tr><td>Status</td><td>{{ ucfirst($quotation->status) }}</td></tr>
        <tr><td>Valid Until</td><td>{{ $quotation->created_at->addDays(15)->format('d M Y') }}</td></tr>
    </table>

    <p>Please find the detailed quotation PDF attached to this email. You can also view and download your quotation at any time by visiting our portal.</p>

    <p style="text-align:center">
        <a href="{{ $url ?? '#' }}" class="btn">View Quotation Online</a>
    </p>
</x-emails.process-notification>
