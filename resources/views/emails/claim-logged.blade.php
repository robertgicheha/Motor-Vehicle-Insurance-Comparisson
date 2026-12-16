<x-emails.process-notification
    title="New Claim Logged"
    :subtitle="'Claim reference ' . ($claim['claim_number'] ?? 'N/A') . ' · ' . config('app.name')"
>
    <p>Dear {{ $claim['company_name'] ?? 'Underwriter' }},</p>
    <p>A new motor insurance claim has been logged on the LOLC insurance portal. The claim details are provided below for your review and action.</p>

    @if(!empty($customer))
        <h2>Customer Details</h2>
        <table class="details">
            <tr>
                <td>Customer Name</td>
                <td>{{ $customer['name'] ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td>Customer Email</td>
                <td>{{ $customer['email'] ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td>Customer Phone</td>
                <td>{{ $customer['phone'] ?? 'N/A' }}</td>
            </tr>
        </table>
    @endif

    <h2>Claim Reference</h2>
    <table class="details">
        <tr>
            <td>Claim Number</td>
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

    <p>Please review this claim and respond to this email thread with your decision or any additional requirements.</p>
</x-emails.process-notification>
