<x-emails.process-notification
    :message="$message"
    :title="$label"
    :subtitle="config('app.name')"
>
    <p>The claims report you requested is attached to this email as a PDF.</p>
    <p style="color:#6b7280;font-size:12px">Generated {{ now()->format('d F Y, h:i A') }}.</p>
</x-emails.process-notification>
