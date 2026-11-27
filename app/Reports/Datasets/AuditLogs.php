<?php

namespace App\Reports\Datasets;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogs extends Dataset
{
    public function title(): string
    {
        return 'Audit Trail Report';
    }

    public function prefix(): string
    {
        return 'AUD';
    }

    public function authorize(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }

    public function columns(): array
    {
        return [['Date'], ['User'], ['Action'], ['Model'], ['Model ID', 'right'], ['Fields Changed'], ['IP Address']];
    }

    private function query(Request $request)
    {
        return AuditLog::query()
            ->when($request->action, fn ($q, $v) => $q->where('action', 'like', "%{$v}%"))
            ->when($request->model, fn ($q, $v) => $q->where('model', $v))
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
            $l->action,
            $l->model ?? '—',
            $l->model_id ?? '',
            collect(array_keys((array) ($l->new_values ?? [])))->take(8)->implode(', '),
            $l->ip_address ?? '',
        ])->all();

        return [$rows, $total];
    }

    public function kpis(Request $request, int $total): array
    {
        $q = $this->query($request);

        return [
            ['Entries', number_format($total)],
            ['Distinct Users', number_format((clone $q)->distinct()->count('user_id'))],
            ['Models Touched', number_format((clone $q)->distinct()->count('model'))],
        ];
    }

    public function filters(Request $request): array
    {
        return array_filter(['Action' => $request->action, 'Model' => $request->model] + $this->dateFilters($request));
    }
}
