@props([
    'title' => 'Notification',
    'subtitle' => '',
    'message' => null,
])
@php
    $lolcLogo = $message ? $message->embed(public_path('images/LOLC-Kenya-email.png')) : asset('images/LOLC-Kenya-email.png');
    $micLogo = $message ? $message->embed(public_path('images/mic_logo-email.png')) : asset('images/mic_logo-email.png');
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        body { margin: 0; padding: 0; background: #ffffff; color: #3f3f46; font-family: 'Segoe UI', Arial, sans-serif; }
        .wrapper { max-width: 680px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; overflow: hidden; }
        .topbar { height: 8px; background: #263B8B; }
        .letterhead { background: #263B8B; }
        .letterhead-table { width: 100%; border-collapse: collapse; }
        .letterhead-logo { width: 210px; padding: 20px 24px; background: #263B8B; vertical-align: middle; }
        .letterhead-logo img { display: block; max-height: 26px; max-width: 80px; }
        .letterhead-title { padding: 24px 28px; vertical-align: middle; text-align: right; }
        .letterhead-title .eyebrow { color: #f8b4b8; font-size: 10px; font-weight: 700; letter-spacing: .18em; text-transform: uppercase; }
        .letterhead-title h1 { margin: 4px 0 0; color: #ffffff; font-size: 24px; line-height: 1.2; letter-spacing: .04em; text-transform: uppercase; }
        .hero { padding: 30px 34px 18px; background: #ffffff; }
        .hero h2 { margin: 0; color: #263B8B; font-size: 21px; line-height: 1.3; }
        .hero p { margin: 8px 0 0; color: #64748b; font-size: 13px; line-height: 1.6; }
        .content { padding: 28px 38px 36px; background: #ffffff; color: #3f3f46; font-size: 13.5px; line-height: 1.8; }
        .content p { margin: 0 0 16px; }
        .content h2 { margin: 24px 0 10px; padding-left: 9px; border-left: 3px solid #ED1D25; color: #263B8B; font-size: 12px; letter-spacing: .08em; text-transform: uppercase; }
        .content h2:first-of-type { margin-top: 0; }
        .details { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .details td { padding: 10px 12px; border-bottom: 1px solid #e2e8f0; font-size: 12px; vertical-align: top; }
        .details tr:nth-child(even) td { background: #f8fafc; }
        .details td:first-child { width: 40%; color: #64748b; font-weight: 600; }
        .details td:last-child { color: #263B8B; font-weight: 700; }
        .highlight { margin: 8px 0 20px; padding: 16px 18px; background: #e9ecf7; border: 1px solid #c7cff0; border-radius: 8px; text-align: center; }
        .highlight .label { color: #ED1D25; font-size: 10px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        .highlight .value { margin-top: 5px; color: #263B8B; font-size: 22px; font-weight: 800; }
        .note { margin: 16px 0; padding: 13px 16px; background: #fff8e8; border: 1px solid #f5d99a; border-left: 3px solid #ED1D25; border-radius: 6px; color: #7c5200; }
        .button { display: inline-block; padding: 11px 24px; background: #ED1D25; border-radius: 6px; color: #ffffff !important; font-size: 13px; font-weight: 700; text-decoration: none; }
        .utility { padding: 8px 38px 20px; background: #ffffff; color: #94a3b8; font-size: 10px; line-height: 1.6; text-align: left; }
        .utility a { color: #64748b; text-decoration: underline; }
        .footer { background: #263B8B; padding: 26px 38px; }
        .footer-table { width: 100%; border-collapse: collapse; }
        .footer-table td { vertical-align: middle; }
        .footer .brand { color: #ffffff; font-size: 18px; font-weight: 700; }
        .footer .muted { margin-top: 3px; color: rgba(255,255,255,.66); font-size: 10px; line-height: 1.6; }
        .footer .accent { color: #f8b4b8; }
        .footer img { display: block; max-height: 34px; max-width: 120px; padding: 4px 8px; background: #ffffff; border-radius: 4px; }
        @media only screen and (max-width: 600px) {
            .letterhead-logo { width: auto; padding: 12px 14px; }
            .letterhead-title { padding: 12px 14px; text-align: center; }
            .letterhead-title h1 { font-size: 19px; }
            .hero, .content, .utility, .footer { padding-left: 20px; padding-right: 20px; }
        }
    </style>
</head>
<body>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ffffff;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <div class="wrapper">
                    <div class="topbar"></div>

                    <div class="letterhead">
                        <table role="presentation" class="letterhead-table" cellpadding="0" cellspacing="0">
                            <tr>
                                <td class="letterhead-logo">
                                    <table role="presentation" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td colspan="2" style="text-align:center;padding-bottom:4px;"><span style="display:inline-block;background:#ffffff;border-radius:3px;padding:2px 5px;"><img src="{{ $lolcLogo }}" alt="LOLC Microfinance Bank" style="width:180px;max-width:100%;height:auto;"></span></td>
                                        </tr>
                                        <tr>
                                            <td style="padding:0 5px;vertical-align:middle;color:rgba(255,255,255,.65);font-size:7px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;line-height:1.2;text-align:right;">In partnership with</td>
                                            <td style="vertical-align:middle;"><span style="display:inline-block;background:#ffffff;border-radius:3px;padding:2px 5px;"><img src="{{ $micLogo }}" alt="MIC Global Risks Limited" style="width:120px;max-width:100%;height:auto;"></span></td>
                                        </tr>
                                    </table>
                                </td>
                                <td class="letterhead-title">
                                    <div class="eyebrow">LOLC Motor Vehicle Insurance Portal</div>
                                    <h1>{{ $title }}</h1>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="content">
                        @if($subtitle)
                            <p style="margin:0 0 18px;color:#64748b;font-size:12px;line-height:1.6;">{{ $subtitle }}</p>
                        @endif
                        {{ $slot }}
                    </div>

                    <div class="utility">
                        <a href="mailto:{{ config('mail.from.address') }}?subject=Unsubscribe">Unsubscribe</a>
                        <span>|</span>
                        <a href="{{ url('/profile') }}">Update preferences</a>
                        <span>|</span>
                        <a href="{{ url('/') }}">View in browser</a>
                    </div>

                    <div class="footer">
                        <table role="presentation" class="footer-table" cellpadding="0" cellspacing="0">
                            <tr>
                                <td style="vertical-align:top;">
                                    <div class="brand">LOLC Microfinance Bank</div>
                                    <div class="muted">Motor Insurance Services</div>
                                    <div class="muted">www.micglobalrisks.com</div>
                                    <div class="muted" style="margin-top:8px;">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</div>
                                </td>
                                <td align="right" style="width:220px;vertical-align:top;">
                                    <table role="presentation" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td style="vertical-align:middle;"><span style="display:inline-block;background:#ffffff;border-radius:3px;padding:2px 5px;"><img src="{{ $lolcLogo }}" alt="LOLC Microfinance Bank" style="width:120px;max-width:100%;height:auto;"></span></td>
                                            <td style="padding:0 5px;vertical-align:middle;color:rgba(255,255,255,.65);font-size:7px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">In partnership with</td>
                                            <td style="vertical-align:middle;"><span style="display:inline-block;background:#ffffff;border-radius:3px;padding:2px 5px;"><img src="{{ $micLogo }}" alt="MIC Global Risks Limited" style="width:80px;max-width:100%;height:auto;"></span></td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
