@php
    $config = $emailSetting?->letterheadConfig() ?? [
        'company' => config('app.name'),
        'color' => '#263B8B',
        'address' => 'Head Office, Westpark Towers, Mpesi Lane off Muthithi Road',
        'website' => 'www.micglobalrisks.com',
    ];
    $logo = $emailSetting?->logoPath();
@endphp
<x-emails.process-notification :message="$message" :letterhead="$config" :logo="$logo">
    {!! $content !!}
</x-emails.process-notification>
