<?php

namespace App\Reports\Datasets;

use App\Models\StickerEmailLog;
use App\Models\User;
use Illuminate\Http\Request;

class StickerEmailLogs extends Dataset
{
    public function title(): string
    {
        return 'Sticker Email Log Report';
    }

    public function prefix(): string
    {
        return 'SEL';
    }

    public function authorize(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }

    public function columns(): array
    {
        return [['Date'], ['Sticker #'], ['Direction'], ['Subject'], ['Status'], ['Triggered By'], ['Error']];
    }

    private function query(Request $request)
    {
        return StickerEmailLog::query()
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->date_from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->date_to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v));
    }

    public function rows(Request $request, int $limit): array
    {
        $query = $this->query($request);
        $total = (clone $query)->count();

        $rows = $query->with(['sticker:id,sticker_number', 'triggeredBy:id,username'])->latest()->limit($limit)->get()->map(fn ($l) => [
            ($l->sent_at ?? $l->created_at)?->format('d M Y H:i'),
            $l->sticker?->sticker_number ?? '—',
            $l->isOutbound() ? 'Outbound' : 'Inbound',
            $l->subject ?? '',
            ucfirst((string) $l->status),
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
            ['Failed / Bounced', number_format((clone $q)->whereIn('status', ['failed', 'bounced'])->count())],
        ];
    }

    public function filters(Request $request): array
    {
        return array_filter(['Status' => $request->status, 'Type' => $request->type] + $this->dateFilters($request));
    }
}
