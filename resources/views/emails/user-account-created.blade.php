<x-emails.process-notification
    :message="$message"
    title="User Registration Details"
    :subtitle="'Welcome to ' . config('app.name')"
>
    <p>Dear {{ $recipientName }},</p>
    <p>An account has been created for you on the LOLC Motor Vehicle Insurance Portal. Use the credentials below to sign in and complete your profile.</p>

    <div class="highlight">
        <div class="label">Login URL</div>
        <div class="value" style="font-size: 16px; word-break: break-all;">{{ $loginUrl }}</div>
    </div>

    <h2>Account Credentials</h2>
    <table class="details">
        <tr>
            <td>Username</td>
            <td>{{ $username }}</td>
        </tr>
        <tr>
            <td>Password</td>
            <td>{{ $password }}</td>
        </tr>
    </table>

    <div class="note">
        <strong>Security notice:</strong> Please change your password after your first login and do not share these credentials.
    </div>

    <p style="margin-top: 20px;">
        <a href="{{ $loginUrl }}" class="button">Sign In</a>
    </p>
</x-emails.process-notification>
