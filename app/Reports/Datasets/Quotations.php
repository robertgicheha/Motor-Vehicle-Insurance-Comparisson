<?php

namespace App\Reports\Datasets;

use App\Models\Quotation;
use App\Models\User;
use Illuminate\Http\Request;

class Quotations extends Dataset
{
    public function title(): string
    {
        return 'Quotations Report';
    }

    public function prefix(): string
    {
        return 'QUO';
    }

    public function authorize(User $user): bool
    {
        return true;
    }

    public function columns(): array
    {
        return [
            ['Quotation #'], ['Username'], ['Underwriter'], ['Registration'], ['Chassis No'], ['Vehicle'],
            ['Valuation (KES)', 'right', 'money'], ['Total Premium (KES)', 'right', 'money'], ['Status'], ['Date'],
        ];
    }

    /** Same visibility rules as the quotations list page. */
    private function query(Request $request)
    {
        $user = $request->user();

        return Quotation::query()
            ->when(! $user->hasRole('super-admin'), function ($q) use ($user) {
                if ($user->hasRole('admin')) {
                    $q->where(fn ($s) => $s->where('user_id', $user->id)->orWhereHas('user', fn ($u) => $u->role('user')));
                } else {
                    $q->where('user_id', $user->id);
                }
            })
            ->when($request->company_id, fn ($q, $v) => $q->where('company_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->date_from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->date_to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v));
    }

    public function rows(Request $request, int $limit): array
    {
        $query = $this->query($request);
        $total = (clone $query)->count();

        $rows = $query->with(['user:id,username', 'company:id,name', 'stickers:id,quotation_id,chassis_number'])->latest()->limit($limit)->get()->map(fn ($q) => [
            $q->quotation_number,
            $q->user?->username ?? 'N/A',
            $q->company?->name ?? 'N/A',
            $q->car_registration ?? '�?"',
            $q->resolved_chassis_number ?: '�?"',
            trim("{$q->car_make} {$q->car_model} ({$q->car_year})"),
            (float) $q->car_valuation,
            (float) $q->total_premium,
            ucfirst((string) $q->status),
            $q->created_at?->format('d M Y'),
        ])->all();

        return [$rows, $total];
    }

    public function kpis(Request $request, int $total): array
    {
        $q = $this->query($request);

        return [
            ['Quotations', number_format($total)],
            ['Total Premium (KES)', number_format((float) (clone $q)->sum('total_premium'), 2)],
            ['Avg Premium (KES)', number_format((float) (clone $q)->avg('total_premium'), 2)],
        ];
    }

    public function filters(Request $request): array
    {
        return array_filter(['Status' => $request->status] + $this->dateFilters($request));
    }
}
