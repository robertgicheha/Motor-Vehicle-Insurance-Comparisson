<x-emails.process-notification
    :message="$message"
    title="Insurance Certificate Generated"
    :subtitle="$sticker->sticker_number"
>
    <p>Dear Sir/Madam,</p>

    <p>Your motor insurance certificate has been successfully generated with <strong>{{ $sticker->company->name }}</strong>. Please find a summary of your certificate below.</p>

    <div class="premium-box">
        <div class="label">Premium</div>
        <div class="amount">KES {{ number_format($sticker->premium, 2) }}</div>
    </div>

    <table class="details-table">
        <tr><td>Certificate Number</td><td>{{ $sticker->sticker_number }}</td></tr>
        <tr><td>Insurance Company</td><td>{{ $sticker->company->name }}</td></tr>
        <tr><td>Vehicle</td><td>{{ $sticker->car_make }} {{ $sticker->car_model }} ({{ $sticker->car_year }})</td></tr>
        <tr><td>Registration</td><td>{{ $sticker->vehicle_registration ?? 'N/A' }}</td></tr>
        <tr><td>Vehicle Valuation</td><td>KES {{ number_format($sticker->car_valuation, 2) }}</td></tr>
        <tr><td>Cover Type</td><td>{{ $sticker->cover_type }}</td></tr>
        <tr><td>Status</td><td><span class="badge">{{ $sticker->display_status }}</span></td></tr>
    </table>

    <p>Please find the detailed certificate PDF attached to this email. You can also view and download your certificate at any time.</p>

    <p style="text-align:center">
        <a href="{{ $url ?? '#' }}" class="btn">View Certificate Online</a>
    </p>
</x-emails.process-notification>
