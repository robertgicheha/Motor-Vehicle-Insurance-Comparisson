<x-emails.process-notification
    :message="$message"
    title="New Quotation Created"
    :subtitle="'Quotation ' . $quotation->quotation_number"
>
    <p>Dear {{ $admin->username }},</p>

    <p>A new quotation has been generated successfully. The quotation document is attached to this email.</p>

    <h2>Quotation Summary</h2>
    <table class="details">
        <tr><td>Quotation Number</td><td>{{ $quotation->quotation_number }}</td></tr>
        <tr><td>Underwriter</td><td>{{ $quotation->company?->name ?? 'N/A' }}</td></tr>
        <tr><td>Vehicle</td><td>{{ $quotation->vehicle_description }}</td></tr>
        <tr><td>Registration</td><td>{{ $quotation->car_registration ?: 'N/A' }}</td></tr>
        <tr><td>Total Premium</td><td>KES {{ number_format($quotation->total_premium, 2) }}</td></tr>
        <tr><td>Status</td><td>{{ ucfirst($quotation->status) }}</td></tr>
    </table>

    <p style="margin-top:20px;">
        <a href="{{ route('quotations.show', $quotation) }}" class="button">View Quotation</a>
    </p>
</x-emails.process-notification>
