<?php

namespace App\Reports\Datasets;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogs extends Dataset
{
    public function title(): string
    {
        return 'Activity Log Report';
    }

    public function prefix(): string
    {
        return 'ACT';
    }

    public function authorize(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }

    public function columns(): array
    {
        return [['Date'], ['User'], ['Level'], ['Action'], ['Description'], ['IP Address']];
    }

    private function query(Request $request)
    {
        return ActivityLog::query()
            ->when($request->action, fn ($q, $v) => $q->where('action', 'like', "%{$v}%"))
            ->when($request->level, fn ($q, $v) => $q->where('level', $v))
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->date_from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->date_to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v));
    }

    public function rows(Request $request, int $limit): array
    {
        $query = $this->query($request);
        $total = (clone $query)->count();

        $rows = $query->with('user:id,username')->latest()->limit($limit)->get()->map(fn ($l) => [
            $l->created_at?->format('d M Y H:i:s'),
            $l->user_name ?? $l->user?->username ?? 'System',
            ucfirst($l->level ?? 'info'),
            $l->action,
            $l->description ?? '',
            $l->ip_address ?? '',
        ])->all();

        return [$rows, $total];
    }

    public function kpis(Request $request, int $total): array
    {
        $q = $this->query($request);

        return [
            ['Entries', number_format($total)],
            ['Info', number_format((clone $q)->where('level', 'info')->count())],
            ['Warnings', number_format((clone $q)->where('level', 'warning')->count())],
            ['Errors', number_format((clone $q)->where('level', 'error')->count())],
        ];
    }

    public function filters(Request $request): array
    {
        return array_filter(['Action' => $request->action, 'Level' => $request->level] + $this->dateFilters($request));
    }
}
