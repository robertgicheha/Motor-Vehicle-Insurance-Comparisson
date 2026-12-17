<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Quotation {{ $quotation->quotation_number }}</title>
    <style>
        @page { margin: 8px 10px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 7.2px; color: #1a1a2e; margin: 0; padding: 0; }
        .mic-banner { text-align: center; padding: 1px 0; }
        .mic-banner img { max-height: 19px; }
        .letterhead {
            display: flex; justify-content: space-between; align-items: stretch; min-height: 38px; border-bottom: 1px solid #dde3ed;
        }
        .lh-left {
            display: flex; flex-direction: column; align-items: flex-start; justify-content: center; padding: 3px 14px; min-width: 150px;
        }
        .lh-left img { max-height: 19px; max-width: 120px; object-fit: contain; }
        .lh-left .lh-fallback-name { font-size: 11px; font-weight: 800; color: #1a1a2e; letter-spacing: .01em; display: none; }
        .lh-left .lh-caption { margin-top: 1px; font-size: 6.5px; }
        .lh-left .lh-caption span { display: block; color: #6b7280; line-height: 1.2; }
        .lh-left .lh-caption .lh-company-name { font-weight: 700; color: #1a1a2e; }
        .lh-right { flex: 1; display: flex; align-items: center; justify-content: flex-end; padding: 3px 14px; text-align: right; }
        .lh-right p { font-size: 6.4px; line-height: 1.2; color: #6b7280; margin: 0; }
        .pdf-body { padding: 4px 14px; }
        .pdf-body h2 { font-size: 8.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; margin: 0; text-decoration: underline; display: inline-block; }
        .re-row { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 2px; flex-wrap: wrap; gap: 2px; }
        .date-ref-row { width: 100%; border-collapse: collapse; margin: 1px 0 2px; font-size: 7.2px; }
        .date-ref-row td { border: none; padding: 0; }
        .pdf-body p { font-size: 7.2px; line-height: 1.15; margin: 0 0 2px; }
        .pdf-body table { width: 100%; border-collapse: collapse; margin: 2px 0; font-size: 6.8px; }
        .pdf-body table th { background: #f0f4fa; padding: 1px 4px; text-align: left; font-size: 6.2px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; border: 1px solid #dde3ed; }
        .pdf-body table td { padding: 1px 4px; border: 1px solid #dde3ed; line-height: 1.15; }
        table.pdf-uniform { table-layout: fixed; }
        table.pdf-uniform th, table.pdf-uniform td { padding: 1px 4px; vertical-align: top; }
        table.pdf-uniform th:first-child, table.pdf-uniform td:first-child { width: 44%; }
        table.pdf-uniform th:nth-child(2), table.pdf-uniform td:nth-child(2) { width: 30%; }
        table.pdf-uniform th:nth-child(3), table.pdf-uniform td:nth-child(3) { width: 26%; }
        .pdf-footer-text {
            padding: 3px 14px; background: #f8f9fb; border-top: 1px solid #dde3ed;
            font-size: 5.8px; color: #6b7280; line-height: 1.2;
        }
        .section-title { font-size: 7px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #1a1a2e; margin: 4px 0 1px; padding-bottom: 1px; border-bottom: 1px solid #dde3ed; }
        .total-row { background: #263B8B; color: white; font-weight: bold; }
        .total-row td { padding: 2px 4px; font-size: 7.2px; }
        .company-logo { max-height: 24px; max-width: 100px; }
        .grid-2col td { width: 25%; }
        .page-break { page-break-before: auto; }
    </style>
</head>
<body>
@include('pdf.partials.watermark')
@include('pdf.partials.quotation-body', ['quotation' => $quotation])
</body>
</html>
