<?php

namespace App\Reports\Datasets;

use App\Models\User;
use App\Reports\TabularReport;
use Illuminate\Http\Request;

abstract class Dataset
{
    /** Cap for rendered formats (PDF/print) so a huge table can't exhaust memory. */
    public const RENDER_LIMIT = 2000;

    /** Cap for data formats (CSV/Excel). */
    public const DATA_LIMIT = 50000;

    abstract public function title(): string;

    abstract public function prefix(): string;

    abstract public function authorize(User $user): bool;

    /** @return array<int, array{0:string,1?:string}> */
    abstract public function columns(): array;

    /**
     * @return array{0: array<int, array<int, scalar|null>>, 1: int} [rows, total matching rows]
     */
    abstract public function rows(Request $request, int $limit): array;

    /** @return array<int, array{0:string,1:string}> */
    public function kpis(Request $request, int $total): array
    {
        return [['Total Records', number_format($total)]];
    }

    /** @return array<string, string> */
    public function filters(Request $request): array
    {
        return [];
    }

    public function build(Request $request, int $limit): TabularReport
    {
        [$rows, $total] = $this->rows($request, $limit);

        $report = new TabularReport(
            title: $this->title(),
            refPrefix: $this->prefix(),
            columns: $this->columns(),
            rows: $rows,
            total: $total,
            kpis: $this->kpis($request, $total),
            filters: $this->filters($request),
        );

        if ($report->isTruncated()) {
            $report->note = 'Showing the first '.number_format(count($rows)).' of '.number_format($total).' records. Narrow the filters or use the CSV / Excel export for the complete data set.';
        }

        return $report;
    }

    /** Optional date-range filter shared by most datasets. */
    protected function dateFilters(Request $request): array
    {
        return array_filter([
            'From' => $request->date_from ?: null,
            'To' => $request->date_to ?: null,
        ]);
    }
}
