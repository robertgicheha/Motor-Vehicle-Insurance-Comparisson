<x-emails.process-notification
    :message="$message"
    title="Your Quotation Comparison"
    :subtitle="$quotations->count() . ' underwriter' . ($quotations->count() === 1 ? '' : 's') . ' compared'"
>
    <p>Dear Customer,</p>

    <p>As requested, here is a side-by-side comparison of your motor insurance quotation across every underwriter that covers your vehicle. The full quotation document for each underwriter is attached as a single combined PDF.</p>

    <table class="details-table">
        <thead>
            <tr><th>Underwriter</th><th style="text-align:right">Rate</th><th style="text-align:right">Total Premium (KES)</th></tr>
        </thead>
        <tbody>
            @foreach($quotations as $q)
            <tr>
                <td>{{ $q->company->name }}</td>
                <td style="text-align:right">{{ \App\Models\Rate::fmtPercent($q->breakdown['premium_rate'] ?? 0) }}%</td>
                <td class="amount">{{ number_format($q->breakdown['total_premium'] ?? $q->total_premium, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <p style="margin-top:16px;font-size:12px;color:#94a3b8">
        Rates shown are subject to satisfactory valuation report and standard policy terms and conditions.
    </p>
</x-emails.process-notification>
