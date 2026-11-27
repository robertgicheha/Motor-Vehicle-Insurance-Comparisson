<?php

namespace App\Http\Controllers;

use App\Reports\Datasets\ActivityLogs;
use App\Reports\Datasets\AuditLogs;
use App\Reports\Datasets\ClaimEmailLogs;
use App\Reports\Datasets\Dataset;
use App\Reports\Datasets\ErrorLogs;
use App\Reports\Datasets\Quotations;
use App\Reports\Datasets\StickerEmailLogs;
use App\Reports\Datasets\Stickers;
use App\Reports\Datasets\Underwriters;
use App\Reports\Datasets\Users;
use App\Reports\Datasets\UserStory;
use App\Reports\ReportRenderer;
use App\Services\AuditService;
use Illuminate\Http\Request;

/**
 * One endpoint for every printable / exportable list in the system:
 *   GET /exports/{dataset}/{format}   format = preview|print|pdf|csv|excel
 * Each dataset decides who may see it and applies the same filters as its
 * on-screen list; the renderer then produces the Reports-module layout.
 */
class ExportController extends Controller
{
    /** @var array<string, class-string<Dataset>> */
    public const DATASETS = [
        'audit-logs' => AuditLogs::class,
        'activity-logs' => ActivityLogs::class,
        'error-logs' => ErrorLogs::class,
        'claim-email-logs' => ClaimEmailLogs::class,
        'quotations' => Quotations::class,
        'users' => Users::class,
        'certificates' => Stickers::class,
        'sticker-email-logs' => StickerEmailLogs::class,
        'user-story' => UserStory::class,
        'underwriters' => Underwriters::class,
    ];

    public function __invoke(Request $request, string $dataset, string $format, ReportRenderer $renderer)
    {
        abort_unless(isset(self::DATASETS[$dataset]) && in_array($format, ReportRenderer::FORMATS, true), 404);

        /** @var Dataset $ds */
        $ds = app(self::DATASETS[$dataset]);
        abort_unless($ds->authorize($request->user()), 403);

        $isData = in_array($format, ['csv', 'excel'], true);
        $report = $ds->build($request, $isData ? Dataset::DATA_LIMIT : Dataset::RENDER_LIMIT);

        if ($isData || $format === 'print') {
            AuditService::activity('report_exported', "{$report->title} ({$format}), {$report->total} records");
        }

        return match ($format) {
            'preview' => $renderer->pdf($report, false),
            'pdf' => $renderer->pdf($report, true),
            'print' => $renderer->html($report),
            'csv' => $renderer->csv($report),
            'excel' => $renderer->excel($report),
        };
    }
}
