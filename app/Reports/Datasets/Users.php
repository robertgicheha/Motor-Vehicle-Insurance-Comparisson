<?php

namespace App\Reports\Datasets;

use App\Models\User;
use Illuminate\Http\Request;

class Users extends Dataset
{
    public function title(): string
    {
        return 'Users Report';
    }

    public function prefix(): string
    {
        return 'USR';
    }

    public function authorize(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }

    public function columns(): array
    {
        return [['Username'], ['Branch'], ['Role'], ['Status'], ['Last Online'], ['Created']];
    }

    /** Same visibility rules as the users list page. */
    private function query(Request $request)
    {
        $actor = $request->user();

        return User::query()
            ->when(! $actor->hasRole('super-admin'), fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', 'user')))
            ->when($request->search, fn ($q, $v) => $q->where('username', 'like', "%{$v}%"))
            ->when($request->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($request->online === 'yes', fn ($q) => $q->where('last_online_at', '>=', now()->subMinutes(5)));
    }

    public function rows(Request $request, int $limit): array
    {
        $query = $this->query($request);
        $total = (clone $query)->count();

        $rows = $query->with('roles:id,name')->orderBy('username')->limit($limit)->get()->map(fn ($u) => [
            $u->username,
            $u->branch ?? '',
            $u->roles->pluck('name')->implode(', '),
            $u->is_active ? 'Active' : 'Inactive',
            $u->last_online_at?->format('d M Y H:i') ?? '—',
            $u->created_at?->format('d M Y'),
        ])->all();

        return [$rows, $total];
    }

    public function kpis(Request $request, int $total): array
    {
        $q = $this->query($request);

        return [
            ['Users', number_format($total)],
            ['Active', number_format((clone $q)->where('is_active', true)->count())],
            ['Inactive', number_format((clone $q)->where('is_active', false)->count())],
        ];
    }

    public function filters(Request $request): array
    {
        return array_filter(['Search' => $request->search, 'Status' => $request->status, 'Online now' => $request->online]);
    }
}
