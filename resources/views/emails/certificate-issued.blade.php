<x-emails.process-notification
    title="Sticker Request"
    :subtitle="'Reference ' . $sticker_number . ' · ' . config('app.name')"
>
    <p>Dear {{ $underwriter_name }},</p>

    @if($client_type === 'corporate')
        <p>A new motor insurance sticker has been requested on behalf of the corporate client below. The KYC documents have been uploaded and scanned. Please review the client and vehicle details below, together with the attached quotation, and respond to this email thread with the sticker and policy document.</p>
    @else
        <p>A new motor insurance sticker has been requested for the individual client below. The KYC documents have been uploaded and scanned. Please review the client and vehicle details below, together with the attached quotation, and respond to this email thread with the sticker and policy document.</p>
    @endif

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
            <tr>
                <td>Client Type</td>
                <td>{{ $client_type_label }}</td>
            </tr>
        </table>
    @endif

    <div class="highlight">
        <div class="label">Total Premium</div>
        <div class="value">KES {{ $premium }}</div>
    </div>
    <p style="text-align: center; color: #94a3b8; font-size: 11px;">The amount above is subject to the underwriter's confirmation.</p>

    <h2>Vehicle Details</h2>
    <table class="details">
        <tr><td>Registration No</td><td>{{ $registration }}</td></tr>
        <tr><td>Engine No</td><td>{{ $engine_number }}</td></tr>
        <tr><td>Chassis No</td><td>{{ $chassis_number }}</td></tr>
        <tr><td>Make of Vehicle</td><td>{{ $make }}</td></tr>
        <tr><td>Model Name</td><td>{{ $model }}</td></tr>
        <tr><td>Year of Manufacture</td><td>{{ $year ?: 'N/A' }}</td></tr>
        <tr><td>Value of Vehicle</td><td>KES {{ $valuation }}</td></tr>
    </table>

    <h2>Sticker &amp; Quotation Reference</h2>
    <table class="details">
        <tr><td>Insurance Company</td><td>{{ $company }}</td></tr>
        <tr><td>Cover Type</td><td>{{ $cover_type }}</td></tr>
        <tr><td>Quotation Number</td><td>{{ $quotation_number }}</td></tr>
        <tr><td>Requested At</td><td>{{ $issued_at }}</td></tr>
    </table>

    @if($admin_notes)
        <div class="note">
            <strong>Admin notes:</strong><br>
            {{ $admin_notes }}
        </div>
    @endif

    <h2>Attached Documents</h2>
    <p>The quotation and the client's scanned KYC documents are attached for your perusal. Please respond to this thread with the sticker and policy document.</p>

    <div class="note">
        <strong>Note:</strong> Authenticity of the documents submitted is subject to verification by the bank.
    </div>
</x-emails.process-notification>
