@php
    $company = $quotation->company;
    $slug = strtoupper($company->slug ?? '');
    $companyMeta = [
        'GA' => [
            'color' => '#005baa',
            'address' => 'GA Insurance Ltd, GA Building, Hospital Road, Upper Hill, P.O. Box 42166 - 00100 Nairobi',
            'website' => 'www.gainsurance.co.ke',
            'img' => asset('images/GA Insurance.png'),
        ],
        'BRITAM' => [
            'color' => '#0071bc',
            'address' => 'Britam General Insurance Company (Kenya) Limited, Britam Centre, Junction of Mara and Ragati Road, Upper Hill, P.O. BOX 30375 - 0100 Nairobi',
            'website' => 'www.britam.com',
            'img' => asset('images/britam_logo.png'),
        ],
        'SANLAM' => [
            'color' => '#1d3c6e',
            'address' => 'Sanlam Allianz Insurance Company Limited, Sanlam Tower, Hospital Road, Upper Hill, P.O. Box 30522 - 00100 Nairobi',
            'website' => 'www.sanlam.co.ke',
            'img' => asset('images/Sanlam-Allianz.png'),
        ],
    ];
    $meta = $companyMeta[$slug] ?? ['color' => '#0066B3', 'address' => '', 'website' => 'www.micglobalrisks.com', 'img' => $company->logoUrl()];
    $now = now()->format('d F Y');
    $isPsv = strtoupper($quotation->vehicle_type ?? 'private') === 'PSV';
@endphp

{{-- LOLC / MIC PARTNERSHIP BANNER --}}
@php
    $__lolcLogoPath = public_path('images/LOLC-Kenya.webp');
    $__micPartnerLogoPath = public_path('images/mic_logo.webp');
@endphp
@if(file_exists($__lolcLogoPath))
<div class="mic-banner">
    <table style="margin:0 auto;border-collapse:collapse">
        <tr>
            <td style="padding:0 4px;vertical-align:middle"><img src="{{ $__lolcLogoPath }}" alt="LOLC Microfinance Bank" style="max-height:14px;max-width:95px"></td>
            <td style="padding:0 4px;vertical-align:middle;font-size:5px;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:#64748b">In partnership with</td>
            @if(file_exists($__micPartnerLogoPath))
            <td style="padding:0 4px;vertical-align:middle"><img src="{{ $__micPartnerLogoPath }}" alt="MIC Global Risks Limited" style="max-height:15px;max-width:68px"></td>
            @endif
        </tr>
    </table>
</div>
@endif

{{-- LETTERHEAD BANNER --}}
<div class="letterhead">
    <div class="lh-left">
        @php $__logoPath = $company->logoPath() ?? ''; @endphp
        @if($__logoPath && file_exists($__logoPath))
            <img src="{{ $__logoPath }}" alt="{{ $company->name }}" onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
        @else
            <img src="{{ $meta['img'] ?? '' }}" alt="{{ $company->name }}" onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
        @endif
        <span class="lh-fallback-name">{{ $company->name }}</span>
        <div class="lh-caption">
            <span class="lh-company-name">{{ $company->name }}</span>
        </div>
    </div>
    <div class="lh-right">
        <p>{{ $meta['address'] }}</p>
    </div>
</div>

