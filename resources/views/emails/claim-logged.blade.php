<x-emails.process-notification
    :message="$message"
    title="New Claim Logged"
    :subtitle="'Claim ID ' . ($claim['claim_number'] ?? 'N/A') . ' · ' . config('app.name')"
>
    <div style="border:2px solid #dc2626;background:#fef2f2;border-radius:8px;padding:12px 16px;margin-bottom:18px;">
        <strong style="color:#b91c1c;text-transform:uppercase;letter-spacing:.06em;font-size:12px;">High Importance &mdash; Action Required</strong>
        <p style="margin:6px 0 0;color:#7f1d1d;font-size:12px;">This is a new motor insurance claim that requires your attention. Please acknowledge it within <strong>{{ (int) config('services.claims.response_minutes', 30) }} minutes</strong>.</p>
    </div>
    <p>Dear {{ $claim['company_name'] ?? 'Underwriter' }},</p>
    <p>A new motor insurance claim has been logged on the LOLC Motor Vehicle Insurance Portal. The claim details are provided below for your review and action.</p>

    <h2>Claim Reference</h2>
    <table class="details">
        <tr>
            <td>Claim ID</td>
            <td>{{ $claim['claim_number'] ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td>Underwriter</td>
            <td>{{ $claim['company_name'] ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td>Type of Claim</td>
            <td>
                {{ $claim['claim_type'] ?? 'N/A' }}
                @if(!empty($claim['claim_type_other'])) — {{ $claim['claim_type_other'] }} @endif
            </td>
        </tr>
    </table>

    <h2>Vehicle Details</h2>
    <table class="details">
        <tr>
            <td>Registration No</td>
            <td>{{ $claim['registration_number'] ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td>Make / Model</td>
            <td>{{ trim(($claim['vehicle_details']['make'] ?? '') . ' ' . ($claim['vehicle_details']['model'] ?? '')) ?: 'N/A' }}</td>
        </tr>
    </table>

    <h2>Incident Details</h2>
    <table class="details">
        <tr>
            <td>Incident Date</td>
            <td>{{ \Carbon\Carbon::parse($claim['incident_date'])->format('d M Y') }}</td>
        </tr>
        <tr>
            <td>Police Notified</td>
            <td>{{ $claim['police_notified'] ? 'Yes' : 'No' }}</td>
        </tr>
    </table>

    <div class="note">
        <strong>Incident description:</strong><br>
        {{ $claim['incident_description'] }}
    </div>

    @if(!empty($claim['attachment_count']))
        <p>{{ $claim['attachment_count'] }} supporting document(s) are attached to this email for your review.</p>
    @endif

    <p><strong>Please review this claim and respond to this email thread with your official claim number and decision within {{ (int) config('services.claims.response_minutes', 30) }} minutes.</strong></p>
</x-emails.process-notification>
