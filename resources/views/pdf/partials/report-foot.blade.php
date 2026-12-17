@php
    $__html = ($mode ?? 'pdf') === 'html';
    $__lolc = $__html ? asset('images/LOLC-Kenya.webp') : public_path('images/LOLC-Kenya.webp');
    $__mic = $__html ? asset('images/mic_logo.webp') : public_path('images/mic_logo.webp');
@endphp
<div class="pdf-footer-text">
    <table class="report-footer-lockup" cellpadding="0" cellspacing="0">
        <tr>
            @if(file_exists($__lolc) || $__html)
            <td class="report-footer-logo"><img src="{{ $__lolc }}" alt="LOLC Microfinance Bank"></td>
            @endif
            <td class="report-footer-partner">In partnership with</td>
            @if(file_exists($__mic) || $__html)
            <td class="report-footer-mic"><img src="{{ $__mic }}" alt="MIC Global Risks Limited"></td>
            @endif
            <td class="report-footer-copy">KENYA | UGANDA | TANZANIA &middot; This is a computer-generated report.<br>www.micglobalrisks.com</td>
        </tr>
    </table>
</div>
