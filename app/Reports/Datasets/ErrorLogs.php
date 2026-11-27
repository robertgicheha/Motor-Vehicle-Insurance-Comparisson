<?php

namespace App\Reports\Datasets;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Application error log, parsed from storage/logs/laravel*.log (newest first).
 */
class ErrorLogs extends Dataset
{
    /** Never read more than this many bytes from a single log file's tail. */
    private const MAX_BYTES = 4 * 1024 * 1024;

    private const SEVERE = ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'];

    public function title(): string
    {
        return 'Error Log Report';
    }

    public function prefix(): string
    {
        return 'ERR';
    }

    public function authorize(User $user): bool
    {
        return $user->hasRole('super-admin');
    }

    public function columns(): array
    {
        return [['Date'], ['Level'], ['Environment'], ['Message']];
    }

    /**
     * @return array<int, array{date:string, env:string, level:string, message:string}> newest first
     */
    public function entries(Request $request): array
    {
        $files = glob(storage_path('logs/laravel*.log')) ?: [];
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        $level = strtoupper((string) $request->level);
        $wanted = $level !== '' && $level !== 'ALL' ? [$level] : self::SEVERE;
        $search = trim((string) $request->search);
        $from = $request->date_from ? $request->date_from.' 00:00:00' : null;
        $to = $request->date_to ? $request->date_to.' 23:59:59' : null;

        $entries = [];
        foreach (array_slice($files, 0, 3) as $file) {
            foreach ($this->parse($file) as $e) {
                if (! in_array($e['level'], $wanted, true)) {
                    continue;
                }
                if (($from && $e['date'] < $from) || ($to && $e['date'] > $to)) {
                    continue;
                }
                if ($search !== '' && stripos($e['message'], $search) === false) {
                    continue;
                }
                $entries[] = $e;
            }
        }

        usort($entries, fn ($a, $b) => strcmp($b['date'], $a['date']));

        return $entries;
    }

    private function parse(string $file): array
    {
        $size = filesize($file);
        if (! $size) {
            return [];
        }
        $h = fopen($file, 'rb');
        if (! $h) {
            return [];
        }
        $offset = max(0, $size - self::MAX_BYTES);
        fseek($h, $offset);
        $content = stream_get_contents($h);
        fclose($h);

        // Drop the (likely partial) first line when we started mid-file.
        if ($offset > 0 && ($nl = strpos($content, "\n")) !== false) {
            $content = substr($content, $nl + 1);
        }

        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] (\w+)\.(\w+): (.*)$/m', $content, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => [
            'date' => str_replace('T', ' ', $x[1]),
            'env' => $x[2],
            'level' => strtoupper($x[3]),
            'message' => mb_substr(trim($x[4]), 0, 400),
        ], $m);
    }

    public function rows(Request $request, int $limit): array
    {
        $entries = $this->entries($request);

        $rows = array_map(
            fn ($e) => [$e['date'], $e['level'], $e['env'], $e['message']],
            array_slice($entries, 0, $limit),
        );

        return [$rows, count($entries)];
    }

    public function kpis(Request $request, int $total): array
    {
        $counts = array_count_values(array_column($this->entries($request), 'level'));

        return [
            ['Entries', number_format($total)],
            ['Critical / Alert / Emergency', number_format(($counts['CRITICAL'] ?? 0) + ($counts['ALERT'] ?? 0) + ($counts['EMERGENCY'] ?? 0))],
            ['Errors', number_format($counts['ERROR'] ?? 0)],
        ];
    }

    public function filters(Request $request): array
    {
        return array_filter(['Level' => $request->level ?: 'Error and above', 'Search' => $request->search] + $this->dateFilters($request));
    }
}
