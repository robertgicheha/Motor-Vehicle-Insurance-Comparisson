<?php

namespace App\Reports\Datasets;

use App\Models\ClaimEmailLog;
use App\Models\User;
use Illuminate\Http\Request;

class ClaimEmailLogs extends Dataset
{
    public function title(): string
    {
        return 'Claim Email Log Report';
    }

    public function prefix(): string
    {
        return 'CEL';
    }

    public function authorize(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }

    public function columns(): array
    {
        return [['Date'], ['Claim ID'], ['Type'], ['Subject'], ['Status'], ['Triggered By'], ['Error']];
    }

    private function query(Request $request)
    {
        return ClaimEmailLog::query()->when($request->status, fn ($q, $v) => $q->where('status', $v));
    }

    public function rows(Request $request, int $limit): array
    {
        $query = $this->query($request);
        $total = (clone $query)->count();

        $rows = $query->with(['claim:id,claim_number', 'triggeredBy:id,username'])->latest()->limit($limit)->get()->map(fn ($l) => [
            ($l->sent_at ?? $l->created_at)?->format('d M Y H:i'),
            $l->claim?->claim_number ?? '—',
            $l->type ?? '',
            $l->subject ?? '',
            ucfirst($l->status ?? ''),
            $l->triggeredBy?->username ?? 'System',
            $l->error_message ?? '',
        ])->all();

        return [$rows, $total];
    }

    public function kpis(Request $request, int $total): array
    {
        $q = $this->query($request);

        return [
            ['Emails', number_format($total)],
            ['Sent', number_format((clone $q)->where('status', 'sent')->count())],
            ['Failed', number_format((clone $q)->where('status', 'failed')->count())],
        ];
    }

    public function filters(Request $request): array
    {
        return array_filter(['Status' => $request->status]);
    }
}
