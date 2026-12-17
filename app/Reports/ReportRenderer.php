<?php

namespace App\Reports;

use Barryvdh\DomPDF\Facade\Pdf;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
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
            fputcsv($out, ['LOLC Microfinance Bank | In partnership with MIC Global Risks Limited']);
            fputcsv($out, [$report->title]);
            fputcsv($out, ['Report Ref', $report->reference(), 'Generated', now()->format('d M Y, h:i A')]);
            foreach ($report->filters as $label => $value) {
                fputcsv($out, [$label, $value]);
            }
            if ($report->kpis) {
                fputcsv($out, []);
                fputcsv($out, ['Summary']);
                foreach ($report->kpis as [$label, $value]) {
                    fputcsv($out, [$label, $value]);
                }
            }
            fputcsv($out, []);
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

        $options = new Options;
        $columnCount = max(1, count($report->columns));
        $lastColumn = $columnCount - 1;
        $options->setColumnWidthForRange(28, 0, 0);
        if ($lastColumn > 0) {
            $options->setColumnWidthForRange(18, 1, $lastColumn);
        }

        $writer = new Writer($options);
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName(mb_substr(preg_replace('#[\\/?*:\[\]]#', '', $report->title) ?: 'Report', 0, 31));

        $rowNumber = 1;
        $addRow = function (array $values, Style $style) use ($writer, &$rowNumber, $columnCount) {
            $writer->addRow(Row::fromValuesWithStyle(
                array_pad(array_slice($values, 0, $columnCount), $columnCount, ''),
                $style,
            ));
            $rowNumber++;
        };

        $titleStyle = (new Style)->withFontBold(true)->withFontSize(14)->withFontColor('FFFFFF')->withBackgroundColor('263B8B')->withShouldWrapText(true);
        $reportTitleStyle = (new Style)->withFontBold(true)->withFontSize(12)->withFontColor('FFFFFF')->withBackgroundColor('ED1D25');
        $metaStyle = (new Style)->withFontSize(9)->withFontColor('64748B')->withBackgroundColor('F6F7FB');
        $headerStyle = (new Style)->withFontBold(true)->withFontSize(9)->withFontColor('FFFFFF')->withBackgroundColor('263B8B');
        $kpiLabelStyle = (new Style)->withFontBold(true)->withFontSize(8)->withFontColor('263B8B')->withBackgroundColor('E9ECF7');
        $kpiValueStyle = (new Style)->withFontBold(true)->withFontSize(12)->withFontColor('263B8B')->withBackgroundColor('F7F8FC');
        $rowStyle = (new Style)->withFontSize(9)->withFontColor('334155');
        $altRowStyle = (new Style)->withFontSize(9)->withFontColor('334155')->withBackgroundColor('F8FAFC');
        $footerStyle = (new Style)->withFontSize(8)->withFontColor('94A3B8')->withBackgroundColor('F6F7FB')->withFontItalic(true);

        $addRow(['LOLC Microfinance Bank  |  In partnership with MIC Global Risks Limited'], $titleStyle);
        $options->mergeCells(0, 1, $lastColumn, 1);

        $addRow([$report->title], $reportTitleStyle);
        $options->mergeCells(0, 2, $lastColumn, 2);

        $addRow(['Report Ref: '.$report->reference().'   |   Generated: '.now()->format('d M Y, h:i A')], $metaStyle);
        $options->mergeCells(0, 3, $lastColumn, 3);

        $addRow([], $metaStyle);

        if ($report->kpis) {
            $labels = [];
            $values = [];
            foreach ($report->kpis as [$label, $value]) {
                $labels[] = $label;
                $values[] = $value;
            }
            $addRow($labels, $kpiLabelStyle);
            $addRow($values, $kpiValueStyle);
            $addRow([], $metaStyle);
        }

        $addRow(array_map(fn ($c) => $c[0], $report->columns), $headerStyle);
        foreach ($report->rows as $index => $row) {
            $addRow(array_map([$this, 'safe'], $row), $index % 2 === 0 ? $rowStyle : $altRowStyle);
        }

        $addRow(['Generated by '.$report->slug().' report renderer  |  LOLC Microfinance Bank in partnership with MIC Global Risks Limited'], $footerStyle);
        $options->mergeCells(0, $rowNumber - 1, $lastColumn, $rowNumber - 1);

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
