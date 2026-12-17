<x-emails.process-notification
    :message="$message"
    title="Password Expiry Notice"
    :subtitle="'Account security notice for ' . $username"
>
    <p>Hello {{ $recipientName ?: $username }},</p>

    <p>
        The password for your {{ config('app.name') }} account (<strong>{{ $username }}</strong>)
        @if($daysLeft > 0)
            will expire in {{ $daysLeft }} day{{ $daysLeft === 1 ? '' : 's' }}.
        @else
            has expired.
        @endif
    </p>

    <p style="margin-top:20px;">
        <a href="{{ $resetUrl }}" class="button">Reset Password</a>
    </p>

    <p style="font-size:11px;color:#64748b;">You can also sign in here: <a href="{{ $loginUrl }}" style="color:#263B8B;">{{ $loginUrl }}</a></p>
</x-emails.process-notification>
