@inject('settingModel', 'App\Models\Setting')
@php
    $__logoPath = $settingModel->getValue('logo_path', 'images/LOLC-Kenya.webp');
    $__logoUrl = $__logoPath ? (str_starts_with($__logoPath, 'images/') ? asset($__logoPath) : asset('storage/' . $__logoPath)) : asset('images/LOLC-Kenya.webp');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PSV Motor Vehicle Comprehensive Cover | LOLC Microfinance Bank</title>
<meta name="description" content="Get a comprehensive PSV (Public Service Vehicle) insurance quote from Kenya's leading insurers. Compare rates from Sanlam Allianz, GA Insurance and Definite .">
<link rel="icon" type="image/x-icon" href="{{ asset('Favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/home.css') }}">
@vite(['resources/css/app.css'])
<style>
  .page-hero{position:relative;min-height:340px;display:flex;align-items:center;overflow:hidden;background:linear-gradient(105deg,rgba(0,30,80,.85),rgba(0,60,130,.6)),url('{{ asset('images/hero/family-car.jpg') }}') center/cover}
  .page-hero-content{position:relative;z-index:2;padding:60px 48px;max-width:700px}
  .page-hero-eyebrow{color:#93c5fd;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:.12em;margin-bottom:8px}
  .page-hero h1{color:#fff;font-size:32px;font-weight:700;line-height:1.2;margin-bottom:12px}
  .page-hero p{color:rgba(255,255,255,.8);font-size:16px;line-height:1.6;margin-bottom:24px}
  .page-hero .btn-hero{display:inline-flex;align-items:center;gap:8px;background:#ED1D25;color:#fff;padding:12px 28px;border-radius:30px;font-weight:600;font-size:14px;text-decoration:none;transition:background .2s}
  .page-hero .btn-hero:hover{background:#B6161C}
  .page-section{padding:70px 40px;max-width:1200px;margin:0 auto}
  .page-section-alt{background:#F9F9FF}
  .section-label{color:var(--blue);font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.1em;margin-bottom:6px}
  .section-title{font-size:26px;font-weight:700;color:var(--text);margin-bottom:12px;text-align:center}
  .section-sub{font-size:14px;color:var(--text-muted);text-align:center;max-width:640px;margin:0 auto 40px}
  .benefits-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}
  .benefit-card{background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:24px 20px;text-align:center;transition:box-shadow .2s,transform .15s}
  .benefit-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.08);transform:translateY(-2px)}
  .benefit-icon{width:48px;height:48px;border-radius:12px;background:var(--blue-light);display:flex;align-items:center;justify-content:center;margin:0 auto 14px;color:var(--blue)}
  .benefit-card h4{font-size:14px;font-weight:600;margin-bottom:6px}
  .benefit-card p{font-size:12.5px;color:var(--text-muted);line-height:1.5}
  .rate-cards-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:20px}
  .rate-card{background:#fff;border:1.5px solid var(--border);border-radius:var(--radius);padding:20px;text-align:center;min-width:0}
  .rate-card .rate-card-logo{display:block;width:72px;height:36px;margin:0 auto 10px;object-fit:contain}
  .rate-card .rate-value{font-size:28px;font-weight:700;color:var(--blue);margin:8px 0 4px}
  .rate-card .rate-label{font-size:12px;color:var(--text-muted);margin-bottom:6px}
  .rate-card .rate-desc{font-size:11px;color:var(--text-muted);line-height:1.4}
  .company-compare{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-top:24px}
  .company-card{background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:24px 20px;text-align:center}
  .company-card .cc-logo{height:44px;margin-bottom:14px;object-fit:contain}
  .company-card h4{font-size:15px;font-weight:700;margin-bottom:10px}
  .company-card .cc-rate{font-size:22px;font-weight:700;color:var(--blue);margin-bottom:4px}
  .company-card .cc-label{font-size:11px;color:var(--text-muted);margin-bottom:12px}
  .company-card .cc-features{text-align:left;font-size:12px;line-height:1.8;color:var(--text);margin-bottom:16px}
  .company-card .cc-features li{list-style:none;display:flex;align-items:center;gap:6px}
  .company-card .cc-features li::before{content:'\2713';color:#16a34a;font-weight:700}
  .company-card .btn-cc{display:block;background:var(--blue);color:#fff;text-align:center;padding:8px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none}
  .company-card .btn-cc:hover{background:var(--blue-dark)}
  .steps-alt{display:grid;grid-template-columns:repeat(5,1fr);gap:16px}
  .step-alt-card{background:#fff;border:1.5px solid var(--border);border-radius:var(--radius);padding:20px 16px;text-align:center;position:relative}
  .step-alt-num{width:36px;height:36px;border-radius:50%;background:#263B8B;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;margin:0 auto 12px}
  .step-alt-card h4{font-size:13px;font-weight:600;margin-bottom:6px}
  .step-alt-card p{font-size:11.5px;color:var(--text-muted);line-height:1.5}
  .cta-section{background:linear-gradient(105deg,#263B8B,#0066B3);padding:60px 40px;text-align:center;color:#fff}
  .cta-section h2{font-size:28px;font-weight:700;margin-bottom:12px}
  .cta-section p{font-size:15px;opacity:.85;margin-bottom:24px;max-width:600px;margin-left:auto;margin-right:auto}
  .cta-section .btn-cta{display:inline-flex;align-items:center;gap:8px;background:#ED1D25;color:#fff;padding:14px 36px;border-radius:30px;font-weight:600;font-size:15px;text-decoration:none;transition:background .2s}
  .cta-section .btn-cta:hover{background:#B6161C}
  .contact-grid{display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:start}
  .contact-info h3{font-size:18px;font-weight:700;margin-bottom:12px}
  .contact-info p{font-size:13px;color:var(--text-muted);line-height:1.7;margin-bottom:16px}
  .contact-info .ci-item{display:flex;align-items:center;gap:10px;margin-bottom:10px;font-size:13px;color:var(--text)}
  .contact-info .ci-item svg{flex-shrink:0;color:var(--blue)}
  .contact-form .form-group{margin-bottom:14px}
  .contact-form label{display:block;font-size:12px;font-weight:600;margin-bottom:4px}
  .contact-form input,.contact-form textarea,.contact-form select{width:100%;padding:10px 12px;border:1.5px solid var(--border);border-radius:var(--radius);font-size:13px;font-family:'Montserrat',sans-serif;outline:none}
  .contact-form input:focus,.contact-form textarea:focus,.contact-form select:focus{border-color:var(--blue)}
  .contact-form .btn-submit{background:var(--blue);color:#fff;padding:10px 28px;border:none;border-radius:30px;font-weight:600;font-size:13px;cursor:pointer}
  .contact-form .btn-submit:hover{background:var(--blue-dark)}
  @media(max-width:420px){.rate-card{padding:14px 10px}.rate-card .rate-value{font-size:20px}}
  @media(max-width:768px){.benefits-grid,.rate-cards-grid{grid-template-columns:1fr 1fr}.company-compare,.steps-alt,.contact-grid{grid-template-columns:1fr}.page-hero-content{padding:40px 24px}.page-section{padding:40px 20px}.rate-cards-grid{grid-template-columns:repeat(2,1fr)}}
</style>
</head>
<body>

<x-public-header/>

<section class="page-hero">
  <div class="page-hero-content">
    <div class="page-hero-eyebrow">Motor Insurance</div>
    <h1>PSV Motor Vehicle<br>Comprehensive Cover</h1>
    <p>Protect your public service vehicle with comprehensive insurance from Kenya's leading PSV insurers. Get instant quotes, compare premiums, and download your policy — all online.</p>
    <a href="javascript:void(0)" onclick="showPsvQuoteForm()" class="btn-hero">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"/></svg>
      Get a PSV Quote
    </a>
  </div>
</section>

<section class="page-section">
  <div class="section-label" style="text-align:center">Comprehensive Cover</div>
  <h2 class="section-title">What Your PSV Motor Insurance Covers</h2>
  <p class="section-sub">Our comprehensive PSV motor vehicle policy includes the following benefits and limits designed for public service vehicles.</p>
  <div class="benefits-grid">
    <div class="benefit-card">
      <div class="benefit-icon">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M13 2 3 14h8l-1 8 10-12h-8l1-8Z"/></svg>
      </div>
      <h4>Windscreen / Glass Cover</h4>
      <p>Cover for windscreen and window glass damage up to Kshs. 50,000 (Sanlam), Kshs. 75,000 (GA) or Kshs. 30,000 (Definite).</p>
    </div>
    <div class="benefit-card">
      <div class="benefit-icon">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
      </div>
      <h4>Passenger Liability</h4>
      <p>Passenger legal liability cover up to Kshs. 3,000,000 per person and Kshs. 20,000,000 per event.</p>
    </div>
    <div class="benefit-card">
      <div class="benefit-icon">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M8 12h8"/></svg>
      </div>
      <h4>Towing &amp; Recovery</h4>
      <p>Towing and recovery expenses after an accident covered up to Kshs. 50,000 (Sanlam), Kshs. 75,000 (GA) or Kshs. 50,000 (Definite).</p>
    </div>
    <div class="benefit-card">
      <div class="benefit-icon">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
      </div>
      <h4>Medical Expenses</h4>
      <p>Emergency medical cover for occupants up to Kshs. 50,000 (Sanlam &amp; GA) or Kshs. 30,000 (Definite).</p>
    </div>
    <div class="benefit-card">
      <div class="benefit-icon">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      </div>
      <h4>Authorized Repair</h4>
      <p>Repair authority cover up to Kshs. 50,000 (Sanlam &amp; Definite) or Kshs. 100,000 (GA).</p>
    </div>
    <div class="benefit-card">
      <div class="benefit-icon">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      </div>
      <h4>PLL (Passenger Legal Liability)</h4>
      <p>Passenger legal liability calculated at Kshs. 500 per passenger seat across all PSV insurers.</p>
    </div>
  </div>
</section>

<section class="page-section page-section-alt">
  <div class="section-label" style="text-align:center">Key Rates</div>
  <h2 class="section-title">PSV Premium Rates at a Glance</h2>
  <p class="section-sub">Understanding the key rates that determine your PSV comprehensive motor vehicle premium.</p>
  @php
      // Logos come from the same $companyData the page already builds from the
      // admin-managed Company records (see the company-card grid below) — so a
      // logo change in the admin panel is reflected here automatically, rather
      // than a hardcoded asset path per insurer.
      $psvRateLogo = fn($needle) => collect($companyData)->first(fn($cd) => str_contains(strtolower($cd['name']), strtolower($needle)))['logo'] ?? null;
  @endphp
  <div class="rate-cards-grid">
    <div class="rate-card">
      @if($logo = $psvRateLogo('sanlam'))
        <img src="{{ $logo }}" alt="Sanlam Allianz" class="rate-card-logo" onerror="this.style.display='none'">
      @endif
      <div class="rate-label">Premium Rate (Sanlam)</div>
      <div class="rate-value">6.5%</div>
      <div class="rate-desc">of vehicle value, min premium Kshs. 75,000, inclusive of PVT. Includes Excess Protector.</div>
    </div>
    <div class="rate-card">
      @if($logo = $psvRateLogo('ga '))
        <img src="{{ $logo }}" alt="GA Insurance" class="rate-card-logo" onerror="this.style.display='none'">
      @endif
      <div class="rate-label">Premium Rate (GA)</div>
      <div class="rate-value">7.5%</div>
      <div class="rate-desc">of vehicle value, min premium Kshs. 35,000 basic. PVT at 0.5% min Kshs. 5,000.</div>
    </div>
    <div class="rate-card">
      @if($logo = $psvRateLogo('definite'))
        <img src="{{ $logo }}" alt="Definite Assurance" class="rate-card-logo" onerror="this.style.display='none'">
      @endif
      <div class="rate-label">Premium Rate (Definite)</div>
      <div class="rate-value">5.5%</div>
      <div class="rate-desc">of vehicle value, min premium Kshs. 37,500. PVT at 0.45% min Kshs. 3,500.</div>
    </div>
    <div class="rate-card">
      <div class="rate-label">PLL Per Passenger</div>
      <div class="rate-value">Kshs. 500</div>
      <div class="rate-desc">Passenger Legal Liability per passenger seat, charged across all PSV insurers.</div>
    </div>
  </div>
</section>

<section class="page-section">
  <div class="section-label" style="text-align:center">Our Insurers</div>
  <h2 class="section-title">Compare PSV Insurers</h2>
  <p class="section-sub">Choose from Kenya's leading PSV insurance companies. Compare their rates and benefits side by side.</p>
  <div class="company-compare">
    @foreach($companyData as $cd)
    <div class="company-card" style="border-top:4px solid {{ $cd['color'] }}">
      @if($cd['logo'])
      <img src="{{ $cd['logo'] }}" alt="{{ $cd['name'] }}" class="cc-logo" onerror="this.style.display='none'">
      @endif
      <h4>{{ $cd['name'] }}</h4>
      <div class="cc-rate">{{ $cd['rate_display'] }}</div>
      <div class="cc-label">PSV Premium Rate</div>
      <ul class="cc-features">
        <li>Comprehensive PSV cover</li>
        <li>Passenger liability included</li>
        <li>PLL charged per passenger</li>
        <li>Towing &amp; medical cover</li>
        <li>Third party liability</li>
      </ul>
      <a href="javascript:void(0)" onclick="showPsvQuoteForm()" class="btn-cc">Get Quote →</a>
    </div>
    @endforeach
  </div>
</section>

<!-- ── PSV QUOTE FORM ── -->
<section class="section" style="background:#F9F9FF;display:none" id="quote-form-section-psv">
  <div class="form-container">
   <div class="section-head">
    <button type="button" class="quote-form-back" onclick="closeQuoteFlow('psv')">← Back</button>
     <div class="section-title" style="text-align: center;">Get Your PSV Insurance Quote</div>
      <div class="section-sub" style="text-align: center;">Complete the form below in three easy steps to receive your personalised PSV quotation.</div>
  </div>

    <input type="hidden" id="f-vehicle-type-psv" value="psv">

    <!-- Step indicators -->
    <div class="form-steps">
      <div class="form-step active" id="step-tab-1-psv" onclick="goStep('psv',1)">
        <div class="step-num">Step 1</div>
        <div class="step-name">Personal Details</div>
      </div>
      <div class="form-step" id="step-tab-2-psv" onclick="goStep('psv',2)">
        <div class="step-num">Step 2</div>
        <div class="step-name">Vehicle Details</div>
      </div>
      <div class="form-step" id="step-tab-3-psv" onclick="goStep('psv',3)">
        <div class="step-num">Step 3</div>
        <div class="step-name">Quote Generation</div>
      </div>
    </div>

    <!-- Step 1: Personal Details -->
    <div class="form-panel active" id="panel-1-psv">
      <div class="form-grid three">
        <div class="form-group">
          <label>Salutation <span class="req">*</span></label>
          <select id="f-salutation-psv">
            <option value="">Select...</option>
            <option>Mr.</option><option>Mrs.</option><option>Miss</option><option>Dr.</option><option>Prof.</option>
          </select>
        </div>
        <div class="form-group">
          <label>First Name <span class="req">*</span></label>
          <input type="text" id="f-first-psv" placeholder="e.g. John">
        </div>
        <div class="form-group">
          <label>Middle Name</label>
          <input type="text" id="f-middle-psv" placeholder="Optional">
        </div>
        <div class="form-group">
          <label>Last Name <span class="req">*</span></label>
          <input type="text" id="f-last-psv" placeholder="e.g. Doe">
        </div>
        <div class="form-group">
          <label>Phone Number <span class="req">*</span></label>
          <input type="tel" id="f-phone-psv" placeholder="07 XX XXX XXX">
        </div>
        <div class="form-group">
          <label>Email Address <span class="req">*</span></label>
          <input type="email" id="f-email-psv" placeholder="email@example.com">
        </div>
      </div>
      <div class="btn-group">
        <button class="btn btn-primary" onclick="validateStep1AndProceed('psv', function(){ goStep('psv',2) })">Continue to Vehicle Details →</button>
      </div>
    </div>

    <!-- Step 2: Vehicle Details -->
    <div class="form-panel" id="panel-2-psv">
      <div class="form-grid">
        <div class="form-group">
          <label>Registration Number <span class="req">*</span></label>
          <input type="text" id="f-reg-psv" placeholder="e.g. KDH 724V" oninput="validateReg('psv', this)">
          <div class="reg-error" id="f-reg-error-psv" style="color:var(--red);font-size:11px;display:none;margin-top:2px">Invalid Kenyan registration format (e.g. KDH 291H)</div>
        </div>
        <div class="form-group" id="f-pax-group-psv">
          <label>Number of Passengers (Pax) <span class="req">*</span></label>
          <input type="number" id="f-pax-psv" placeholder="e.g. 14" min="1" value="1">
          <div style="font-size:11px;color:var(--text-muted);margin-top:2px">Used to calculate Passenger Legal Liability (PLL)</div>
        </div>
        <div class="form-group">
          <label>Chassis / Frame Number</label>
          <input type="text" id="f-chassis-psv" placeholder="e.g. WVWZZZ1KZ9W123456">
        </div>
        <div class="form-group">
          <label>Engine No</label>
          <input type="text" id="f-engine-psv" placeholder="e.g. CBA1234567">
        </div>
        <div class="form-group">
          <label>Make of Vehicle <span class="req">*</span></label>
          <input type="text" id="f-make-psv" placeholder="e.g. Toyota, Nissan, Mazda">
        </div>
        <div class="form-group">
          <label>Model Name <span class="req">*</span></label>
          <input type="text" id="f-model-psv" placeholder="e.g. Hiace, Matatu, Coaster">
        </div>
        <div class="form-group">
          <label>Year of Manufacture <span class="req">*</span></label>
          <select id="f-year-psv">
            <option value="">Select year...</option>
          </select>
          <div class="value-error" id="f-year-error-psv" style="display:none;color:var(--red);font-size:11px;margin-top:4px"></div>
        </div>
        <div class="form-group">
          <label for="f-body-select-psv">Body Type <span class="req">*</span></label>
          <select id="f-body-select-psv" onchange="syncBodyType('psv')">
            <option value="">Select body type...</option>
            <option value="Saloon (sedan)">Saloon (sedan)</option>
            <option value="Hatchback">Hatchback</option>
            <option value="Station Wagon">Station Wagon</option>
            <option value="Other">Other</option>
          </select>
          <input type="hidden" id="f-body-psv">
          <input type="text" id="f-body-other-psv" oninput="syncBodyType('psv')" style="display:none;margin-top:8px" placeholder="Specify body type">
          <div class="value-error" id="f-body-error-psv" style="display:none">Please select a body type.</div>
        </div>
        <div class="form-group">
          <label for="f-client-type-psv">Client Type <span class="req">*</span></label>
          <select id="f-client-type-psv">
            <option value="individual">Individual</option>
            <option value="corporate">Corporate</option>
          </select>
        </div>
        <div class="form-group">
          <label for="f-cover-psv">Type of Cover <span class="req">*</span></label>
          <select id="f-cover-psv" onchange="applyCoverType('psv', this.value)">
            <option value="psv" selected>PSV</option>
            <option value="private">Private</option>
          </select>
        </div>
        <div class="form-group">
          <label>Value of Vehicle (KES) <span class="req">*</span></label>
          <input type="text" id="f-value-psv" placeholder="e.g. 800,000" autocomplete="off">
          <div class="value-error" id="f-value-error-psv" style="display:none"></div>
        </div>
      </div>
      <div class="btn-group">
        <button class="btn btn-secondary" onclick="goStep('psv',1)">← Back</button>
        <button class="btn btn-primary" onclick="validateStep2AndProceed('psv')">Continue to Quote Generation →</button>
      </div>
    </div>

    <!-- Step 3: Quote Generation -->
    <div class="form-panel" id="panel-3-psv">
      <div class="valuation-box">
        <h3 style="font-size:15px;font-weight:700;margin-bottom:4px;color:var(--text)">Premium Estimate</h3>
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px">Select an insurer card below to open its full quotation, or compare all side by side.</p>

        <div id="premium-preview-empty-psv" style="padding:20px;text-align:center;color:var(--text-muted);font-size:13px;border:1.5px dashed var(--border);border-radius:var(--radius)">
          ← Go back to Step 2 and enter the vehicle value to see premium estimates.
        </div>

        <div id="premium-preview-psv" style="display:none">
          <div style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:14px">Click a card to open the full quotation</div>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(160px,100%),1fr));gap:12px" id="premium-cards-grid-psv"></div>
        </div>
      </div>
      <div class="btn-group">
        <button class="btn btn-secondary" onclick="goStep('psv',2)">← Back to Vehicle Details</button>
      </div>
    </div>

  </div>
</section>

<section class="page-section page-section-alt">
  <div class="section-label" style="text-align:center">How It Works</div>
  <h2 class="section-title">Get Your PSV Motor Quote in 5 Simple Steps</h2>
  <p class="section-sub">Follow these steps to receive your comprehensive PSV motor vehicle quotation.</p>
  <div style="display:flex;align-items:flex-start;gap:0;margin-top:8px">
    <div class="steps-alt" style="flex:1">
      <div class="step-alt-card">
        <div class="step-alt-num">1</div>
        <h4>Enter Personal Details</h4>
        <p>Input your name, contact information and ID/KRA PIN for the PSV owner or operator.</p>
      </div>
      <div class="step-alt-card">
        <div class="step-alt-num">2</div>
        <h4>Add Vehicle Details</h4>
        <p>Provide the PSV's make, model, seating capacity, registration and vehicle value.</p>
      </div>
      <div class="step-alt-card">
        <div class="step-alt-num">3</div>
        <h4>Generate Quotation</h4>
        <p>Our system generates a comprehensive PSV cover quotation instantly.</p>
      </div>
      <div class="step-alt-card">
        <div class="step-alt-num">4</div>
        <h4>Compare Insurers</h4>
        <p>View and compare PSV premiums from all leading underwriters side by side.</p>
      </div>
      <div class="step-alt-card">
        <div class="step-alt-num">5</div>
        <h4>Download &amp; Proceed</h4>
        <p>Download your preferred PSV quotation and proceed to request for a sticker.</p>
      </div>
    </div>
  </div>
</section>

<section class="cta-section">
  <h2>Ready to Insure Your PSV?</h2>
  <p>Get your instant comprehensive PSV motor vehicle insurance quote today. It takes just a few minutes.</p>
  <a href="javascript:void(0)" onclick="showPsvQuoteForm()" class="btn-cta">
    Get Your PSV Quote
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"/></svg>
  </a>
</section>

<section class="page-section" style="max-width:900px">
  <div class="section-label" style="text-align:center">Contact Us</div>
  <h2 class="section-title">Have Questions About PSV Motor Cover?</h2>
  <p class="section-sub">Get in touch with our team for personalised assistance with your PSV motor insurance needs.</p>
  <div class="contact-grid">
    <div class="contact-info">
      <h3>Get In Touch</h3>
      <p>Our team is ready to help you with any questions about PSV motor vehicle comprehensive insurance. Reach out via phone, email, or visit our office.</p>
      <div class="ci-item">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
        <span>+254 (0) 20 123 4567</span>
      </div>
      <div class="ci-item">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
        <span>info@micglobalrisks.com</span>
      </div>
      <div class="ci-item">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
        <span>6th Floor, 9 West, Ring Road Parklands, Nairobi</span>
      </div>
    </div>
    <form class="contact-form" method="POST" action="#">
      @csrf
      <div class="form-group">
        <label>Your Name <span style="color:var(--red)">*</span></label>
        <input type="text" name="name" required placeholder="John Doe">
      </div>
      <div class="form-group">
        <label>Email Address <span style="color:var(--red)">*</span></label>
        <input type="email" name="email" required placeholder="john@example.com">
      </div>
      <div class="form-group">
        <label>Phone Number</label>
        <input type="tel" name="phone" placeholder="07XX XXX XXX">
      </div>
      <div class="form-group">
        <label>Subject <span style="color:var(--red)">*</span></label>
        <select name="subject" required>
          <option value="">Select...</option>
          <option>PSV Motor Insurance Quote</option>
          <option>Policy Inquiry</option>
          <option>Claims Assistance</option>
          <option>General Enquiry</option>
        </select>
      </div>
      <div class="form-group">
        <label>Message <span style="color:var(--red)">*</span></label>
        <textarea name="message" rows="4" required placeholder="How can we help you?"></textarea>
      </div>
      <button type="submit" class="btn-submit">Send Message →</button>
    </form>
  </div>
</section>

<x-public-footer/>
<script src="{{ asset('js/mic-toast.js') }}"></script>
<script src="{{ asset('js/home.js') }}"></script>
<script>
window.MIC_COMPANIES = @json($companyData);
window.MIC_VEHICLE_TYPE = 'psv';
(function() {
  var sel = document.getElementById('f-year-psv');
  if (sel) {
    for (var y = 2026; y >= 1990; y--) {
      var o = document.createElement('option');
      o.value = y; o.textContent = y; sel.appendChild(o);
    }
  }
})();

document.addEventListener('DOMContentLoaded', function() {
  if (typeof initValueInput === 'function') initValueInput('psv');
});

function showPsvQuoteForm() {
  var form = document.getElementById('quote-form-section-psv');
  if (form) {
    form.style.display = 'block';
    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    if (typeof goStep === 'function') goStep('psv', 1);
  }
}

function closeQuoteFlow(type) {
  var form = document.getElementById(type === 'psv' ? 'quote-form-section-psv' : 'quote-form-section-private');
  if (form) form.style.display = 'none';
}

function validateReg(type, input) {
  var pattern = /^[A-Za-z]{3}\s?\d{3}[A-Za-z]$/;
  var error = document.getElementById('f-reg-error-' + type);
  if (!pattern.test(input.value)) {
    if (error) error.style.display = 'block';
  } else {
    if (error) error.style.display = 'none';
  }
}

function toggleOtherColor(type, sel) {
  var other = document.getElementById('f-color-other-' + type);
  if (other) other.style.display = sel.value === 'Other' ? 'block' : 'none';
}
</script>
</body>
</html>
