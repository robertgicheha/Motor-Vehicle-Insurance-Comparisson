@php
    $__wmLolc = public_path('images/LOLC-Kenya.webp');
    $__wmMic = public_path('images/mic_logo.webp');
@endphp
<div style="position:fixed;top:32%;left:8%;width:84%;text-align:center;opacity:0.06;z-index:-1000;transform:rotate(-18deg);">
    <table style="margin:0 auto;border-collapse:collapse;">
        <tr>
            @if(file_exists($__wmLolc))
                <td style="vertical-align:middle;"><img src="{{ $__wmLolc }}" alt="" style="max-height:38px;max-width:180px;"></td>
            @endif
            <td style="padding:0 8px;vertical-align:middle;font-size:9px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#263B8B;">In partnership with</td>
            @if(file_exists($__wmMic))
                <td style="vertical-align:middle;"><img src="{{ $__wmMic }}" alt="" style="max-height:32px;max-width:130px;"></td>
            @endif
        </tr>
    </table>
    <div style="margin-top:4px;font-size:8px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#263B8B;">LOLC Microfinance Bank &middot; MIC Global Risks Limited</div>
</div>
