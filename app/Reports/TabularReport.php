<?php

namespace App\Reports;

/**
 * A fully-resolved, format-agnostic tabular report. Every printable list in
 * the system is reduced to this shape so Preview, Print, PDF, Excel and CSV
 * all render the same data in the same layout as the Reports module.
 */
class TabularReport
{
    /**
     * @param  string  $title  Report title, e.g. "Audit Trail Report"
     * @param  string  $refPrefix  Reference prefix, e.g. "AUD" -> MR-AUD-20260101-120000
     * @param  array<int, array{0:string,1?:string}>  $columns  [label, align('left'|'right'|'center')]
     * @param  array<int, array<int, scalar|null>>  $rows  Row values in column order
     * @param  array<int, array{0:string,1:string}>  $kpis  [label, value]
     * @param  array<string, string>  $filters  Human-readable filters applied
     */
    public function __construct(
        public string $title,
        public string $refPrefix,
        public array $columns,
        public array $rows,
        public int $total,
        public array $kpis = [],
        public array $filters = [],
        public ?string $note = null,
        public string $orientation = 'landscape',
    ) {}

    public function reference(): string
    {
        return 'MR-'.$this->refPrefix.'-'.now()->format('Ymd-His');
    }

    public function slug(): string
    {
        return str($this->title)->before(' Report')->slug()->toString() ?: 'report';
    }

    public function isTruncated(): bool
    {
        return count($this->rows) < $this->total;
    }
}
