<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AuditLog;
use App\Models\ChangeRequest;
use App\Models\Claim;
use App\Models\Company;
use App\Models\Enquiry;
use App\Models\HealthCheck;
use App\Models\Quotation;
use App\Models\QuoteSession;
use App\Models\Sticker;
use App\Models\User;
use App\Notifications\StickerCompletedReminder;
use App\Services\WeatherService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    protected WeatherService $weatherService;

    public function __construct(WeatherService $weatherService)
    {
        $this->weatherService = $weatherService;
    }

    public function index()
    {
        $time = now();
        $hour = $time->hour;
        $greeting = match (true) {
            $hour < 12 => 'Good Morning',
            $hour < 17 => 'Good Afternoon',
            $hour < 21 => 'Good Evening',
            default => 'Good Night',
        };

        $data = [
            'greeting' => $greeting,
            'weather' => null,
            'time' => $time->format('h:i A'),
            'date' => $time->format('l, F j, Y'),
        ];

        $user = auth()->user();
        $enquiryQuery = Enquiry::query();
        if (! $user->hasAnyRole(['super-admin', 'admin'])) {
            $enquiryQuery->where(function ($query) use ($user) {
                $query->where('user_id', $user->id);
                if ($user->email) {
                    $query->orWhere('email', $user->email);
                }
            });
        }
        $data['dashboardEnquiryCount'] = (clone $enquiryQuery)->count();
        $data['dashboardEnquiryOpenCount'] = (clone $enquiryQuery)->where('status', '!=', 'resolved')->count();
        $data['dashboardEnquiries'] = (clone $enquiryQuery)
            ->with(['user', 'replies.user'])
            ->withCount('replies')
            ->latest()
            ->take(6)
            ->get();

        if ($user->hasRole('super-admin') || $user->hasRole('admin')) {
            return $this->adminDashboard($data);
        }

        return $this->userDashboard($data);
    }

    protected function adminDashboard(array $data)
    {
        $user = auth()->user();
        $isSuperAdmin = $user->hasRole('super-admin');

        $data['isSuperAdmin'] = $isSuperAdmin;

        $companyColors = ['#1756c8', '#7c3aed', '#0f7a65', '#d4860e', '#c0392b', '#1E40AF', '#F59E0B', '#10B981', '#8B5CF6', '#EF4444'];

        $companyColorMap = Company::active()->get()->mapWithKeys(function ($c) use ($companyColors) {
            $idx = abs(crc32($c->id)) % count($companyColors);

            return [$c->name => $companyColors[$idx]];
        });
        $data['companyColorMap'] = $companyColorMap;

        $activeCompanies = Company::active()->withCount('quotations')->with('rates')->get();
        $avgPremiumByCompany = Quotation::select('company_id', DB::raw('AVG(total_premium) as avg_premium'))
            ->groupBy('company_id')
            ->pluck('avg_premium', 'company_id');
        $activeCompanies->each(function ($c) use ($avgPremiumByCompany) {
            $rate = $c->rates->where('vehicle_type', 'private')->firstWhere('item_name', 'Premium Rate');
            $c->display_rate = $rate ? round((float) $rate->percentage, 2) : null;
            $c->avg_premium = round((float) ($avgPremiumByCompany[$c->id] ?? 0), 0);
        });
        $data['companies'] = $activeCompanies;
        $data['totalCompanies'] = $activeCompanies->count();
        $data['quotationsByCompany'] = $activeCompanies->pluck('quotations_count', 'name');

        $todayStart = today();
        $weekStart = now()->startOfWeek();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();
        $sixMonthsAgo = now()->subMonths(6)->startOfMonth();

        $quotationStats = Quotation::selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN DATE(created_at) = ? THEN 1 ELSE 0 END) as today_count,
            SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as week_count,
            SUM(CASE WHEN created_at >= ? AND created_at <= ? THEN 1 ELSE 0 END) as month_count,
            SUM(total_premium) as total_premium,
            SUM(CASE WHEN status = 'generated' THEN 1 ELSE 0 END) as generated_count,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count
        ", [$todayStart, $weekStart, $monthStart, $monthEnd])->first();

        $data['totalQuotations'] = $quotationStats->total;
        $data['todayQuotations'] = $quotationStats->today_count;
        $data['weekQuotations'] = $quotationStats->week_count;
        $data['monthQuotations'] = $quotationStats->month_count;
        $data['totalPremium'] = $quotationStats->total_premium ?? 0;
        $data['quotationPeriodCounts'] = [
            'today' => (int) $quotationStats->today_count,
            'week' => (int) $quotationStats->week_count,
            'month' => (int) $quotationStats->month_count,
            'six_months' => Quotation::where('created_at', '>=', now()->subMonths(6))->count(),
        ];

        $stickerBase = Sticker::query();
        $data['stickerPeriodCounts'] = [
            'today' => (clone $stickerBase)->whereDate('created_at', today())->count(),
            'week' => (clone $stickerBase)->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'month' => (clone $stickerBase)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'six_months' => (clone $stickerBase)->where('created_at', '>=', now()->subMonths(6))->count(),
        ];

        $claimBase = Claim::query();
        $data['totalClaims'] = (clone $claimBase)->count();
        $data['claimPeriodCounts'] = [
            'today' => (clone $claimBase)->whereDate('created_at', today())->count(),
            'week' => (clone $claimBase)->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'month' => (clone $claimBase)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'six_months' => (clone $claimBase)->where('created_at', '>=', now()->subMonths(6))->count(),
        ];

        $data['statusDistribution'] = Quotation::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $userStats = User::selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count,
            SUM(CASE WHEN last_online_at >= ? THEN 1 ELSE 0 END) as online_count
        ', [now()->subMinutes(5)])->first();

        $data['totalUsers'] = $userStats->total;
        $data['activeUsers'] = $userStats->active_count;
        $data['onlineUsers'] = $userStats->online_count;

        $data['totalStickersIssued'] = Sticker::count();
        $data['totalEmailsDispatched'] = Sticker::whereNotNull('email_sent_at')->count();
        $data['vehiclesInsured'] = Sticker::whereNotNull('quotation_id')->distinct('quotation_id')->count('quotation_id');

        $prevMonthStart = now()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = now()->subMonthNoOverflow()->endOfMonth();
        $prevWeekStart = now()->subWeek()->startOfWeek();
        $prevWeekEnd = now()->subWeek()->endOfWeek();

        $pctChange = fn ($current, $previous) => $previous > 0
            ? round((($current - $previous) / $previous) * 100, 1)
            : ($current > 0 ? 100.0 : 0.0);

        $data['trends'] = [
            'users' => $pctChange(
                User::where('created_at', '>=', $monthStart)->where('created_at', '<=', $monthEnd)->count(),
                User::whereBetween('created_at', [$prevMonthStart, $prevMonthEnd])->count()
            ),
            'companies' => $pctChange(
                Company::where('created_at', '>=', $weekStart)->count(),
                Company::whereBetween('created_at', [$prevWeekStart, $prevWeekEnd])->count()
            ),
            'quotations' => $pctChange(
                $quotationStats->month_count,
                Quotation::whereBetween('created_at', [$prevMonthStart, $prevMonthEnd])->count()
            ),
            'premium' => $pctChange(
                Quotation::where('created_at', '>=', $monthStart)->where('created_at', '<=', $monthEnd)->sum('total_premium'),
                Quotation::whereBetween('created_at', [$prevMonthStart, $prevMonthEnd])->sum('total_premium')
            ),
        ];

        $data['recentQuotations'] = Quotation::with(['user:id,username', 'company:id,name'])
            ->latest()
            ->take(10)
            ->get();

        // Grouped in PHP (not via a driver-specific SQL date function like
        // strftime/DATE_FORMAT) so this never breaks depending on which
        // database driver is actually active.
        $data['monthlyQuotations'] = Quotation::where('created_at', '>=', $sixMonthsAgo)
            ->pluck('created_at')
            ->countBy(fn ($createdAt) => $createdAt->format('Y-m'))
            ->sortKeys()
            ->map(fn ($total, $month) => (object) ['month' => $month, 'total' => $total])
            ->values();

        $data['quotationDates'] = Quotation::with(['user:id,username', 'company:id,name'])
            ->latest()
            ->take(100)
            ->get()
            ->groupBy(fn ($q) => $q->created_at->format('Y-m-d'))
            ->map(fn ($items, $date) => [
                'date' => $date,
                'count' => $items->count(),
                'items' => $items->map(fn ($q) => [
                    'id' => $q->id,
                    'quotation_number' => $q->quotation_number,
                    'user_name' => $q->user?->username ?? '—',
                    'car' => $q->car_make.' '.$q->car_model,
                    'premium' => $q->total_premium,
                    'company' => $q->company->name ?? 'Unknown',
                    'company_color' => $companyColorMap[$q->company->name] ?? '#1756c8',
                ]),
            ]);

        // Grouped in PHP (not via a driver-specific SQL date function like
        // strftime/DATE_FORMAT) so this never breaks depending on which
        // database driver is actually active.
        $data['premiumTrend'] = Quotation::where('created_at', '>=', $sixMonthsAgo)
            ->get(['created_at', 'total_premium'])
            ->groupBy(fn ($q) => $q->created_at->format('Y-m'))
            ->map(fn ($items, $sortKey) => (object) [
                'sort_key' => $sortKey,
                'month' => $items->first()->created_at->format('M Y'),
                'avg_premium' => round($items->avg('total_premium')),
            ])
            ->sortBy('sort_key')
            ->values();

        $data['allActivities'] = ActivityLog::with('user:id,username,avatar')->latest()->take(10)->get();
        $data['myActivities'] = ActivityLog::where('user_id', $user->id)->latest()->take(10)->get();

        $data['unreadNotifications'] = $user->unreadNotifications()->latest()->take(5)->get();
        $data['unreadCount'] = $user->unreadNotifications()->count();

        $data['stickerNumberReminders'] = $user->unreadNotifications()
            ->where('type', StickerCompletedReminder::class)
            ->latest()
            ->take(5)
            ->get();

        $data['recentAlerts'] = AuditLog::with('user:id,username')->latest()->take(5)->get();

        $data['abandonedQuoteSessions'] = QuoteSession::with('user:id,username')
            ->where('status', 'started')
            ->where('started_at', '<', now()->subMinutes(30))
            ->latest('started_at')
            ->take(10)
            ->get();

        $data['abandonedQuoteCount'] = QuoteSession::where('status', 'started')
            ->where('started_at', '<', now()->subMinutes(30))
            ->count();

        $data['healthChecks'] = HealthCheck::latestByType()
            ->latest('checked_at')
            ->take(10)
            ->get();

        if ($isSuperAdmin) {
            $data['pendingChangeRequests'] = ChangeRequest::with('user:id,username')
                ->pending()
                ->latest()
                ->take(10)
                ->get();
            $data['pendingChangeCount'] = ChangeRequest::pending()->count();
        } else {
            $data['pendingChangeRequests'] = ChangeRequest::with('user:id,username')
                ->forUser($user->id)
                ->latest()
                ->take(5)
                ->get();
            $data['pendingChangeCount'] = ChangeRequest::forUser($user->id)->pending()->count();
        }

        $data['totalClaims'] = Claim::count();
        $data['totalStickers'] = Sticker::count();
        $data['recentUsers'] = User::latest()->take(5)->get();
        $data['recentClaims'] = Claim::latest()->take(5)->get();

        // Platform-wide equivalents of the user-dashboard metrics this view
        // mirrors, plus this admin's own personal activity/claims.
        $data['weeklyQuotations'] = $data['weekQuotations'];
        $data['stickersCount'] = $data['totalStickersIssued'];
        $data['recentActivities'] = $data['myActivities'];
        $data['recentNotifications'] = $data['unreadNotifications'];

        $filledFields = collect([$user->username, $user->branch, $user->avatar])->filter(fn ($v) => ! is_null($v) && $v !== '')->count();
        $data['profileCompletion'] = round(($filledFields / 3) * 100);

        $adminClaimQuery = fn ($q) => $q->where('user_id', $user->id)->orWhere('on_behalf_of_user_id', $user->id);
        $data['myClaimsCount'] = Claim::where($adminClaimQuery)->count();
        $data['recentMyClaims'] = Claim::with(['user:id,username', 'onBehalfOfUser:id,username'])
            ->where($adminClaimQuery)
            ->latest()
            ->take(4)
            ->get();

        $data['quotationStatusBreakdown'] = $data['statusDistribution'];
        $data['companyQuotationCounts'] = $data['quotationsByCompany'];
        $data['quotationsByMonth'] = $data['monthlyQuotations']
            ->mapWithKeys(fn ($m) => [
                Carbon::createFromFormat('Y-m', $m->month)->format('M Y') => $m->total,
            ]);

        $companyPremiumSums = Quotation::select('company_id', DB::raw('SUM(total_premium) as total'))
            ->groupBy('company_id')
            ->pluck('total', 'company_id');
        $data['companyPremiumTotals'] = $activeCompanies
            ->filter(fn ($c) => $c->quotations_count > 0)
            ->mapWithKeys(fn ($c) => [$c->name => (float) ($companyPremiumSums[$c->id] ?? 0)]);

        $totalPlatformQuotations = $data['totalQuotations'];
        $data['companyComparison'] = $activeCompanies
            ->filter(fn ($c) => $c->quotations_count > 0)
            ->map(fn ($c) => [
                'company' => $c->name,
                'total_quotations' => $c->quotations_count,
                'total_premium' => (float) ($companyPremiumSums[$c->id] ?? 0),
                'avg_premium' => $c->quotations_count > 0
                    ? ($companyPremiumSums[$c->id] ?? 0) / $c->quotations_count
                    : 0,
                'market_share' => $totalPlatformQuotations > 0
                    ? ($c->quotations_count / $totalPlatformQuotations) * 100
                    : 0,
            ])
            ->sortByDesc('total_quotations')
            ->values()
            ->all();

        $data = array_merge($data, $this->quoteData());

        return view($isSuperAdmin ? 'admin.dashboard.super-admin' : 'admin.dashboard.admin', $data);
    }

    protected function quoteData(): array
    {
        $companyColors = ['#1756c8', '#7c3aed', '#0f7a65', '#d4860e', '#c0392b', '#1E40AF', '#F59E0B', '#10B981', '#8B5CF6', '#EF4444'];

        $prepareCompanyData = function ($companiesForType, $vehicleType) use ($companyColors) {
            return $companiesForType->values()->map(function ($c, $i) use ($companyColors, $vehicleType) {
                $rate = $c->rates->where('vehicle_type', $vehicleType)->firstWhere('item_name', 'Premium Rate');
                $pvtRate = $c->rates->where('vehicle_type', $vehicleType)->firstWhere('item_name', 'PVT Rate');
                $pllRate = $c->rates->where('vehicle_type', $vehicleType)->firstWhere('item_name', 'PLL Per Person');
                $rateAbove = $c->rates->where('vehicle_type', $vehicleType)->firstWhere('item_name', 'Premium Rate Above 2.5M');
                $maxAgeRate = $c->rates->where('vehicle_type', $vehicleType)->firstWhere('item_name', 'Max Age New Business');
                $excessProtectorRate = $c->rates->where('vehicle_type', $vehicleType)->firstWhere('item_name', 'Excess Protector');
                $geoAreaRate = $c->rates->where('vehicle_type', $vehicleType)->firstWhere('item_name', 'Geographical Area');
                $minSumInsuredRate = $c->rates->where('vehicle_type', $vehicleType)->firstWhere('item_name', 'Minimum Sum Insured');
                $minSumInsured = $vehicleType === 'psv' ? (float) $c->min_sum_insured_psv : (float) $c->min_sum_insured_private;

                return [
                    'slug' => $c->slug,
                    'name' => $c->name,
                    'logo' => $c->logoUrl(),
                    'rate' => $rate ? (float) $rate->percentage / 100 : 0,
                    'taxRate' => 0,
                    'minPremium' => $rate ? (float) $rate->min_premium : 0,
                    'isPvtInclusive' => $rate ? (bool) $rate->is_pvt_inclusive : false,
                    'pvtRate' => $pvtRate ? (float) $pvtRate->percentage / 100 : 0,
                    'pvtMinValue' => $pvtRate ? (float) $pvtRate->min_value : 0,
                    'pllPerPerson' => $pllRate ? (float) $pllRate->value : 0,
                    'rateAbove2_5M' => $rateAbove ? (float) $rateAbove->percentage / 100 : 0,
                    'minPremiumAbove2_5M' => $rateAbove ? (float) $rateAbove->min_premium : 0,
                    'maxAge' => $maxAgeRate ? (int) $maxAgeRate->value : 99,
                    'minSumInsured' => $minSumInsured,
                    'minSumInsuredText' => $minSumInsured ? 'KES '.number_format($minSumInsured, 0) : ($minSumInsuredRate?->notes ?? '—'),
                    'maxAgeText' => $maxAgeRate ? $maxAgeRate->value.' years' : '—',
                    'excessProtector' => $excessProtectorRate?->notes ?? null,
                    'geoArea' => $geoAreaRate?->notes ?? ($geoAreaRate?->value ? 'KES '.number_format($geoAreaRate->value, 0) : null),
                    'color' => $companyColors[$i % count($companyColors)],
                ];
            })->values();
        };

        $allActiveCompanies = Company::active()->with('rates')->get();
        $privateCompanies = $allActiveCompanies->filter(fn ($c) => in_array($c->company_type, ['private', 'both']));
        $psvCompanies = $allActiveCompanies->filter(fn ($c) => in_array($c->company_type, ['psv', 'both']));

        return [
            'quoteCompanies' => $allActiveCompanies,
            'quoteCompanyDataPrivate' => $prepareCompanyData($privateCompanies, 'private'),
            'quoteCompanyDataPsv' => $prepareCompanyData($psvCompanies, 'psv'),
            'quoteCompanyColors' => $companyColors,
        ];
    }

    protected function userDashboard(array $data)
    {
        $user = auth()->user();
        $userId = $user->id;

        $data['memberSince'] = $user->created_at->format('F Y');

        $companyColors = ['#1756c8', '#7c3aed', '#0f7a65', '#d4860e', '#c0392b', '#1E40AF', '#F59E0B', '#10B981', '#8B5CF6', '#EF4444'];
        $companyColorMap = Company::active()->get()->mapWithKeys(function ($c) use ($companyColors) {
            $idx = abs(crc32($c->id)) % count($companyColors);

            return [$c->name => $companyColors[$idx]];
        });
        $data['companyColorMap'] = $companyColorMap;

        $userQuotationIds = $user->quotations()->pluck('id');

        $stickerQuery = Sticker::whereIn('quotation_id', $userQuotationIds);
        $data['stickersCount'] = (clone $stickerQuery)->count();
        $data['stickerPeriodCounts'] = [
            'today' => (clone $stickerQuery)->whereDate('created_at', today())->count(),
            'week' => (clone $stickerQuery)->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'month' => (clone $stickerQuery)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'six_months' => (clone $stickerQuery)->where('created_at', '>=', now()->subMonths(6))->count(),
        ];

        $claimQuery = function ($q) use ($userId) {
            $q->where('user_id', $userId)->orWhere('on_behalf_of_user_id', $userId);
        };
        $claimQueryBuilder = Claim::where($claimQuery);
        $data['myClaimsCount'] = (clone $claimQueryBuilder)->count();
        $data['claimPeriodCounts'] = [
            'today' => (clone $claimQueryBuilder)->whereDate('created_at', today())->count(),
            'week' => (clone $claimQueryBuilder)->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'month' => (clone $claimQueryBuilder)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'six_months' => (clone $claimQueryBuilder)->where('created_at', '>=', now()->subMonths(6))->count(),
        ];
        $data['myOpenClaimsCount'] = Claim::where($claimQuery)
            ->whereIn('status', Claim::openStatuses())
            ->count();

        $data['recentMyClaims'] = Claim::with(['user:id,username', 'onBehalfOfUser:id,username'])
            ->where($claimQuery)
            ->latest()
            ->take(4)
            ->get();

        $filledFields = collect([$user->username, $user->branch, $user->avatar])->filter(fn ($v) => ! is_null($v) && $v !== '')->count();
        $data['profileCompletion'] = round(($filledFields / 3) * 100);

        $data['recentActivities'] = ActivityLog::where('user_id', $userId)->latest()->take(10)->get();

        $data['quotationDates'] = $user->quotations()
            ->with('company:id,name')
            ->select('quotation_number', 'car_make', 'car_model', 'total_premium', 'created_at', 'company_id')
            ->latest()
            ->take(50)
            ->get()
            ->groupBy(fn ($q) => $q->created_at->format('Y-m-d'))
            ->map(fn ($items, $date) => [
                'date' => $date,
                'count' => $items->count(),
                'items' => $items->map(fn ($q) => [
                    'id' => $q->id,
                    'quotation_number' => $q->quotation_number,
                    'car' => $q->car_make.' '.$q->car_model,
                    'premium' => $q->total_premium,
                    'company' => $q->company->name ?? 'Unknown',
                    'company_color' => $companyColorMap[$q->company->name] ?? '#1756c8',
                ]),
            ]);

        $companyUserStats = Company::active()
            ->withCount(['quotations as user_quotations_count' => fn ($q) => $q->where('user_id', $userId)])
            ->withSum(['quotations as user_premium_sum' => fn ($q) => $q->where('user_id', $userId)], 'total_premium')
            ->get();

        $data['quotationsByCompany'] = $companyUserStats->pluck('user_quotations_count', 'name');

        // Grouped in PHP (not via a driver-specific SQL date function like
        // strftime/DATE_FORMAT) so this never breaks depending on which
        // database driver is actually active.
        $data['monthlyQuotations'] = $user->quotations()
            ->where('created_at', '>=', now()->subMonths(6))
            ->pluck('created_at')
            ->countBy(fn ($createdAt) => $createdAt->format('Y-m'))
            ->sortKeys()
            ->map(fn ($total, $month) => (object) ['month' => $month, 'total' => $total])
            ->values();

        $data['weeklyQuotations'] = $user->quotations()
            ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
            ->count();

        $data['monthQuotations'] = $user->quotations()
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $data['recentQuotations'] = $user->quotations()->with('company:id,name')->latest()->take(5)->get();
        $data['totalQuotations'] = $userQuotationIds->count();
        $data['todayQuotations'] = $user->quotations()->whereDate('created_at', today())->count();
        $data['quotationPeriodCounts'] = [
            'today' => $data['todayQuotations'],
            'week' => $data['weeklyQuotations'],
            'month' => $data['monthQuotations'],
            'six_months' => $user->quotations()->where('created_at', '>=', now()->subMonths(6))->count(),
        ];
        $data['companies'] = Company::active()->get();
        $data['recentQuotation'] = $user->quotations()->latest()->first();
        $data['recentNotifications'] = $user->unreadNotifications()->latest()->take(5)->get();
        $data['unreadCount'] = $user->unreadNotifications()->count();

        $data = array_merge($data, $this->quoteData());

        $data['quotationStatusBreakdown'] = $user->quotations()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $data['companyQuotationCounts'] = $data['quotationsByCompany'];
        $data['quotationsByMonth'] = $data['monthlyQuotations']
            ->mapWithKeys(fn ($m) => [
                Carbon::createFromFormat('Y-m', $m->month)->format('M Y') => $m->total,
            ]);

        $companyStats = $companyUserStats->filter(fn ($c) => $c->user_quotations_count > 0);
        $data['companyPremiumTotals'] = $companyStats
            ->mapWithKeys(fn ($c) => [$c->name => (float) ($c->user_premium_sum ?? 0)]);
        $totalUserQuotations = $data['totalQuotations'];
        $data['companyComparison'] = $companyStats
            ->map(fn ($c) => [
                'company' => $c->name,
                'total_quotations' => $c->user_quotations_count,
                'total_premium' => (float) ($c->user_premium_sum ?? 0),
                'avg_premium' => $c->user_quotations_count > 0
                    ? ($c->user_premium_sum ?? 0) / $c->user_quotations_count
                    : 0,
                'market_share' => $totalUserQuotations > 0
                    ? ($c->user_quotations_count / $totalUserQuotations) * 100
                    : 0,
            ])
            ->sortByDesc('total_quotations')
            ->values()
            ->all();

        return view('user.dashboard', $data);
    }

    /**
     * Live count of sticker-completion reminders for the current user, polled
     * by the dashboard banner so it disappears as soon as the sticker has been
     * updated elsewhere (e.g. by another admin or from Update Stickers).
     */
    public function stickerReminders()
    {
        return response()->json([
            'count' => auth()->user()->unreadNotifications()
                ->where('type', StickerCompletedReminder::class)
                ->count(),
        ]);
    }

    /**
     * Running-cover lookup for the dashboard widget. Reads the issued sticker
     * (the certificate record) for the vehicle and compares the cover dates
     * with today. Non-admins only see covers issued on their own quotations.
     */
    public function coverStatus(Request $request)
    {
        $request->validate([
            'registration_number' => 'required|string|max:50',
        ]);

        $user = auth()->user();
        $isAdmin = $user->hasRole('super-admin') || $user->hasRole('admin');
        $registration = strtoupper(trim($request->registration_number));

        $query = Sticker::with('company')
            ->whereRaw('UPPER(vehicle_registration) = ?', [$registration])
            ->whereNotNull('cover_end_date')
            ->orderByDesc('cover_end_date');

        if (! $isAdmin) {
            $query->whereIn('quotation_id', Quotation::where('user_id', $user->id)->select('id'));
        }

        $sticker = $query->first();

        if (! $sticker) {
            return response()->json([
                'found' => false,
                'covered' => false,
                'status' => 'none',
                'registration_number' => $registration,
                'status_label' => 'No insurance cover found on record for this vehicle.',
            ]);
        }

        $today = today();
        $start = $sticker->cover_start_date;
        $end = $sticker->cover_end_date;

        $status = match (true) {
            $start && $start->gt($today) => 'upcoming',
            $end->lt($today) => 'expired',
            default => 'genuine',
        };

        return response()->json([
            'found' => true,
            'covered' => $status === 'genuine',
            'status' => $status,
            'status_label' => match ($status) {
                'upcoming' => 'Cover starts on '.$start?->format('d M Y'),
                'expired' => 'Cover expired on '.$end->format('d M Y'),
                default => 'Cover is running',
            },
            'registration_number' => $sticker->vehicle_registration,
            'company' => $sticker->company?->name,
            'cover_type' => $sticker->cover_type,
            'cover_start_date' => $start?->format('d M Y'),
            'cover_end_date' => $end->format('d M Y'),
            'days_remaining' => $status === 'expired' ? 0 : (int) $today->diffInDays($end),
            'sticker_number' => $sticker->underwriter_sticker_no ?: $sticker->sticker_number,
        ]);
    }

    public function weatherJson(Request $request)
    {
        $lat = $request->query('lat');
        $lon = $request->query('lon');

        if ($lat && $lon) {
            $weather = $this->weatherService->getWeatherByCoords($lat, $lon);

            if ($weather && ! empty($weather['city'])) {
                session(['weather_city' => $weather['city']]);
            }
        } else {
            $weather = $this->weatherService->getWeatherByIp();
        }

        return response()->json($weather);
    }

    public function activityFeed(Request $request)
    {
        $scope = $request->query('scope', 'system');
        $user = auth()->user();
        $isAdmin = $user->hasRole('super-admin') || $user->hasRole('admin');

        // Only admins may see system-wide activity across all users — anyone
        // else is silently limited to their own, regardless of what they ask for.
        if (! $isAdmin) {
            $scope = 'mine';
        }

        $query = ActivityLog::query();

        if ($scope === 'mine') {
            $query->where('user_id', $user->id);
        }

        $activities = $query->latest()->take(10)->get()->map(function ($a) {
            $descLower = strtolower($a->description ?? $a->action);
            $dotColor = str_contains($descLower, 'quotation') ? '#1756c8'
                : (str_contains($descLower, 'sticker') ? '#0f7a65'
                : (str_contains($descLower, 'user') ? '#7c3aed'
                : (str_contains($descLower, 'claim') ? '#d4860e'
                : '#c0392b')));

            return [
                'text' => $a->description ?? $a->action,
                'time' => $a->created_at->diffForHumans(),
                'user' => $a->user_name ?? 'System',
                'dot_color' => $dotColor,
            ];
        });

        return response()->json(['activities' => $activities]);
    }
}
