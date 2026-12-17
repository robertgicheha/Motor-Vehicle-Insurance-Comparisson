<x-emails.process-notification
    :message="$message"
    :title="$eventLabel"
    :subtitle="'Account security update for ' . $username"
>
    <p>Hello {{ $recipientName ?: $username }},</p>

    <p>The password for your {{ config('app.name') }} account (<strong>{{ $username }}</strong>) has been updated.</p>

    @if($newPassword)
        <div class="highlight">
            <div class="label">New credentials</div>
            <div class="value" style="font-size:15px;word-break:break-all;">{{ $username }}</div>
            <div style="margin-top:6px;color:#263B8B;font-size:13px;font-weight:700;word-break:break-all;">{{ $newPassword }}</div>
        </div>
    @endif

    <p style="margin-top:20px;">
        <a href="{{ $loginUrl }}" class="button">Sign In</a>
    </p>

    <div class="note">
        <strong>Security notice:</strong> If you did not expect this change, contact your administrator immediately.
    </div>
</x-emails.process-notification>
