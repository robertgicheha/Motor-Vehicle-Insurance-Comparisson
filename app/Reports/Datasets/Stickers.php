<?php

namespace App\Reports\Datasets;

use App\Models\Sticker;
use App\Models\User;
use Illuminate\Http\Request;

class Stickers extends Dataset
{
    public function title(): string
    {
        return 'Certificates Report';
    }

    public function prefix(): string
    {
        return 'CRT';
    }

    public function authorize(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }

    public function columns(): array
    {
        return [
            ['Sticker #'], ['Underwriter Ref'], ['Underwriter'], ['Registration'], ['Chassis No'], ['Vehicle'],
            ['Cover Start'], ['Cover End'], ['Premium (KES)', 'right', 'money'], ['Status'], ['Issued'],
        ];
    }

    /** Same filters as the sticker tracker page. */
    private function query(Request $request)
    {
        return Sticker::query()
            ->when($request->get('view') === 'mine', fn ($q) => $q->where('issued_by', $request->user()->id))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->company_id, fn ($q, $v) => $q->where('company_id', $v))
            ->when($request->date_from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->date_to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when(trim((string) $request->search), function ($q, $s) {
                $q->where(fn ($w) => $w->where('sticker_number', 'like', "%{$s}%")
                    ->orWhere('underwriter_sticker_no', 'like', "%{$s}%")
                    ->orWhereLikeCI('chassis_number', $s)
                    ->orWhereLikeCI('engine_number', $s)
                    ->orWhereLikeCI('vehicle_registration', $s));
            });
    }

    public function rows(Request $request, int $limit): array
    {
        $query = $this->query($request);
        $total = (clone $query)->count();

        $rows = $query->with('company:id,name')->latest()->limit($limit)->get()->map(fn ($s) => [
            $s->sticker_number,
            $s->underwriter_sticker_no ?? '—',
            $s->company?->name ?? 'N/A',
            $s->vehicle_registration ?? '—',
            $s->chassis_number ?? '—',
            trim("{$s->car_make} {$s->car_model} ({$s->car_year})"),
            $s->cover_start_date?->format('d M Y') ?? '—',
            $s->cover_end_date?->format('d M Y') ?? '—',
            (float) $s->premium,
            $s->display_status,
            $s->created_at?->format('d M Y'),
        ])->all();

        return [$rows, $total];
    }

    public function kpis(Request $request, int $total): array
    {
        $q = $this->query($request);

        return [
            ['Certificates', number_format($total)],
            ['Total Premium (KES)', number_format((float) (clone $q)->sum('premium'), 2)],
            ['Completed', number_format((clone $q)->where('status', 'completed')->count())],
            ['Pending / Issued', number_format((clone $q)->whereIn('status', ['pending', 'issued', 'processing'])->count())],
        ];
    }

    public function filters(Request $request): array
    {
        return array_filter(['Status' => $request->status, 'Search' => $request->search] + $this->dateFilters($request));
    }
}
