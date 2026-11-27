<?php

namespace App\Reports;

use Barryvdh\DomPDF\Facade\Pdf;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Turns a TabularReport into each supported output format.
 */
class ReportRenderer
{
    public const FORMATS = ['preview', 'print', 'pdf', 'csv', 'excel'];

    public function pdf(TabularReport $report, bool $download)
    {
        $pdf = Pdf::loadView('exports.tabular', [
            'report' => $report,
            'mode' => 'pdf',
            'autoPrint' => false,
        ])->setPaper('a4', $report->orientation);

        $name = $report->slug().'-report-'.now()->format('Ymd_His').'.pdf';

        return $download ? $pdf->download($name) : $pdf->stream($name);
    }

    public function html(TabularReport $report)
    {
        return response()->view('exports.tabular', [
            'report' => $report,
            'mode' => 'html',
            'autoPrint' => true,
        ]);
    }

    public function csv(TabularReport $report): StreamedResponse
    {
        $name = $report->slug().'_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads accents/symbols correctly
            fputcsv($out, array_map(fn ($c) => $c[0], $report->columns));
            foreach ($report->rows as $row) {
                fputcsv($out, array_map([$this, 'safe'], $row));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function excel(TabularReport $report)
    {
        $name = $report->slug().'_'.now()->format('Ymd_His').'.xlsx';
        $path = tempnam(sys_get_temp_dir(), 'rpt');

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName(mb_substr(preg_replace('#[\\/?*:\[\]]#', '', $report->title) ?: 'Report', 0, 31));

        $writer->addRow(Row::fromValuesWithStyle(
            array_map(fn ($c) => $c[0], $report->columns),
            (new Style)->withFontBold(true)->withFontColor('FFFFFF')->withBackgroundColor('263B8B'),
        ));
        foreach ($report->rows as $row) {
            $writer->addRow(Row::fromValues(array_map([$this, 'safe'], $row)));
        }
        $writer->close();

        return response()->download($path, $name)->deleteFileAfterSend(true);
    }

    /**
     * Neutralise spreadsheet formula injection: a text cell starting with
     * = + - @ would be executed as a formula by Excel/LibreOffice.
     */
    public function safe(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($value)) {
            return "'".$value;
        }

        return $value ?? '';
    }
}
