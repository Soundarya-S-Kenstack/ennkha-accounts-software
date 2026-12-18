<?php
/**
 * Streams a report dataset as CSV, Excel or PDF.
 *
 * Excel is emitted as SpreadsheetML 2003 XML — a plain-text format Excel and
 * LibreOffice both open natively, which keeps the project's no-Composer rule
 * intact (no PhpSpreadsheet needed). PDF reuses the vendored TCPDF.
 *
 * A report is described by:
 *   columns => [ ['key' => 'invoice_no', 'label' => 'Invoice No', 'type' => 'text|number|money|date'], ... ]
 *   rows    => list of associative arrays
 */
class ReportExporter {
    public const FORMATS = ['csv', 'excel', 'pdf'];

    public static function isFormat(string $format): bool {
        return in_array($format, self::FORMATS, true);
    }

    public static function send(string $format, string $title, array $columns, array $rows, array $meta = []): void {
        // Buffered output from earlier includes would corrupt the file
        while (ob_get_level() > 0) ob_end_clean();

        switch ($format) {
            case 'csv':   self::sendCsv($title, $columns, $rows);          break;
            case 'excel': self::sendExcel($title, $columns, $rows, $meta); break;
            case 'pdf':   self::sendPdf($title, $columns, $rows, $meta);   break;
            default:      Response::error('Unsupported export format', 422);
        }
        exit;
    }

    private static function filename(string $title, string $ext): string {
        $slug = preg_replace('/[^a-zA-Z0-9]+/', '_', $title);
        return trim($slug, '_') . '_' . date('Ymd_His') . '.' . $ext;
    }

    private static function value(array $row, array $col): string {
        $raw = $row[$col['key']] ?? '';
        switch ($col['type'] ?? 'text') {
            case 'money':
                return number_format((float)$raw, 2, '.', '');
            case 'number':
                return (string)(0 + $raw);
            case 'date':
                return $raw ? date('d-m-Y', strtotime((string)$raw)) : '';
            default:
                return (string)$raw;
        }
    }

    // ── CSV ────────────────────────────────────────────────────────────────
    private static function sendCsv(string $title, array $columns, array $rows): void {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . self::filename($title, 'csv') . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 correctly

        fputcsv($out, array_column($columns, 'label'));
        foreach ($rows as $row) {
            fputcsv($out, array_map(fn($c) => self::value($row, $c), $columns));
        }
        fclose($out);
    }

    // ── Excel (SpreadsheetML 2003) ─────────────────────────────────────────
    private static function sendExcel(string $title, array $columns, array $rows, array $meta): void {
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . self::filename($title, 'xls') . '"');

