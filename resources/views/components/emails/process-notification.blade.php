@props([
    'title' => '',
    'subtitle' => '',
    'message' => null,
    'letterhead' => null,
    'logo' => null,
])

@php
    $config = $letterhead ?? [
        'company' => config('app.name'),
        'color' => '#263B8B',
        'address' => 'Head Office, Westpark Towers, Mpesi Lane off Muthithi Road',
        'website' => 'www.micglobalrisks.com',
    ];
    $logoPath = $logo ?: (file_exists(public_path('images/LOLC-Kenya.webp')) ? public_path('images/LOLC-Kenya.webp') : null);
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { margin: 0; padding: 0; background: #eef2f7; font-family: 'Segoe UI', Arial, sans-serif; }
        .wrapper { max-width: 620px; margin: 0 auto; background: #ffffff; border-radius: 10px; overflow: hidden; }
        .letterhead { background: #263B8B; padding: 26px 30px 22px; }
        .letterhead .lh-logo img { max-height: 40px; max-width: 200px; display: block; }
        .letterhead .lh-brand { color: #ffffff; font-size: 24px; font-weight: 700; letter-spacing: .01em; margin-top: 14px; }
        .letterhead .lh-divider { border-top: 1px solid rgba(255,255,255,.35); margin: 16px 0 12px; }
        .letterhead .lh-meta { color: rgba(255,255,255,.92); font-size: 11px; line-height: 1.7; }
        .body-content { padding: 28px 30px; color: #4b5563; font-size: 13px; line-height: 1.75; }
        .body-content p { margin: 0 0 12px; }
        .body-content .email-title { color: #374151; font-size: 16px; font-weight: 700; margin: 0 0 4px; }
        .body-content .email-subtitle { color: #9ca3af; font-size: 11px; margin: 0 0 18px; }
        .body-content h1, .body-content h2, .body-content h3 { color: #374151; font-size: 13px; font-weight: 700; margin: 20px 0 8px; }
        .body-content h2:first-of-type { margin-top: 0; }
        .body-content a { color: {{ $config['color'] }}; }
        .body-content .btn { display: inline-block; color: {{ $config['color'] }}; font-weight: 600; text-decoration: none; }
        .body-content table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        .body-content table td { padding: 5px 4px; border: 0; font-size: 12px; vertical-align: top; }
        .body-content table td:first-child { width: 42%; color: #6b7280; }
        .body-content table td:last-child { color: #374151; font-weight: 600; }
        .body-content .details-table th { text-align: left; padding: 6px 4px; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; border-bottom: 1px solid #e5e7eb; }
        .body-content .details-table td { border-bottom: 1px solid #f1f5f9; }
        .body-content .details-table td:first-child { width: auto; color: #374151; }
        .body-content .details-table td:last-child { font-weight: 400; }
        .body-content .details-table td.amount { font-weight: 700; text-align: right; }
        .body-content .premium-box { margin: 14px 0; }
        .body-content .premium-box .label { color: #6b7280; font-size: 12px; }
        .body-content .premium-box .amount { color: #374151; font-size: 14px; font-weight: 600; }
        .body-content .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 600; background: #dcfce7; color: #166534; }
        .body-content blockquote { margin: 12px 0; padding: 8px 12px; border-left: 3px solid #cbd5e1; color: #6b7280; }
        .body-content hr { border: 0; border-top: 1px solid #e5e7eb; margin: 16px 0; }
        .footer { background: #f8fafc; border-top: 1px solid #e5e7eb; padding: 20px 30px; text-align: center; color: #9ca3af; font-size: 10px; line-height: 1.8; }
        .footer img { max-height: 30px; max-width: 160px; display: block; margin: 0 auto 6px; }
        .footer .footer-brand { color: #6b7280; font-size: 11px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="letterhead">
            @if($logoPath && $message)
                <div class="lh-logo"><img src="{{ $message->embed($logoPath) }}" alt="{{ $config['company'] }}"></div>
            @endif
            <div class="lh-brand">{{ $config['company'] }}</div>
            <div class="lh-divider"></div>
            <div class="lh-meta">{!! nl2br(e($config['address'])) !!}<br>{{ $config['website'] }}</div>
        </div>

        <div class="body-content">
            @if($title)
                <div class="email-title">{{ $title }}</div>
            @endif
            @if($subtitle)
                <div class="email-subtitle">{{ $subtitle }}</div>
            @endif
            {{ $slot }}
        </div>

        <div class="footer">
            @if($logoPath && $message)
                <img src="{{ $message->embed($logoPath) }}" alt="{{ $config['company'] }}">
            @endif
            <div class="footer-brand">{{ $config['company'] }}</div>
            {{ $config['website'] }}
        </div>
    </div>
</body>
</html>
