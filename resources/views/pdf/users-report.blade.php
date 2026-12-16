<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Users Performance Report</title>
    <style>
        @include('pdf.partials.report-styles')
        .badge { display: inline-block; padding: 1px 6px; border-radius: 8px; font-size: 7.5px; font-weight: 700; }
        .badge-on { background: #dcfce7; color: #15803d; }
        .badge-off { background: #fee2e2; color: #b91c1c; }
    </style>
</head>
<body>
    @include('pdf.partials.watermark')
    @include('pdf.partials.report-head', ['company' => $company ?? null])

    <div class="pdf-body">
        @php
            $s = $analytics['summary'];
            $__period = ($request->date_from ?: 'All time') . ' to ' . ($request->date_to ?: 'Present');
            $kpis = [
                ['Total Users', number_format($s['total_users'])],
                ['Active Accounts', number_format($s['active_users'])],
                ['With Activity', number_format($s['users_with_activity'])],
                ['Quotations', number_format($s['total_quotations'])],
                ['Certificates', number_format($s['total_stickers'])],
                ['Premium Generated (KES)', number_format($s['total_premium'], 2)],
                ['Conversion', number_format($s['conversion_rate'], 1) . '%'],
            ];
            $__kpiWidth = round(100 / count($kpis), 2);
        @endphp
        <div class="report-title">Users Performance Report</div>
        <p class="meta-line">
            Report Ref: MR-USR-{{ now()->format('Ymd-His') }}
            &nbsp;&middot;&nbsp; Period: {{ $__period }}
            &nbsp;&middot;&nbsp; Underwriter: {{ $company->name ?? 'All Underwriters' }}
            &nbsp;&middot;&nbsp; Generated: {{ now()->format('d F Y, h:i A') }} by {{ auth()->user()?->username ?? 'System' }}
        </p>

        <div class="section-title">Executive Summary</div>
        <table class="kpi-row">
            <tr>
                @foreach($kpis as [$label, $value])
                    <td class="kpi" style="width:{{ $__kpiWidth }}%">
                        <div class="kpi-label">{{ $label }}</div>
                        <div class="kpi-value">{{ $value }}</div>
                    </td>
                @endforeach
            </tr>
        </table>

        @if(!empty($analytics['insights']))
            <div class="section-title">Key Insights &amp; Observations</div>
            <ul class="insights">
                @foreach($analytics['insights'] as $insight)
                    <li>{{ $insight }}</li>
                @endforeach
            </ul>
        @endif

        <div class="section-title">Performance by Branch</div>
        <table>
            <thead>
                <tr>
                    <th>Branch</th>
                    <th style="text-align:right">Users</th>
                    <th style="text-align:right">Total Premium (KES)</th>
                    <th style="text-align:right">Avg per User (KES)</th>
                    <th style="text-align:right">Share</th>
                    <th style="width:120px">Distribution</th>
                </tr>
            </thead>
            <tbody>
                @forelse($analytics['byCompany'] as $name => $item)
                    <tr>
                        <td>{{ $name }}</td>
                        <td style="text-align:right">{{ $item['count'] }}</td>
                        <td style="text-align:right">{{ number_format($item['total_premium'], 2) }}</td>
                        <td style="text-align:right">{{ number_format($item['average_premium'], 2) }}</td>
                        <td style="text-align:right">{{ number_format($item['share'], 1) }}%</td>
                        <td style="padding:4px 8px"><div class="bar-track"><div class="bar-fill" style="width:{{ max(2, min(100, $item['share'])) }}%"></div></div></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted" style="text-align:center">No data</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="section-title">Monthly Activity Trend &amp; Forecast</div>
        <table>
            <thead>
                <tr>
                    <th>Month</th>
                    <th style="text-align:right">Volume</th>
                    <th style="text-align:right">Premium (KES)</th>
                    <th>Type</th>
                </tr>
            </thead>
            <tbody>
                @foreach($analytics['monthly']['labels'] as $i => $label)
                    <tr>
                        <td>{{ $label }}</td>
                        <td style="text-align:right">{{ $analytics['monthly']['counts'][$i] }}</td>
                        <td style="text-align:right">{{ number_format($analytics['monthly']['premiums'][$i], 2) }}</td>
                        <td class="muted">Actual</td>
                    </tr>
                @endforeach
                @foreach($analytics['forecast']['labels'] as $i => $label)
                    <tr style="background:#f8f9fb">
                        <td>{{ $label }}</td>
                        <td style="text-align:right">{{ number_format($analytics['forecast']['counts'][$i], 0) }}</td>
                        <td style="text-align:right">{{ number_format($analytics['forecast']['premiums'][$i], 2) }}</td>
                        <td style="color:#0066B3;font-weight:bold">Projected</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="page-break"></div>
        <div class="section-title">Detailed Report &mdash; {{ $users->count() }} Users</div>
        <table>
            <thead>
                <tr>
                    <th>Username</th><th>Branch</th><th>Role</th><th>Status</th>
                    <th style="text-align:right">Quotations</th><th style="text-align:right">Certificates</th>
                    <th style="text-align:right">Total Premium (KES)</th><th style="text-align:right">Conversion</th><th>Last Online</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    <tr>
                        <td class="mono">{{ $u['username'] }}</td>
                        <td>{{ $u['branch'] ?: '—' }}</td>
                        <td>{{ $u['roles'] ?: '—' }}</td>
                        <td><span class="badge {{ $u['is_active'] ? 'badge-on' : 'badge-off' }}">{{ $u['is_active'] ? 'Active' : 'Inactive' }}</span></td>
                        <td style="text-align:right">{{ $u['quotations_count'] }}</td>
                        <td style="text-align:right">{{ $u['stickers_count'] }}</td>
                        <td style="text-align:right;font-weight:bold">{{ number_format($u['total_premium'], 2) }}</td>
                        <td style="text-align:right">{{ number_format($u['conversion'], 1) }}%</td>
                        <td>{{ $u['last_online_at'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="muted" style="text-align:center">No users found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pdf-footer-text">
        KENYA | UGANDA | TANZANIA | This is a computer-generated report.<br>
        LOLC Microfinance Bank &middot; www.micglobalrisks.com
    </div>
</body>
</html>
