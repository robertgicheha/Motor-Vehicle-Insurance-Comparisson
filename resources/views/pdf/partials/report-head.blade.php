@php
    $__company = $company ?? null;
    $__html = ($mode ?? 'pdf') === 'html';
    $__lolc = $__html ? asset('images/LOLC-Kenya.webp') : public_path('images/LOLC-Kenya.webp');
    $__mic = $__html ? asset('images/mic_logo.webp') : public_path('images/mic_logo.webp');
    $__companyLogo = $__company ? ($__html ? $__company->logoUrl() : ($__company->logoPath() ?? '')) : '';
@endphp
<div class="report-brandbar">
    <table class="report-brandtable" cellpadding="0" cellspacing="0">
        <tr>
            <td class="report-brand-left">
                <table cellpadding="0" cellspacing="0">
                    <tr>
                        @if(file_exists($__lolc) || $__html)
                        <td class="report-brand-logo"><img src="{{ $__lolc }}" alt="LOLC Microfinance Bank"></td>
                        @endif
                        <td class="report-brand-partner">In partnership with</td>
                        @if(file_exists($__mic) || $__html)
                        <td class="report-brand-mic"><img src="{{ $__mic }}" alt="MIC Global Risks Limited"></td>
                        @endif
                    </tr>
                </table>
            </td>
            <td class="report-brand-right">
                @if($__company)
                    @if($__companyLogo && (file_exists($__companyLogo) || $__html))
                        <img src="{{ $__companyLogo }}" alt="{{ $__company->name }}" class="report-company-logo">
                    @endif
                    <div class="report-company-name">{{ $__company->name }}</div>
                @else
                    <div class="report-brand-tagline">Motor Insurance Reporting</div>
                @endif
            </td>
        </tr>
    </table>
</div>