        $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES | ENT_XML1, 'UTF-8');

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
        echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
           . ' xmlns:o="urn:schemas-microsoft-com:office:office"'
           . ' xmlns:x="urn:schemas-microsoft-com:office:excel"'
           . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n";

        echo '<Styles>'
           . '<Style ss:ID="sTitle"><Font ss:Bold="1" ss:Size="14" ss:Color="#1E3A5F"/></Style>'
           . '<Style ss:ID="sMeta"><Font ss:Size="9" ss:Color="#666666"/></Style>'
           . '<Style ss:ID="sHead">'
           . '<Font ss:Bold="1" ss:Color="#FFFFFF"/>'
           . '<Interior ss:Color="#1E3A5F" ss:Pattern="Solid"/>'
           . '<Alignment ss:Vertical="Center"/>'
           . '<Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/></Borders>'
           . '</Style>'
           . '<Style ss:ID="sMoney"><NumberFormat ss:Format="#,##0.00"/></Style>'
           . '<Style ss:ID="sNum"><NumberFormat ss:Format="0"/></Style>'
           . '<Style ss:ID="sTotal"><Font ss:Bold="1"/><Interior ss:Color="#EFF6FF" ss:Pattern="Solid"/><NumberFormat ss:Format="#,##0.00"/></Style>'
           . '<Style ss:ID="sTotalLabel"><Font ss:Bold="1"/><Interior ss:Color="#EFF6FF" ss:Pattern="Solid"/></Style>'
           . '</Styles>' . "\n";

        echo '<Worksheet ss:Name="' . $e(substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $title), 0, 31)) . '">' . "\n";
        echo '<Table>' . "\n";

        foreach ($columns as $col) {
            $width = ($col['type'] ?? 'text') === 'text' ? 150 : 90;
            echo '<Column ss:AutoFitWidth="0" ss:Width="' . $width . '"/>' . "\n";
        }

        echo '<Row ss:Height="22"><Cell ss:StyleID="sTitle"><Data ss:Type="String">' . $e($title) . '</Data></Cell></Row>' . "\n";
        foreach (self::metaLines($meta) as $line) {
            echo '<Row><Cell ss:StyleID="sMeta"><Data ss:Type="String">' . $e($line) . '</Data></Cell></Row>' . "\n";
        }
        echo '<Row></Row>' . "\n";

        echo '<Row ss:Height="20">';
        foreach ($columns as $col) {
            echo '<Cell ss:StyleID="sHead"><Data ss:Type="String">' . $e($col['label']) . '</Data></Cell>';
        }
        echo '</Row>' . "\n";

        foreach ($rows as $row) {
            echo '<Row>';
            foreach ($columns as $col) {
                $type = $col['type'] ?? 'text';
                if ($type === 'money' || $type === 'number') {
                    $style = $type === 'money' ? 'sMoney' : 'sNum';
                    echo '<Cell ss:StyleID="' . $style . '"><Data ss:Type="Number">' . (0 + ($row[$col['key']] ?? 0)) . '</Data></Cell>';
                } else {
                    echo '<Cell><Data ss:Type="String">' . $e(self::value($row, $col)) . '</Data></Cell>';
                }
            }
            echo '</Row>' . "\n";
        }

        // Totals row for money columns
        $totals = self::totals($columns, $rows);
        if ($totals) {
            echo '<Row>';
            foreach ($columns as $i => $col) {
                if (isset($totals[$col['key']])) {
                    echo '<Cell ss:StyleID="sTotal"><Data ss:Type="Number">' . round($totals[$col['key']], 2) . '</Data></Cell>';
                } else {
                    echo '<Cell ss:StyleID="sTotalLabel"><Data ss:Type="String">' . ($i === 0 ? 'TOTAL' : '') . '</Data></Cell>';
                }
            }
            echo '</Row>' . "\n";
        }

        echo '</Table></Worksheet></Workbook>';
    }

    // ── PDF (TCPDF) ────────────────────────────────────────────────────────
    private static function sendPdf(string $title, array $columns, array $rows, array $meta): void {
        $html = self::pdfHtml($title, $columns, $rows, $meta);

        $tcpdf = __DIR__ . '/../libs/TCPDF-main/tcpdf.php';
        if (!file_exists($tcpdf)) {
            // Fall back to printable HTML when the library is unavailable
            header('Content-Type: text/html; charset=UTF-8');
            echo $html;
            return;
        }

        require_once $tcpdf;

        // Wide reports read better in landscape
        $orientation = count($columns) > 6 ? 'L' : 'P';
        $pdf = new TCPDF($orientation, 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('EnnKha');
        $pdf->SetTitle($title);
        $pdf->SetMargins(10, 12, 10);
        $pdf->SetAutoPageBreak(true, 14);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(true);
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . self::filename($title, 'pdf') . '"');
        echo $pdf->Output(self::filename($title, 'pdf'), 'S');
    }

    private static function pdfHtml(string $title, array $columns, array $rows, array $meta): string {
        $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

        $head = '';
        foreach ($columns as $col) {
            $align = in_array($col['type'] ?? 'text', ['money', 'number'], true) ? 'right' : 'left';
            $head .= '<th style="text-align:' . $align . ';">' . $e($col['label']) . '</th>';
        }

        $body = '';
        foreach ($rows as $i => $row) {
            $bg = $i % 2 === 0 ? '#ffffff' : '#f6f9ff';
            $body .= '<tr style="background-color:' . $bg . ';">';
            foreach ($columns as $col) {
                $type  = $col['type'] ?? 'text';
                $align = in_array($type, ['money', 'number'], true) ? 'right' : 'left';
                $val   = self::value($row, $col);
                if ($type === 'money') $val = number_format((float)($row[$col['key']] ?? 0), 2);
                $body .= '<td style="text-align:' . $align . ';">' . $e($val) . '</td>';
            }
            $body .= '</tr>';
        }

        if (empty($rows)) {
            $body = '<tr><td colspan="' . count($columns) . '" style="text-align:center;color:#888;">No records found for the selected filters.</td></tr>';
        }

        $totals   = self::totals($columns, $rows);
        $totalRow = '';
        if ($totals && $rows) {
            $totalRow = '<tr style="background-color:#e8effb;font-weight:bold;">';
            foreach ($columns as $i => $col) {
                $align = in_array($col['type'] ?? 'text', ['money', 'number'], true) ? 'right' : 'left';
                $cell  = isset($totals[$col['key']]) ? number_format($totals[$col['key']], 2) : ($i === 0 ? 'TOTAL' : '');
                $totalRow .= '<td style="text-align:' . $align . ';">' . $e($cell) . '</td>';
            }
            $totalRow .= '</tr>';
        }

        $metaHtml = '';
        foreach (self::metaLines($meta) as $line) {
            $metaHtml .= '<div style="font-size:8pt;color:#666;">' . $e($line) . '</div>';
        }

        return '<style>
            table { width:100%; border-collapse:collapse; font-size:7.5pt; }
            th { background-color:#1E3A5F; color:#ffffff; padding:5px 4px; font-weight:bold; }
            td { padding:4px; border-bottom:1px solid #dde5f0; }
            h1 { font-size:14pt; color:#1E3A5F; margin:0 0 2px 0; }
        </style>
        <h1>' . $e($title) . '</h1>'
        . $metaHtml
        . '<div style="height:6px;">&nbsp;</div>'
        . '<table><thead><tr>' . $head . '</tr></thead><tbody>' . $body . $totalRow . '</tbody></table>';
    }

    /** Column-wise sums for every money column. */
    private static function totals(array $columns, array $rows): array {
        $totals = [];
        foreach ($columns as $col) {
            if (($col['type'] ?? '') !== 'money') continue;
            $sum = 0.0;
            foreach ($rows as $row) $sum += (float)($row[$col['key']] ?? 0);
            $totals[$col['key']] = $sum;
        }
        return $totals;
    }

    private static function metaLines(array $meta): array {
        $lines = ['Generated: ' . date('d-m-Y H:i')];
        foreach ($meta as $label => $value) {
            if ($value === null || $value === '') continue;
            $lines[] = $label . ': ' . $value;
        }
        return $lines;
    }
}