{{-- BODY --}}
<div class="pdf-body">
    <table class="date-ref-row">
        <tr>
            <td style="border:none;padding:0;text-align:left">Date: {{ $now }}</td>
            <td style="border:none;padding:0;text-align:right">Quotation No: <strong>{{ $quotation->quotation_number }}</strong></td>
        </tr>
    </table>
    <p>Dear Customer,</p>
    <div class="re-row">
        <h2>RE: {{ $isPsv ? 'Motor PSV(Chauffer Driven) Insurance Quote' : 'Motor Private Insurance Quote' }}</h2>
    </div>

    <div class="section-title" style="margin-top:4px">Vehicle Details</div>
    <table class="grid-2col">
        <tbody>
            <tr>
                <td style="font-weight:bold;background:#f8f9fb">Registration No</td><td>{{ $quotation->car_registration ?: '—' }}</td>
                <td style="font-weight:bold;background:#f8f9fb">Make of Vehicle</td><td>{{ $quotation->car_make ?: '—' }}</td>
            </tr>
            <tr>
                <td style="font-weight:bold;background:#f8f9fb">Model No</td><td>{{ $quotation->car_model ?: '—' }}</td>
                <td style="font-weight:bold;background:#f8f9fb">Chassis No</td><td>{{ $quotation->resolved_chassis_number ?: '—' }}</td>
            </tr>
            <tr>
                <td style="font-weight:bold;background:#f8f9fb">Engine No</td><td>{{ $quotation->engine_number ?: '—' }}</td>
                <td style="font-weight:bold;background:#f8f9fb">Year of Make</td><td>{{ $quotation->car_year ?: '—' }}</td>
            </tr>
            <tr>
                <td style="font-weight:bold;background:#f8f9fb">Valuation of Vehicle</td><td>KES {{ number_format($quotation->car_valuation, 2) }}</td>
                <td style="font-weight:bold;background:#f8f9fb">Number of Passengers</td><td>{{ $quotation->num_passengers ?? 1 }}</td>
            </tr>
        </tbody>
    </table>

    @php
        $__companyRates = $quotation->company->rates()
            ->where('vehicle_type', $quotation->vehicle_type ?? 'private')
            ->get()
            ->groupBy('category');

        // Recomputed fresh (not the frozen $quotation->breakdown JSON) so the
        // PDF always reflects the current rate configuration and formula —
        // e.g. an older quotation's stored breakdown predates the Training
        // Levy / Policy Holder Fund split and would otherwise show 0.00 for
        // both, even though the underwriter's rates have since been updated.
        $_breakdown = app(\App\Services\PremiumCalculationService::class)->calculate(
            $quotation->company,
            (float) $quotation->car_valuation,
            $quotation->vehicle_type ?? 'private',
            true,
            $quotation->num_passengers ?? 1,
            true,
            false
        );
        $_pllPerPerson = $_breakdown['pll_per_person'] ?? 0;
        $_numPassengers = $quotation->num_passengers ?? 1;
        $_pllTotal = $_breakdown['pll_total'] ?? ($_pllPerPerson * $_numPassengers);
        $_premRateApplied = $_breakdown['premium_rate'] ?? 6.5;
        $_pvtRate = $_breakdown['pvt_rate'] ?? 0;
        $_pvtPremium = $_breakdown['pvt_premium'] ?? $quotation->pvt_premium ?? 0;
        $_trainingLevyRate = $_breakdown['training_levy_rate'] ?? 0.2;
        $_trainingLevy = $_breakdown['training_levy'] ?? 0;
        $_policyHolderFundRate = $_breakdown['policy_holder_fund_rate'] ?? 0.25;
        $_policyHolderFund = $_breakdown['policy_holder_fund'] ?? 0;
        $_stampDuty = $_breakdown['stamp_duty'] ?? 40;
        $_excessOD = $_breakdown['excess_own_damage'] ?? 0;
        $_excessTheft = $_breakdown['excess_theft'] ?? 0;

        // A closure (not a bare function) — this @php block can run more than
        // once per request (e.g. this partial is included once per underwriter
        // on the combined "compare all" PDF), and PHP cannot redeclare a
        // top-level function.
        //
        // For a percentage-based item (e.g. "10%, min KES 50,000") this shows
        // the actual computed KES amount for this vehicle's valuation — via
        // Rate::computeAmountFor(), which floors at min_value and caps at
        // max_value — rather than the raw configuration rule.
        $fmtRateValue = function ($r) use ($quotation) {
            $computed = $r->computeAmountFor((float) $quotation->car_valuation);
            if ($computed !== null) {
                return 'KES ' . number_format($computed, 2);
            }
            if ($r->value && $r->value > 0) {
                return 'KES ' . number_format($r->value, 0);
            }
            if ($r->min_premium && $r->min_premium > 0) {
                return 'KES ' . number_format($r->min_premium, 0) . ' (min premium)';
            }
            return $r->notes ? substr($r->notes, 0, 60) : '';
        };
    @endphp

    <div class="section-title">Premium Total</div>
    <table class="pdf-uniform">
        <thead><tr><th>Description</th><th style="text-align:right">Rate / Additional Info</th><th style="text-align:right">Amount (KES)</th></tr></thead>
        <tbody>
            <tr><td>Estimated Vehicle Value</td><td style="text-align:right">—</td><td style="text-align:right;font-weight:bold">{{ number_format($quotation->car_valuation, 2) }}</td></tr>
            <tr><td>Basic Annual Premium</td><td style="text-align:right">{{ \App\Models\Rate::fmtPercent($_premRateApplied) }}%</td><td style="text-align:right">{{ number_format($_breakdown['basic_premium'] ?? $quotation->premium, 2) }}</td></tr>
            @if($_pvtPremium > 0 || $_pvtRate > 0)
            <tr><td>PVT(Political Violence &amp; Terrorism Extension)</td><td style="text-align:right">{{ \App\Models\Rate::fmtPercent($_pvtRate) }}%</td><td style="text-align:right">{{ number_format($_pvtPremium, 2) }}</td></tr>
            @endif
            @if($_pllTotal > 0)
            <tr><td>PLL Premium ({{ $_numPassengers }} pax)</td><td style="text-align:right">KES {{ number_format($_pllPerPerson, 0) }}/pax</td><td style="text-align:right">{{ number_format($_pllTotal, 2) }}</td></tr>
            @endif
            <tr><td>Training Levy</td><td style="text-align:right">{{ \App\Models\Rate::fmtPercent($_trainingLevyRate) }}%</td><td style="text-align:right">{{ number_format($_trainingLevy, 2) }}</td></tr>
            <tr><td>Policy Holder Fund</td><td style="text-align:right">{{ \App\Models\Rate::fmtPercent($_policyHolderFundRate) }}%</td><td style="text-align:right">{{ number_format($_policyHolderFund, 2) }}</td></tr>
            <tr><td>Stamp Duty</td><td style="text-align:right">-</td><td style="text-align:right">{{ number_format($_stampDuty, 2) }}</td></tr>
            <tr><td>Excess Protector (Own Damage)</td><td style="text-align:right">—</td><td style="text-align:right">No Cover</td></tr>
            <tr><td>Excess Protector (Theft)</td><td style="text-align:right">—</td><td style="text-align:right">No Cover</td></tr>
            <tr><td>Loss of Use</td><td style="text-align:right">—</td><td style="text-align:right">Not Applicable</td></tr>
        </tbody>
        <tfoot>
            <tr class="total-row"><td>Total Premium (incl. taxes)</td><td style="text-align:right">—</td><td style="text-align:right">{{ number_format($_breakdown['total_premium'] ?? $quotation->total_premium, 2) }}</td></tr>
        </tfoot>
    </table>

    @php
        $_benefitsItems = $__companyRates->get('Cover Limits', collect())
            ->merge($__companyRates->get('Extras', collect()))
            ->reject(fn($r) => $r->item_name === 'Geographical Area');
        $_thirdPartyItems = $__companyRates->get('Third Party Limits', collect());
        $_excessItems = $__companyRates->get('Excess', collect());
        $_specialConditionItems = $__companyRates->get('Additional Cover', collect());
    @endphp

    @if($_benefitsItems->isNotEmpty())
    <div class="section-title">BENEFITS / COVER LIMITS</div>
    <table class="pdf-uniform">
        <thead><tr><th>Benefit</th><th style="text-align:right">Rate / Additional Info</th><th style="text-align:right">Limit (KES)</th></tr></thead>
        <tbody>
        @foreach($_benefitsItems as $r)
            <tr>
                <td>{{ $r->item_name }}</td>
                <td style="text-align:right">{{ (float) $r->percentage > 0 ? \App\Models\Rate::fmtPercent($r->percentage).'%' : ($r->notes ?: 'Covered') }}</td>
                <td style="text-align:right">{{ $r->value > 0 ? number_format($r->value, 0) : '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif

    @if($_thirdPartyItems->isNotEmpty())
    <div class="section-title">THIRD PARTY LIMITS OF LIABILITY</div>
    <table class="pdf-uniform">
        <thead><tr><th>Cover</th><th style="text-align:right">Rate / Additional Info</th><th style="text-align:right">Limit (KES)</th></tr></thead>
        <tbody>
        @foreach($_thirdPartyItems as $r)
            <tr>
                <td>{{ $r->item_name }}</td>
                <td style="text-align:right">{{ (float) $r->percentage > 0 ? \App\Models\Rate::fmtPercent($r->percentage).'%' : ($r->notes ?: 'Covered') }}</td>
                <td style="text-align:right">{{ $r->value > 0 ? number_format($r->value, 0) : '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif

    @if($_excessItems->isNotEmpty())
    <div class="section-title">POLICY EXCESSES</div>
    <table class="pdf-uniform">
        <thead><tr><th>Excess Type</th><th style="text-align:right">Rate / Additional Info</th><th style="text-align:right">Excess Amount</th></tr></thead>
        <tbody>
        @foreach($_excessItems as $r)
            <tr>
                <td>{{ $r->item_name }}</td>
                <td style="text-align:right">{{ (float) $r->percentage > 0 ? \App\Models\Rate::fmtPercent($r->percentage).'%' : ($r->notes ?: 'Standard') }}</td>
                <td style="text-align:right">{{ $fmtRateValue($r) ?: 'Not Applicable' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif

    @if($_specialConditionItems->isNotEmpty())
    <div class="section-title">SPECIAL CONDITIONS</div>
    <table class="pdf-uniform">
        <thead><tr><th>Condition</th><th style="text-align:right">Rate / Additional Info</th><th style="text-align:right">Status / Details</th></tr></thead>
        <tbody>
        @foreach($_specialConditionItems as $r)
            <tr>
                <td>{{ $r->item_name }}</td>
                <td style="text-align:right">{{ (float) $r->percentage > 0 ? \App\Models\Rate::fmtPercent($r->percentage).'%' : 'Policy condition' }}</td>
                <td style="text-align:right;font-size:6.8px">{{ $r->notes ?? '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif

    @php
        $_excessProtectorPDF = $__companyRates->get('Additional Cover') ? $__companyRates->get('Additional Cover')->firstWhere('item_name', 'Excess Protector') : null;
        $_geoAreaPDF = $__companyRates->get('Cover Limits') ? $__companyRates->get('Cover Limits')->firstWhere('item_name', 'Geographical Area') : null;
        $_optionalBenefitsPDF = $__companyRates->get('Optional Benefits', collect());
    @endphp

    <div class="section-title">ADDITIONAL INFO</div>
    <table class="pdf-uniform">
        <thead><tr><th>Item</th><th style="text-align:right">Rate / Additional Info</th><th style="text-align:right">Details</th></tr></thead>
        <tbody>
            @if($_excessProtectorPDF)
            <tr><td style="font-weight:bold">Excess Protector</td><td style="text-align:right">{{ (float) $_excessProtectorPDF->percentage > 0 ? \App\Models\Rate::fmtPercent($_excessProtectorPDF->percentage).'%' : 'Benefit' }}</td><td style="text-align:right;font-size:6.8px">{{ $_excessProtectorPDF->notes ?? '—' }}</td></tr>
            @endif
            @if($_geoAreaPDF)
            <tr><td style="font-weight:bold">Geographical Area</td><td style="text-align:right">{{ (float) $_geoAreaPDF->percentage > 0 ? \App\Models\Rate::fmtPercent($_geoAreaPDF->percentage).'%' : 'Region' }}</td><td style="text-align:right;font-size:6.8px">{{ $_geoAreaPDF->notes ?? ($_geoAreaPDF->value > 0 ? 'KES ' . number_format($_geoAreaPDF->value, 0) : '—') }}</td></tr>
            @endif
            @foreach($_optionalBenefitsPDF as $r)
            <tr><td style="font-weight:bold">{{ $r->item_name }}</td><td style="text-align:right">{{ (float) $r->percentage > 0 ? \App\Models\Rate::fmtPercent($r->percentage).'%' : 'Optional' }}</td><td style="text-align:right;font-size:6.8px">{{ $r->notes ?: ($r->value > 0 ? 'KES ' . number_format($r->value, 0) : '—') }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <p style="font-size:6.5px;color:#64748b;margin-top:3px">
        Geographical limit: The geographical area is specified in the Special Conditions above.
    </p>
</div>

{{-- FOOTER --}}
<div class="pdf-footer-text">
    Quotation {{ $quotation->quotation_number }} | This is a computer-generated document.
</div>
