<?php

namespace App\Reports\Datasets;

use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;

class Underwriters extends Dataset
{
    public function title(): string
    {
        return 'Underwriters Report';
    }

    public function prefix(): string
    {
        return 'UND';
    }

    public function authorize(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }

    public function columns(): array
    {
        return [
            ['Underwriter'], ['Type'], ['Contact'], ['Underwriter Email'], ['Claims Email'],
            ['Quotations', 'right', 'int'], ['Certificates', 'right', 'int'], ['Status'],
        ];
    }

    public function rows(Request $request, int $limit): array
    {
        $query = Company::query()->withCount(['quotations', 'stickers']);
        $total = (clone $query)->count();

        $rows = $query->orderBy('name')->limit($limit)->get()->map(fn ($c) => [
            $c->name,
            strtoupper((string) $c->company_type),
            trim(($c->underwriter_name ?? '').' '.($c->underwriter_phone ?? '')),
            $c->underwriter_email ?? '',
            $c->claims_email ?? '',
            $c->quotations_count,
            $c->stickers_count,
            $c->is_active ? 'Active' : 'Inactive',
        ])->all();

        return [$rows, $total];
    }

    public function kpis(Request $request, int $total): array
    {
        return [
            ['Underwriters', number_format($total)],
            ['Active', number_format(Company::where('is_active', true)->count())],
        ];
    }
}
