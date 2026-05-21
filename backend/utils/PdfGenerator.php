<?php
class PdfGenerator {

    private static function logoDataUri(?string $coLogo): string {
        if (!$coLogo) return '';
        $rel  = ltrim(preg_replace('#^/uploads/#', '', $coLogo), '/');
        $path = UPLOAD_PATH . $rel;
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        if (!file_exists($path) || !is_readable($path)) return '';
        $mime = mime_content_type($path) ?: 'image/jpeg';
        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    }

    private static function tcpdfPath(): string {
        return __DIR__ . '/../libs/TCPDF-main/tcpdf.php';
    }

    public static function invoice(array $invoice, array $franchise, array $client): string {
        if (file_exists(self::tcpdfPath())) return self::invoiceTcpdf($invoice, $franchise, $client);
        return self::invoiceHtml($invoice, $franchise, $client);
    }

    public static function quotation(array $quotation, array $franchise, array $client): string {
        if (file_exists(self::tcpdfPath())) return self::quotationTcpdf($quotation, $franchise, $client);
        return self::quotationHtml($quotation, $franchise, $client);
    }

    private static function defaultTerms(string $type, ?string $validUntil = null): string {
        if ($type === 'quotation') {
            $validity = $validUntil ? date('d M Y', strtotime($validUntil)) : 'further notice';
            return 'This quotation is valid until ' . $validity . '. Prices are subject to change after expiry. GST extra as applicable.';
        }

        return 'Payment is due by the stated due date. Services once delivered are non-refundable unless agreed in writing. Taxes are charged as applicable.';
    }

    private static function terms(array $doc, string $type): string {
        $terms = trim((string)($doc['terms_conditions'] ?? ''));
        if ($terms !== '') return $terms;

        return self::defaultTerms($type, $doc['valid_until'] ?? null);
    }

    private static function formatTermsHtml(string $terms): string {
        return nl2br(htmlspecialchars($terms));
    }

    private static function money(float $amount): string {
        return '&#8377;' . number_format($amount, 2);
    }

    private static function htmlItemsRows(array $items): string {
        $rows = '';
        foreach ($items as $idx => $item) {
            $amount = (float)($item['amount'] ?? ((float)($item['quantity'] ?? 1) * (float)($item['rate'] ?? 0)));
            $taxAmount = (float)($item['tax_amount'] ?? ($amount * (float)($item['tax_percent'] ?? 0) / 100));
            $lineTotal = (float)($item['total_amount'] ?? ($amount + $taxAmount));
            $rows .= '<tr>'
                . '<td>' . ($idx + 1) . '</td>'
                . '<td style="font-weight:500;">' . htmlspecialchars($item['service_name'] ?? 'Service') . '</td>'
                . '<td><div class="item-desc">' . nl2br(htmlspecialchars($item['description'] ?? '')) . '</div></td>'
                . '<td class="right">' . self::money((float)($item['rate'] ?? 0)) . '</td>'
                . '<td class="center">' . number_format((float)($item['quantity'] ?? 1), 2) . '</td>'
                . '<td class="center">' . number_format((float)($item['tax_percent'] ?? 0), 2) . '%</td>'
                . '<td class="right">' . self::money($lineTotal) . '</td>'
                . '</tr>';
        }

        return $rows;
    }

    private static function htmlGstRows(float $taxPercent, float $taxAmount): string {
        if ($taxAmount <= 0) return '';
        $h = $taxAmount / 2;
        $r = $taxPercent / 2;
        return '<tr><td>CGST (' . number_format($r, 2) . '%)</td><td class="value">' . self::money($h) . '</td></tr>'
             . '<tr><td>SGST (' . number_format($r, 2) . '%)</td><td class="value">' . self::money($h) . '</td></tr>';
    }

    private static function htmlDiscountRow(float $discount): string {
        if ($discount <= 0) return '';
        return '<tr><td>DISCOUNT</td><td class="value">- ' . self::money($discount) . '</td></tr>';
    }

    // ═══════════════════════════════════════════════════════════════════════
    //  HTML — Browser view & Print
    // ═══════════════════════════════════════════════════════════════════════

    private static function css(string $theme = 'invoice'): string {
        $primary          = '#1d4ed8';
        $primaryDark      = '#1e3a8a';
        $primaryLight     = '#eff6ff';
        $accent           = '#3b82f6';
        $accentLight      = '#dbeafe';
        $tableHeader      = '#1d4ed8';
        $themeGradient    = 'linear-gradient(135deg, #1d4ed8, #3b82f6)';
        $themeGradientAlt = 'linear-gradient(135deg, #1e3a8a, #1d4ed8)';

        if ($theme === 'quotation') {
            $primary          = '#15803d';
            $primaryDark      = '#14532d';
            $primaryLight     = '#f0fdf4';
            $accent           = '#16a34a';
            $accentLight      = '#dcfce7';
            $tableHeader      = '#15803d';
            $themeGradient    = 'linear-gradient(135deg, #15803d, #22c55e)';
            $themeGradientAlt = 'linear-gradient(135deg, #14532d, #15803d)';
        }

        return '
        @import url(\'https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap\');
        * { box-sizing:border-box; margin:0; padding:0; }
        body {
            background:#f1f5f9;
            font-family:\'Outfit\', Arial, sans-serif;
            font-weight:400; margin:0; padding:0;
            font-size:13px; color:#111827;
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        b, strong { font-weight:600; }
        :root {
            --primary:           ' . $primary . ';
            --primary-dark:      ' . $primaryDark . ';
            --primary-light:     ' . $primaryLight . ';
            --accent:            ' . $accent . ';
            --accent-light:      ' . $accentLight . ';
            --table-hdr:         ' . $tableHeader . ';
            --theme-gradient:    ' . $themeGradient . ';
            --theme-gradient-alt:' . $themeGradientAlt . ';
        }

        /* ── PAGE ── */
        .page {
            width:210mm; min-height:297mm;
            margin:0 auto; padding:0; background:#fff;
            box-shadow:0 10px 30px rgba(0,0,0,0.08);
            display:flex; flex-direction:column;
            position:relative;
        }
        @media print {
            body { background:#fff; margin:0; padding:0; }
            .page { margin:0; box-shadow:none; width:210mm; min-height:297mm; page-break-after:always; }
            .items-table-wrapper, .lower-grid, .summary-row, .footer-banner { break-inside:avoid; page-break-inside:avoid; }
        }
        @page { size:A4; margin:0; }

        /* ── HEADER BAND ── */
        .header-band {
            display:flex; width:100%; flex-shrink:0;
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .header-company {
            flex:1; padding:24px 32px;
            background:var(--theme-gradient);
            display:flex; align-items:center; gap:16px;
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .header-doc {
            width:240px; padding:22px 28px 22px 24px;
            background:rgba(0,0,0,0.20);
            display:flex; flex-direction:column;
            align-items:flex-end; justify-content:center;
            border-left:1px solid rgba(255,255,255,0.18);
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .brand-logo-wrapper {
            width:54px; height:54px; flex-shrink:0;
            background:rgba(255,255,255,0.15);
            border-radius:50%; border:2px solid rgba(255,255,255,0.30);
            display:flex; align-items:center; justify-content:center; overflow:hidden;
        }
        .brand-logo-img { width:100%; height:100%; object-fit:cover; }
        .brand-name    { font-size:20px; font-weight:700; color:#fff; line-height:1.2; }
        .brand-tagline { font-size:10px; font-weight:500; color:rgba(255,255,255,0.80); margin-top:3px; }
        .brand-contact { font-size:10.5px; color:rgba(255,255,255,0.75); margin-top:8px; line-height:1.7; }
        .doc-title-label {
            font-size:30px; font-weight:700; color:#fff;
            letter-spacing:3px; line-height:1; text-align:right;
        }
        .doc-meta { text-align:right; margin-top:10px; }
        .doc-meta-row { font-size:10.5px; color:rgba(255,255,255,0.80); line-height:1.9; }
        .doc-meta-val  { font-weight:700; color:#fff; }

        /* ── INFO STRIP ── */
        .info-strip {
            display:flex; justify-content:space-between; align-items:center;
            padding:12px 32px; flex-shrink:0;
            background:#f9fafb; border-bottom:1.5px solid #e5e7eb;
        }
        .info-strip-item { display:flex; flex-direction:column; }
        .info-strip-label {
            font-size:9.5px; font-weight:700; color:#374151;
            text-transform:uppercase; letter-spacing:0.5px;
        }
        .info-strip-val { font-size:13px; font-weight:700; color:#111827; margin-top:2px; }

        /* ── BODY ── */
        .doc-body { padding:18px 32px; flex:1; display:flex; flex-direction:column; gap:14px; }

        /* ── PARTY CARDS ── */
        .parties-row { display:flex; gap:16px; }
        .party-card {
            flex:1; border:1.5px solid #d1d5db;
            border-radius:8px; padding:18px 22px; background:#fafafa;
        }
        .party-card-label {
            font-size:9.5px; font-weight:700;
            text-transform:uppercase; letter-spacing:0.8px;
            color:var(--primary); margin-bottom:10px;
            border-bottom:1.5px solid var(--accent-light); padding-bottom:6px;
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .party-name   { font-size:15px; font-weight:700; color:#111827; margin-bottom:6px; }
        .party-detail { font-size:11.5px; color:#374151; line-height:1.75; }
        .party-status { color:var(--primary); font-weight:700; text-transform:uppercase; }

        /* ── ITEMS TABLE ── */
        .items-table-wrapper { border:1.5px solid #d1d5db; border-radius:8px; overflow:hidden; }
        .items-table { width:100%; border-collapse:collapse; }
        .items-table thead tr {
            background:var(--table-hdr);
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .items-table th {
            padding:11px 14px; font-size:10px; font-weight:700;
            text-transform:uppercase; letter-spacing:0.4px;
            color:#fff; text-align:left;
        }
        .items-table th.right  { text-align:right; }
        .items-table th.center { text-align:center; }
        .items-table td {
            padding:12px 14px; font-size:12px; color:#1f2937;
            border-bottom:1px solid #e5e7eb;
            vertical-align:top; line-height:1.5;
        }
        .items-table tbody tr:nth-child(even) { background:#f9fafb; }
        .items-table tbody tr:last-child td   { border-bottom:none; }
        .items-table td.right  { text-align:right;  font-weight:600; color:#111827; }
        .items-table td.center { text-align:center; color:#1f2937; }
        .item-desc { font-size:10.5px; color:#4b5563; margin-top:3px; }

        /* ── LOWER GRID ── */
        .lower-grid  { display:flex; gap:24px; }
        .lower-left  { flex:1.1; display:flex; flex-direction:column; gap:12px; }
        .lower-right { flex:0.9; display:flex; flex-direction:column; align-items:flex-end; }

        /* ── SECTION BLOCKS (Terms / Payment) ── */
        .section-block {
            background:#fafafa; border:1.5px solid #d1d5db;
            border-radius:8px; padding:14px 18px;
        }
        .section-block-title {
            font-size:10px; font-weight:700;
            text-transform:uppercase; letter-spacing:0.5px;
            color:var(--primary); margin-bottom:8px;
        }
        .section-block-content { font-size:11.5px; color:#374151; line-height:1.75; }

        /* ── TOTALS TABLE ── */
        .totals-table { width:100%; border-collapse:collapse; border:1.5px solid #d1d5db; border-radius:8px; overflow:hidden; }
        .totals-table td { padding:8px 14px; font-size:12px; color:#374151; border-bottom:1px solid #e5e7eb; }
        .totals-table td.value { text-align:right; font-weight:700; color:#111827; }
        .totals-table tr:last-child td { border-bottom:none; }
        .totals-table tr.grand-total-row td {
            background:var(--theme-gradient); color:#fff;
            font-size:13.5px; font-weight:700; padding:12px 16px;
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .totals-table tr.grand-total-row td.value { color:#fff; font-size:14.5px; }

        /* ── SIGNATURE ── */
        .signature-wrapper { text-align:center; margin-top:18px; width:210px; }
        .signature-name {
            font-size:15px; font-weight:700; color:var(--primary);
            line-height:1.2; margin-bottom:6px;
        }
        .signature-line {
            border-top:1.5px solid #9ca3af; padding-top:6px;
            font-size:9.5px; color:#374151; font-weight:700;
            text-transform:uppercase; letter-spacing:0.5px;
        }

        /* ── SUMMARY ROW (pinned above footer) ── */
        .summary-row {
            display:flex; justify-content:space-between; align-items:center;
            padding:16px 32px; flex-shrink:0;
            background:#f3f4f6; border-top:1.5px dashed #d1d5db;
            margin-top:auto;
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .hl-blocks { display:flex; gap:10px; }
        .hl-block  { padding:10px 16px; border-radius:6px; min-width:112px; text-align:center; }
        .hl-block.accent { background:var(--accent);      color:#fff;              -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        .hl-block.light  { background:var(--accent-light); color:var(--primary-dark); -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        .hl-block.dark   { background:var(--primary-dark); color:#fff;              -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        .hl-block-title  { font-size:9px; text-transform:uppercase; font-weight:700; letter-spacing:0.4px; opacity:0.9; margin-bottom:3px; }
        .hl-block-val    { font-size:12.5px; font-weight:700; }
        .summary-right   { text-align:right; }
        .summary-meta    { font-size:11.5px; color:#374151; margin-bottom:3px; }
        .summary-meta strong { color:#111827; font-weight:700; }
        .thank-you {
            font-size:13px; font-weight:700; color:#111827;
            text-transform:uppercase; letter-spacing:0.5px; margin-top:8px;
        }

        /* ── FOOTER ── */
        .footer-banner {
            background:var(--theme-gradient-alt); color:#fff;
            padding:13px 32px; flex-shrink:0;
            display:flex; justify-content:space-between; align-items:center;
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .footer-left  { font-size:13px; font-weight:600; }
        .footer-right { font-size:11.5px; display:flex; gap:24px; }
        .footer-contact-item { display:flex; align-items:center; gap:6px; }
        ';
    }

    private static function invoiceHtml(array $inv, array $fr, array $cl): string {
        $items     = BillingCalculator::decodeItems($inv);
        $taxAmount = (float)($inv['tax_amount'] ?? 0);
        $discount  = (float)($inv['discount_amount'] ?? 0);
        $logoUri   = self::logoDataUri($fr['co_logo'] ?? null);

        $logoHtml = $logoUri
            ? '<div class="brand-logo-wrapper"><img src="' . $logoUri . '" class="brand-logo-img"></div>'
            : '<div class="brand-logo-wrapper">'
              . '<svg viewBox="0 0 100 100" style="width:34px;height:34px;fill:none;">'
              . '<circle cx="50" cy="50" r="42" fill="rgba(255,255,255,0.15)"></circle>'
              . '<path d="M 68 35 C 50 20, 28 35, 34 52 C 38 65, 62 65, 66 52 C 68 45, 58 42, 50 45" stroke="#ffffff" stroke-width="8" stroke-linecap="round"></path>'
              . '</svg></div>';

        $gst         = self::htmlGstRows((float)($inv['tax_percent'] ?? 0), $taxAmount);
        $discountRow = self::htmlDiscountRow($discount);
        $termsHtml   = self::formatTermsHtml(self::terms($inv, 'invoice'));
        $sigVal      = htmlspecialchars($fr['co_name'] ?? 'Authorized Signatory');
        $invDate     = date('d M Y', strtotime($inv['created_at']));

        $payDetails = '';
        if (!empty($fr['bank_account_no']) || !empty($fr['ifsc'])) {
            $upi = $fr['mobile_for_pay']
                ? '<br>UPI / Mobile: <strong>' . htmlspecialchars($fr['mobile_for_pay']) . '</strong>'
                : '';
            $payDetails = '<div class="section-block">'
                        . '<div class="section-block-title">Payment Method</div>'
                        . '<div class="section-block-content">'
                        . 'Bank: <strong>' . htmlspecialchars($fr['branch'] ?? 'N/A') . '</strong><br>'
                        . 'Account No: <strong>' . htmlspecialchars($fr['bank_account_no'] ?? 'N/A') . '</strong><br>'
                        . 'IFSC: <strong>' . htmlspecialchars($fr['ifsc'] ?? 'N/A') . '</strong>'
                        . $upi . '</div></div>';
        }

        return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
<title>Invoice ' . htmlspecialchars($inv['invoice_no']) . '</title>
<style>' . self::css('invoice') . '</style></head><body><div class="page">

<div class="header-band">
  <div class="header-company">
    ' . $logoHtml . '
    <div>
      <div class="brand-name">' . htmlspecialchars($fr['co_name']) . '</div>
      <div class="brand-tagline">No.1 Audit Firm &amp; Consulting Network</div>
      <div class="brand-contact">' . htmlspecialchars($fr['email_preferred'] ?? '') . '<br>www.ennkha.com</div>
    </div>
  </div>
  <div class="header-doc">
    <div class="doc-title-label">INVOICE</div>
    <div class="doc-meta">
      <div class="doc-meta-row">No: <span class="doc-meta-val">' . htmlspecialchars($inv['invoice_no']) . '</span></div>
      <div class="doc-meta-row">Date: <span class="doc-meta-val">' . $invDate . '</span></div>
      <div class="doc-meta-row">Status: <span class="doc-meta-val">' . strtoupper(htmlspecialchars($inv['payment_status'])) . '</span></div>
    </div>
  </div>
</div>

<div class="info-strip">
  <div class="info-strip-item">
    <span class="info-strip-label">Account No</span>
    <span class="info-strip-val">' . htmlspecialchars($fr['bank_account_no'] ?? '—') . '</span>
  </div>
  <div class="info-strip-item">
    <span class="info-strip-label">A/C Name</span>
    <span class="info-strip-val">' . htmlspecialchars($fr['co_name'] ?? '—') . '</span>
  </div>
  <div class="info-strip-item">
    <span class="info-strip-label">Branch</span>
    <span class="info-strip-val">' . htmlspecialchars($fr['branch'] ?? '—') . '</span>
  </div>
  <div class="info-strip-item" style="text-align:right;">
    <span class="info-strip-label">Solution Manager</span>
    <span class="info-strip-val">' . htmlspecialchars($fr['co_name']) . '</span>
  </div>
</div>

<div class="doc-body">

  <div class="parties-row">
    <div class="party-card">
      <div class="party-card-label">Billed To</div>
      <div class="party-name">' . htmlspecialchars($cl['name']) . '</div>
      <div class="party-detail">
        Ref: ' . htmlspecialchars($cl['client_ref_no']) . '<br>'
        . ($cl['address_line1'] ? htmlspecialchars($cl['address_line1']) . '<br>' : '')
        . ($cl['pan']           ? 'PAN: ' . htmlspecialchars($cl['pan']) . '<br>' : '')
        . ($cl['gst']           ? 'GSTIN: ' . htmlspecialchars($cl['gst'])        : '') . '
      </div>
    </div>
    <div class="party-card">
      <div class="party-card-label">Issued By</div>
      <div class="party-name">' . htmlspecialchars($fr['co_name']) . '</div>
      <div class="party-detail">
        Email: ' . htmlspecialchars($fr['email_preferred']) . '<br>
        Mobile: ' . htmlspecialchars($fr['mobile_for_pay'] ?? '—') . '<br>
        Status: <span class="party-status">' . htmlspecialchars($inv['payment_status']) . '</span>
      </div>
    </div>
  </div>

  <div class="items-table-wrapper">
    <table class="items-table">
      <thead><tr>
        <th style="width:5%">#</th>
        <th style="width:26%">Service</th>
        <th>Description</th>
        <th class="right" style="width:13%">Price</th>
        <th class="center" style="width:7%">Qty</th>
        <th class="center" style="width:9%">GST</th>
        <th class="right" style="width:14%">Total</th>
      </tr></thead>
      <tbody>' . self::htmlItemsRows($items) . '</tbody>
    </table>
  </div>

  <div class="lower-grid">
    <div class="lower-left">
      <div class="section-block">
        <div class="section-block-title">Terms &amp; Conditions</div>
        <div class="section-block-content">' . $termsHtml . '</div>
      </div>
      ' . $payDetails . '
    </div>
    <div class="lower-right">
      <table class="totals-table">
        <tr><td>Subtotal</td><td class="value">' . self::money((float)$inv['amount']) . '</td></tr>
        ' . $gst . $discountRow . '
        <tr class="grand-total-row"><td>Grand Total</td><td class="value">' . self::money((float)$inv['total_amount']) . '</td></tr>
      </table>
      <div class="signature-wrapper">
        <div class="signature-name">' . $sigVal . '</div>
        <div class="signature-line">Authorized Signatory</div>
      </div>
    </div>
  </div>

</div>

<div class="summary-row">
  <div class="hl-blocks">
    <div class="hl-block accent">
      <div class="hl-block-title">Total Due</div>
      <div class="hl-block-val">' . self::money((float)$inv['total_amount']) . '</div>
    </div>
    <div class="hl-block light">
      <div class="hl-block-title">Invoice Date</div>
      <div class="hl-block-val">' . $invDate . '</div>
    </div>
    <div class="hl-block dark">
      <div class="hl-block-title">Invoice No</div>
      <div class="hl-block-val">' . htmlspecialchars($inv['invoice_no']) . '</div>
    </div>
  </div>
  <div class="summary-right">
    <div class="summary-meta">Invoice: <strong>' . htmlspecialchars($inv['invoice_no']) . '</strong></div>
    <div class="summary-meta">Date: <strong>' . $invDate . '</strong></div>
    <div class="thank-you">Thank You For Your Business</div>
  </div>
</div>

<div class="footer-banner">
  <div class="footer-left">Thanks for your business!</div>
  <div class="footer-right">
    <div class="footer-contact-item">&#128205; ' . htmlspecialchars($fr['branch'] ?? 'India') . '</div>
    <div class="footer-contact-item">&#128222; ' . htmlspecialchars($fr['mobile_for_pay'] ?? '') . '</div>
  </div>
</div>

</div></body></html>';
    }

    private static function quotationHtml(array $qt, array $fr, array $cl): string {
        $items    = BillingCalculator::decodeItems($qt);
        $taxAmt   = (float)($qt['tax_amount'] ?? (($qt['amount'] ?? 0) * ($qt['tax_percent'] ?? 0) / 100));
        $discount = (float)($qt['discount_amount'] ?? 0);
        $logoUri  = self::logoDataUri($fr['co_logo'] ?? null);

        $logoHtml = $logoUri
            ? '<div class="brand-logo-wrapper"><img src="' . $logoUri . '" class="brand-logo-img"></div>'
            : '<div class="brand-logo-wrapper">'
              . '<svg viewBox="0 0 100 100" style="width:34px;height:34px;fill:none;">'
              . '<circle cx="50" cy="50" r="42" fill="rgba(255,255,255,0.15)"></circle>'
              . '<path d="M 68 35 C 50 20, 28 35, 34 52 C 38 65, 62 65, 66 52 C 68 45, 58 42, 50 45" stroke="#ffffff" stroke-width="8" stroke-linecap="round"></path>'
              . '</svg></div>';

        $gst         = self::htmlGstRows((float)($qt['tax_percent'] ?? 0), $taxAmt);
        $discountRow = self::htmlDiscountRow($discount);
        $termsHtml   = self::formatTermsHtml(self::terms($qt, 'quotation'));
        $sigVal      = htmlspecialchars($fr['co_name'] ?? 'Authorized Signatory');
        $issueDate   = date('d M Y', strtotime($qt['created_at']));
        $validDate   = $qt['valid_until'] ? date('d M Y', strtotime($qt['valid_until'])) : 'Further Notice';

        return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
<title>Quotation ' . htmlspecialchars($qt['quotation_no']) . '</title>
<style>' . self::css('quotation') . '</style></head><body><div class="page">

<div class="header-band">
  <div class="header-company">
    ' . $logoHtml . '
    <div>
      <div class="brand-name">' . htmlspecialchars($fr['co_name']) . '</div>
      <div class="brand-tagline">No.1 Audit Firm &amp; Consulting Network</div>
      <div class="brand-contact">' . htmlspecialchars($fr['email_preferred'] ?? '') . '<br>www.ennkha.com</div>
    </div>
  </div>
  <div class="header-doc">
    <div class="doc-title-label">QUOTATION</div>
    <div class="doc-meta">
      <div class="doc-meta-row">No: <span class="doc-meta-val">' . htmlspecialchars($qt['quotation_no']) . '</span></div>
      <div class="doc-meta-row">Date: <span class="doc-meta-val">' . $issueDate . '</span></div>
      <div class="doc-meta-row">Valid: <span class="doc-meta-val">' . $validDate . '</span></div>
    </div>
  </div>
</div>

<div class="info-strip">
  <div class="info-strip-item">
    <span class="info-strip-label">Quotation No</span>
    <span class="info-strip-val">' . htmlspecialchars($qt['quotation_no']) . '</span>
  </div>
  <div class="info-strip-item">
    <span class="info-strip-label">Date Issued</span>
    <span class="info-strip-val">' . $issueDate . '</span>
  </div>
  <div class="info-strip-item">
    <span class="info-strip-label">Valid Until</span>
    <span class="info-strip-val">' . $validDate . '</span>
  </div>
  <div class="info-strip-item" style="text-align:right;">
    <span class="info-strip-label">Solution Manager</span>
    <span class="info-strip-val">' . htmlspecialchars($fr['co_name']) . '</span>
  </div>
</div>

<div class="doc-body">

  <div class="parties-row">
    <div class="party-card">
      <div class="party-card-label">Prepared For</div>
      <div class="party-name">' . htmlspecialchars($cl['name']) . '</div>
      <div class="party-detail">
        Ref: ' . htmlspecialchars($cl['client_ref_no']) . '<br>'
        . ($cl['address_line1'] ? htmlspecialchars($cl['address_line1']) . '<br>' : '')
        . ($cl['pan']           ? 'PAN: ' . htmlspecialchars($cl['pan']) . '<br>' : '')
        . ($cl['gst']           ? 'GSTIN: ' . htmlspecialchars($cl['gst'])        : '') . '
      </div>
    </div>
    <div class="party-card">
      <div class="party-card-label">Prepared By</div>
      <div class="party-name">' . htmlspecialchars($fr['co_name']) . '</div>
      <div class="party-detail">
        Email: ' . htmlspecialchars($fr['email_preferred']) . '<br>
        Mobile: ' . htmlspecialchars($fr['mobile_for_pay'] ?? '—') . '<br>
        Status: <span class="party-status">' . htmlspecialchars($qt['status']) . '</span>
      </div>
    </div>
  </div>

  <div class="items-table-wrapper">
    <table class="items-table">
      <thead><tr>
        <th style="width:5%">#</th>
        <th style="width:26%">Service</th>
        <th>Description</th>
        <th class="right" style="width:13%">Price</th>
        <th class="center" style="width:7%">Qty</th>
        <th class="center" style="width:9%">GST</th>
        <th class="right" style="width:14%">Total</th>
      </tr></thead>
      <tbody>' . self::htmlItemsRows($items) . '</tbody>
    </table>
  </div>

  <div class="lower-grid">
    <div class="lower-left">
      <div class="section-block">
        <div class="section-block-title">Terms &amp; Conditions</div>
        <div class="section-block-content">' . $termsHtml . '</div>
      </div>
    </div>
    <div class="lower-right">
      <table class="totals-table">
        <tr><td>Subtotal</td><td class="value">' . self::money((float)$qt['amount']) . '</td></tr>
        ' . $gst . $discountRow . '
        <tr class="grand-total-row"><td>Grand Total</td><td class="value">' . self::money((float)$qt['total_amount']) . '</td></tr>
      </table>
      <div class="signature-wrapper">
        <div class="signature-name">' . $sigVal . '</div>
        <div class="signature-line">Authorized Signatory</div>
      </div>
    </div>
  </div>

</div>

<div class="summary-row">
  <div class="hl-blocks">
    <div class="hl-block accent">
      <div class="hl-block-title">Valid Until</div>
      <div class="hl-block-val">' . ($qt['valid_until'] ? date('d M Y', strtotime($qt['valid_until'])) : 'Open') . '</div>
    </div>
    <div class="hl-block light">
      <div class="hl-block-title">Quotation Date</div>
      <div class="hl-block-val">' . $issueDate . '</div>
    </div>
    <div class="hl-block dark">
      <div class="hl-block-title">Quotation No</div>
      <div class="hl-block-val">' . htmlspecialchars($qt['quotation_no']) . '</div>
    </div>
  </div>
  <div class="summary-right">
    <div class="summary-meta">Quotation: <strong>' . htmlspecialchars($qt['quotation_no']) . '</strong></div>
    <div class="summary-meta">Date: <strong>' . $issueDate . '</strong></div>
    <div class="thank-you">Thank You For Your Business</div>
  </div>
</div>

<div class="footer-banner">
  <div class="footer-left">Thanks for your business!</div>
  <div class="footer-right">
    <div class="footer-contact-item">&#128205; ' . htmlspecialchars($fr['branch'] ?? 'India') . '</div>
    <div class="footer-contact-item">&#128222; ' . htmlspecialchars($fr['mobile_for_pay'] ?? '') . '</div>
  </div>
</div>

</div></body></html>';
    }

    // ═══════════════════════════════════════════════════════════════════════
    //  TCPDF — PDF download
    // ═══════════════════════════════════════════════════════════════════════

    private static function makeTcpdf(string $title): object {
        require_once self::tcpdfPath();
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('EnnKha');
        $pdf->SetTitle($title);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(true, 8);
        $pdf->AddPage();
        $pdf->SetFont('dejavusans', '', 9.5);
        return $pdf;
    }

    private static function writeTcpdfBottom(object $pdf, string $bottomHtml, string $footerHtml, float $anchorY = 206, float $footerY = 284): void {
        if ($pdf->GetY() <= $anchorY) {
            $pdf->SetY($anchorY);
        } else {
            $pdf->AddPage();
            $pdf->SetY(min($anchorY, 190));
        }

        $pdf->writeHTML($bottomHtml, true, false, true, false, '');

        if ($pdf->GetY() > ($footerY - 2)) {
            $pdf->AddPage();
        }

        $pdf->SetAutoPageBreak(false, 0);
        $pdf->SetY($footerY);
        $pdf->writeHTML($footerHtml, true, false, true, false, '');
        $pdf->SetAutoPageBreak(true, 8);
    }

    private static function tcpdfCss(string $theme = 'invoice'): string {
        $primary = $theme === 'quotation' ? '#15803d' : '#1d4ed8';
        $primaryDark = $theme === 'quotation' ? '#14532d' : '#1e3a8a';
        $border = $theme === 'quotation' ? '#dcfce7' : '#dbeafe';

        return '
        body  { font-family:outfit, dejavusans; font-size:9.5px; color:#334155; font-weight:400; }
        table { font-size:9.5px; margin:0; padding:0; }
        .brand { font-size:13px; font-weight:500; color:#ffffff; }
        .sub   { font-size:8px; color:#ffffff; opacity:0.95; }
        .dtype { font-size:18px; font-weight:500; color:#475569; }
        .dno   { font-size:9px; color:#64748b; }
        .dmeta { font-size:8px; color:#64748b; }
        .plbl  { font-size:7.5px; color:' . $primary . '; font-weight:500; }
        .pnm   { font-size:10px; font-weight:500; color:' . $primaryDark . '; }
        .pln   { font-size:8px; color:#475569; }
        .th    { font-size:9px; font-weight:500; color:#ffffff; padding:5px 6px; }
        .td    { font-size:9px; padding:6px 6px; border-bottom:1px solid ' . $border . '; }
        .foot  { font-size:8.5px; color:#ffffff; }
        ';
    }

    private static function tcpdfGstRows(float $taxPercent, float $taxAmount): string {
        if ($taxPercent <= 0) return '';
        $h = $taxAmount / 2; $r = $taxPercent / 2;
        return '<tr><td style="padding:3px 5px;color:#64748b;">CGST ('.$r.'%)</td>'
             . '<td style="padding:3px 5px;text-align:right;font-weight:500;">&#8377;'.number_format($h,2).'</td></tr>'
             . '<tr><td style="padding:3px 5px;color:#64748b;">SGST ('.$r.'%)</td>'
             . '<td style="padding:3px 5px;text-align:right;font-weight:500;">&#8377;'.number_format($h,2).'</td></tr>';
    }

    private static function tcpdfHeader(array $fr, string $docType, string $logoHtml, string $theme = 'invoice'): string {
        $primary = $theme === 'quotation' ? '#15803d' : '#1d4ed8';
        return '<tr><td>'
             . '<table width="100%" cellspacing="0" cellpadding="14"><tr>'
             . '<td width="60%" style="background-color:' . $primary . ';color:#ffffff;vertical-align:middle;">'
             . '<table width="100%" cellspacing="0" cellpadding="2"><tr>'
             . '<td width="18%" valign="middle">' . $logoHtml . '</td>'
             . '<td width="82%" valign="middle" style="padding-left:6px;">'
             . '<span class="brand">' . htmlspecialchars($fr['co_name']) . '</span><br/>'
             . '<span class="sub">No.1 Audit Firm &amp; Consulting Network</span>'
             . '</td>'
             . '</tr></table>'
             . '</td>'
             . '<td width="40%" style="background-color:#f1f5f9;text-align:right;vertical-align:middle;">'
             . '<span class="dtype">' . $docType . '</span><br/>'
             . '<span class="dmeta">' . htmlspecialchars($fr['email_preferred'] ?? '') . '</span><br/>'
             . '<span class="dmeta">www.ennkha.com</span>'
             . '</td>'
             . '</tr></table>'
             . '</td></tr>';
    }

    private static function tcpdfParties(array $cl, array $fr, string $label1, string $label2, string $theme = 'invoice'): string {
        $lightBg = $theme === 'quotation' ? '#f0fdf4' : '#eff6ff';
        $border = $theme === 'quotation' ? '#86efac' : '#3b82f6';
        return '<table width="100%" cellspacing="0" cellpadding="0"><tr>'
             . '<td width="49%" valign="top" style="background-color:' . $lightBg . ';border:1px solid ' . $border . ';padding:6px;">'
             . '<div class="plbl">' . $label1 . '</div>'
             . '<div class="pnm">' . htmlspecialchars($cl['name']) . '</div>'
             . '<div class="pln">Ref: ' . htmlspecialchars($cl['client_ref_no']) . '</div>'
             . ($cl['address_line1'] ? '<div class="pln">' . htmlspecialchars($cl['address_line1']) . '</div>' : '')
             . ($cl['pan'] ? '<div class="pln">PAN: ' . htmlspecialchars($cl['pan']) . '</div>' : '')
             . ($cl['gst'] ? '<div class="pln">GSTIN: ' . htmlspecialchars($cl['gst']) . '</div>' : '')
             . '</td>'
             . '<td width="2%"></td>'
             . '<td width="49%" valign="top" style="background-color:' . $lightBg . ';border:1px solid ' . $border . ';padding:6px;">'
             . '<div class="plbl">' . $label2 . '</div>'
             . '<div class="pnm">' . htmlspecialchars($fr['co_name']) . '</div>'
             . '<div class="pln">Email: ' . htmlspecialchars($fr['email_preferred']) . '</div>'
             . ($fr['mobile_for_pay'] ? '<div class="pln">Mobile: ' . htmlspecialchars($fr['mobile_for_pay']) . '</div>' : '')
             . '</td></tr></table>';
    }

    private static function tcpdfItems(array $items, string $theme = 'invoice'): string {
        $primary = $theme === 'quotation' ? '#15803d' : '#1d4ed8';
        $border = $theme === 'quotation' ? '#dcfce7' : '#dbeafe';
        $rows = '';
        foreach ($items as $idx => $item) {
            $amount = (float)($item['amount'] ?? ((float)($item['quantity'] ?? 1) * (float)($item['rate'] ?? 0)));
            $taxAmount = (float)($item['tax_amount'] ?? ($amount * (float)($item['tax_percent'] ?? 0) / 100));
            $lineTotal = (float)($item['total_amount'] ?? ($amount + $taxAmount));
            $rows .= '<tr>'
                 . '<td class="td" style="border-bottom:1px solid ' . $border . ';">' . ($idx + 1) . '</td>'
                 . '<td class="td" style="border-bottom:1px solid ' . $border . ';font-weight:500;">' . htmlspecialchars($item['service_name'] ?? 'Service') . '</td>'
                 . '<td class="td" style="border-bottom:1px solid ' . $border . ';color:#64748b;">' . nl2br(htmlspecialchars($item['description'] ?? '')) . '</td>'
                 . '<td class="td" style="border-bottom:1px solid ' . $border . ';text-align:right;">&#8377;' . number_format((float)($item['rate'] ?? 0),2) . '</td>'
                 . '<td class="td" style="border-bottom:1px solid ' . $border . ';text-align:center;">' . number_format((float)($item['quantity'] ?? 1),2) . '</td>'
                 . '<td class="td" style="border-bottom:1px solid ' . $border . ';text-align:center;">' . number_format((float)($item['tax_percent'] ?? 0),2) . '%</td>'
                 . '<td class="td" style="border-bottom:1px solid ' . $border . ';text-align:right;font-weight:500;">&#8377;' . number_format($lineTotal,2) . '</td>'
                 . '</tr>';
        }

        return '<table width="100%" cellspacing="0" cellpadding="4">'
             . '<thead><tr style="background-color:' . $primary . ';color:#ffffff;">'
             . '<th class="th" width="6%"  style="text-align:left;">#</th>'
             . '<th class="th" width="24%" style="text-align:left;">Service</th>'
             . '<th class="th" width="24%" style="text-align:left;">Description</th>'
             . '<th class="th" width="14%" style="text-align:right;">Price</th>'
             . '<th class="th" width="8%" style="text-align:center;">Qty</th>'
             . '<th class="th" width="10%" style="text-align:center;">GST</th>'
             . '<th class="th" width="14%" style="text-align:right;">Total</th>'
             . '</tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    private static function tcpdfTotals(float $sub, string $gstRows, float $discount, float $total, string $theme = 'invoice'): string {
        $primary = $theme === 'quotation' ? '#15803d' : '#1d4ed8';
        $discountRow = $discount > 0
            ? '<tr><td style="padding:3px 5px;color:#64748b;">Discount</td><td style="padding:3px 5px;text-align:right;font-weight:500;">- &#8377;' . number_format($discount,2) . '</td></tr>'
            : '';
        return '<table width="100%" cellspacing="0" cellpadding="0">'
             . '<tr><td width="100%">'
             . '<table width="100%" cellspacing="0" cellpadding="3">'
             . '<tr><td style="padding:3px 5px;color:#64748b;">Sub Total</td>'
             . '<td style="padding:3px 5px;text-align:right;font-weight:500;">&#8377;' . number_format($sub,2) . '</td></tr>'
             . $gstRows
             . $discountRow
             . '<tr style="background-color:' . $primary . ';color:#ffffff;">'
             . '<td style="font-size:9.5px;font-weight:500;padding:5px;color:#ffffff;">Total Amount</td>'
             . '<td style="font-size:9.5px;font-weight:500;text-align:right;padding:5px;color:#ffffff;">&#8377;' . number_format($total,2) . '</td>'
             . '</tr></table>'
             . '</td></tr></table>';
    }

    private static function tcpdfHighlightBlocks(string $title1, string $val1, string $title2, string $val2, string $title3, string $val3, string $theme = 'invoice'): string {
        $bg1 = $theme === 'quotation' ? '#16a34a' : '#3b82f6';
        $fg1 = '#ffffff';
        $bg2 = $theme === 'quotation' ? '#dcfce7' : '#dbeafe';
        $fg2 = $theme === 'quotation' ? '#14532d' : '#1e3a8a';
        $bg3 = $theme === 'quotation' ? '#14532d' : '#1e3a8a';
        $fg3 = '#ffffff';

        return '<table width="100%" cellspacing="0" cellpadding="0" style="margin-top:6px;"><tr>'
             . '<td width="55%">'
             . '<table cellspacing="4" cellpadding="4">'
             . '<tr>'
             . '<td width="32%" style="background-color:' . $bg1 . ';color:' . $fg1 . ';text-align:center;border-radius:4px;">'
             . '<span style="font-size:7px;text-transform:uppercase;">' . $title1 . '</span><br/>'
             . '<span style="font-size:9px;font-weight:500;">' . $val1 . '</span>'
             . '</td>'
             . '<td width="36%" style="background-color:' . $bg2 . ';color:' . $fg2 . ';text-align:center;border-radius:4px;">'
             . '<span style="font-size:7px;text-transform:uppercase;">' . $title2 . '</span><br/>'
             . '<span style="font-size:9px;font-weight:500;">' . $val2 . '</span>'
             . '</td>'
             . '<td width="32%" style="background-color:' . $bg3 . ';color:' . $fg3 . ';text-align:center;border-radius:4px;">'
             . '<span style="font-size:7px;text-transform:uppercase;">' . $title3 . '</span><br/>'
             . '<span style="font-size:9px;font-weight:500;">' . $val3 . '</span>'
             . '</td>'
             . '</tr>'
             . '</table>'
             . '</td>'
             . '<td width="45%" style="text-align:right;padding-top:2px;">'
             . '<span style="font-size:8px;color:#64748b;">No: ' . htmlspecialchars($val3) . '</span><br/>'
             . '<span style="font-size:8px;color:#64748b;">Date: ' . htmlspecialchars($val2) . '</span><br/>'
             . '<span style="font-size:9.5px;font-weight:500;color:#475569;text-transform:uppercase;">THANK YOU FOR YOUR BUSINESS</span>'
             . '</td>'
             . '</tr></table>';
    }

    private static function tcpdfFooter(string $theme = 'invoice', string $branch = '', string $mobile = ''): string {
        $primaryDark = $theme === 'quotation' ? '#14532d' : '#1e3a8a';
        return '<table width="100%" cellspacing="0" cellpadding="10" style="background-color:' . $primaryDark . ';color:#ffffff;margin:0;padding:0;"><tr>'
             . '<td class="foot" style="color:#ffffff;font-weight:500;width:50%;vertical-align:middle;">Thanks for your business!</td>'
             . '<td class="foot" style="text-align:right;color:#ffffff;width:50%;vertical-align:middle;">Branch: ' . htmlspecialchars($branch ? $branch : 'India') . ' &nbsp;&nbsp;&nbsp; Mob: ' . htmlspecialchars($mobile) . '</td>'
             . '</tr></table>';
    }

    private static function invoiceTcpdf(array $inv, array $fr, array $cl): string {
        $pdf     = self::makeTcpdf('Invoice ' . $inv['invoice_no']);
        $items   = BillingCalculator::decodeItems($inv);
        $discount = (float)($inv['discount_amount'] ?? 0);
        $logoUri = self::logoDataUri($fr['co_logo'] ?? null);
        
        $logoHtml = $logoUri
            ? '<img src="'.$logoUri.'" width="32" height="32">'
            : '<span style="font-size:14px;font-weight:500;color:#ffffff;background-color:rgba(255,255,255,0.25);padding:4px;">'.htmlspecialchars(strtoupper(substr($fr['alpha_code'] ?? 'EK', 0, 3))).'</span>';

        $gstRows = self::tcpdfGstRows($inv['tax_percent'] ?? 0, $inv['tax_amount'] ?? 0);

        $primary = '#1d4ed8';
        $termsTcpdf = self::formatTermsHtml(self::terms($inv, 'invoice'));

        $payBox = '';
        if ($fr['bank_account_no'] || $fr['ifsc']) {
            $upi = $fr['mobile_for_pay']
                ? '<tr><td style="font-size:8px;color:#475569;">UPI/Mobile: <span style="font-weight:500;color:#1e293b;">' . htmlspecialchars($fr['mobile_for_pay']) . '</span></td></tr>'
                : '';
            $payBox = '<table width="100%" cellspacing="0" cellpadding="5" style="background-color:#f8fafc;border:1px solid #cbd5e1;">'
                    . '<tr><td style="font-size:9px;font-weight:500;color:' . $primary . ';">PAYMENT METHOD</td></tr>'
                    . '<tr><td style="font-size:8px;color:#475569;">Bank: <span style="font-weight:500;color:#1e293b;">' . htmlspecialchars($fr['branch'] ?? '') . '</span></td></tr>'
                    . '<tr><td style="font-size:8px;color:#475569;">Account: <span style="font-weight:500;color:#1e293b;">' . htmlspecialchars($fr['bank_account_no'] ?? '') . '</span></td></tr>'
                    . '<tr><td style="font-size:8px;color:#475569;">IFSC: <span style="font-weight:500;color:#1e293b;">' . htmlspecialchars($fr['ifsc'] ?? '') . '</span></td></tr>'
                    . $upi
                    . '</table>';
        }

        $lowerGrid = '<table width="100%" cellspacing="0" cellpadding="0"><tr>'
                   . '<td width="53%" valign="top">'
                   . '<table width="100%" cellspacing="0" cellpadding="5" style="background-color:#f8fafc;border:1px solid #cbd5e1;">'
                   . '<tr><td style="font-size:9.5px;font-weight:500;color:' . $primary . ';">TERMS &amp; CONDITIONS</td></tr>'
                   . '<tr><td style="font-size:8px;color:#64748b;">' . $termsTcpdf . '</td></tr>'
                   . '</table>'
                   . $payBox
                   . '</td>'
                   . '<td width="7%"></td>'
                   . '<td width="40%" valign="top" style="text-align:right;">'
                   . self::tcpdfTotals((float)$inv['amount'], $gstRows, $discount, (float)$inv['total_amount'], 'invoice')
                   . '<br/><br/>'
                   . '<span style="font-size:10px;font-weight:500;color:' . $primary . ';font-style:italic;">' . htmlspecialchars($fr['co_name']) . '</span><br/>'
                   . '<span style="font-size:8px;color:#64748b;border-top:1px solid #cbd5e1;padding-top:2px;">Authorized Signatory</span>'
                   . '</td>'
                   . '</tr></table>';

        $verticalSpacer = '<table cellspacing="0" cellpadding="0"><tr><td height="6"></td></tr></table>';

        // Split into parts so the bottom section can be anchored without overlapping flowing content.
        $headerHtml = '<style>'.self::tcpdfCss('invoice').'</style>'
                    . '<table width="100%" cellspacing="0" cellpadding="0" border="0">'
                    . self::tcpdfHeader($fr, 'INVOICE', $logoHtml, 'invoice')
                    . '</table>';

        $bodyHtml = '<style>'.self::tcpdfCss('invoice').'</style>'
                  . '<table width="100%" cellspacing="0" cellpadding="0"><tr>'
                  . '  <td width="5%"></td>'
                  . '  <td width="90%">'
                  . $verticalSpacer
                  . '      <table width="100%" cellspacing="0" cellpadding="0" style="margin-top:4px;"><tr>'
                  . '        <td width="60%" valign="middle">'
                  . '          <span style="font-size:10.5px;font-weight:500;color:' . $primary . ';text-transform:uppercase;">Payment Info</span><br/>'
                  . '          <span style="font-size:9px;color:#64748b;">Account No : <span style="font-weight:500;color:#1e293b;">' . htmlspecialchars($fr['bank_account_no'] ?? '—') . '</span></span><br/>'
                  . '          <span style="font-size:9px;color:#64748b;">A/C Name : <span style="font-weight:500;color:#1e293b;">' . htmlspecialchars($fr['co_name'] ?? '—') . '</span></span><br/>'
                  . '          <span style="font-size:9px;color:#64748b;">Branch Name : <span style="font-weight:500;color:#1e293b;">' . htmlspecialchars($fr['branch'] ?? '—') . '</span></span>'
                  . '        </td>'
                  . '        <td width="40%" valign="middle" style="text-align:right;">'
                  . '          <span style="font-size:9px;color:#64748b;text-transform:uppercase;font-weight:500;">Solution Manager</span><br/>'
                  . '          <span style="font-size:11px;font-weight:500;color:#334155;">' . htmlspecialchars($fr['co_name']) . '</span>'
                  . '        </td>'
                  . '      </tr></table>'
                  . $verticalSpacer
                  . self::tcpdfParties($cl, $fr, 'BILLED TO', 'ISSUED BY', 'invoice')
                  . $verticalSpacer
                  . self::tcpdfItems($items, 'invoice')
                  . '    </td>'
                  . '    <td width="5%"></td>'
                  . '  </tr></table>';

        $bottomHtml = '<style>'.self::tcpdfCss('invoice').'</style>'
                    . '<table width="100%" cellspacing="0" cellpadding="0"><tr>'
                    . '  <td width="5%"></td>'
                    . '  <td width="90%">'
                    . $lowerGrid
                    . $verticalSpacer
                    . self::tcpdfHighlightBlocks('Total Due', '₹'.number_format($inv['total_amount'],2), 'Invoice Date', date('d M Y', strtotime($inv['created_at'])), 'Invoice No', $inv['invoice_no'], 'invoice')
                    . '    </td>'
                    . '    <td width="5%"></td>'
                    . '  </tr></table>';
        $footerHtml = '<style>'.self::tcpdfCss('invoice').'</style>'
                    . self::tcpdfFooter('invoice', $fr['branch'] ?? '', $fr['mobile_for_pay'] ?? '');

        $pdf->writeHTML($headerHtml, true, false, true, false, '');
        $pdf->writeHTML($bodyHtml, true, false, true, false, '');
        self::writeTcpdfBottom($pdf, $bottomHtml, $footerHtml, 184);

        return $pdf->Output('', 'S');
    }

    private static function quotationTcpdf(array $qt, array $fr, array $cl): string {
        $pdf     = self::makeTcpdf('Quotation ' . $qt['quotation_no']);
        $items   = BillingCalculator::decodeItems($qt);
        $discount = (float)($qt['discount_amount'] ?? 0);
        $logoUri = self::logoDataUri($fr['co_logo'] ?? null);
        
        $logoHtml = $logoUri
            ? '<img src="'.$logoUri.'" width="32" height="32">'
            : '<span style="font-size:14px;font-weight:500;color:#ffffff;background-color:rgba(255,255,255,0.25);padding:4px;">'.htmlspecialchars(strtoupper(substr($fr['alpha_code'] ?? 'EK', 0, 3))).'</span>';

        $taxAmt  = (float)($qt['tax_amount'] ?? (($qt['amount'] ?? 0) * ($qt['tax_percent'] ?? 0) / 100));
        $gstRows = self::tcpdfGstRows($qt['tax_percent'] ?? 0, $taxAmt);

        $primary = '#15803d';
        $termsTcpdf = self::formatTermsHtml(self::terms($qt, 'quotation'));

        $lowerGrid = '<table width="100%" cellspacing="0" cellpadding="0"><tr>'
                   . '<td width="53%" valign="top">'
                   . '<table width="100%" cellspacing="0" cellpadding="5" style="background-color:#f8fafc;border:1px solid #cbd5e1;">'
                   . '<tr><td style="font-size:9.5px;font-weight:500;color:' . $primary . ';">TERMS &amp; CONDITIONS</td></tr>'
                   . '<tr><td style="font-size:8.5px;color:#64748b;">' . $termsTcpdf . '</td></tr>'
                   . '</table>'
                   . '</td>'
                   . '<td width="7%"></td>'
                   . '<td width="40%" valign="top" style="text-align:right;">'
                   . self::tcpdfTotals((float)$qt['amount'], $gstRows, $discount, (float)$qt['total_amount'], 'quotation')
                   . '<br/><br/><br/>'
                   . '<span style="font-size:10px;font-weight:500;color:' . $primary . ';font-style:italic;">' . htmlspecialchars($fr['co_name']) . '</span><br/>'
                   . '<span style="font-size:8px;color:#64748b;border-top:1px solid #cbd5e1;padding-top:2px;">Authorized Signatory</span>'
                   . '</td>'
                   . '</tr></table>';

        $verticalSpacer = '<table cellspacing="0" cellpadding="0"><tr><td height="6"></td></tr></table>';

        // Split into parts so the bottom section can be anchored without overlapping flowing content.
        $headerHtml = '<style>'.self::tcpdfCss('quotation').'</style>'
                    . '<table width="100%" cellspacing="0" cellpadding="0" border="0">'
                    . self::tcpdfHeader($fr, 'QUOTATION', $logoHtml, 'quotation')
                    . '</table>';

        $bodyHtml = '<style>'.self::tcpdfCss('quotation').'</style>'
                  . '<table width="100%" cellspacing="0" cellpadding="0"><tr>'
                  . '  <td width="5%"></td>'
                  . '  <td width="90%">'
                  . $verticalSpacer
                  . '      <table width="100%" cellspacing="0" cellpadding="0" style="margin-top:6px;"><tr>'
                  . '        <td width="60%" valign="middle">'
                  . '          <span style="font-size:10.5px;font-weight:500;color:' . $primary . ';text-transform:uppercase;">Quotation Info</span><br/>'
                  . '          <span style="font-size:9px;color:#64748b;">Quotation No : <span style="font-weight:500;color:#1e293b;">' . htmlspecialchars($qt['quotation_no']) . '</span></span><br/>'
                  . '          <span style="font-size:9px;color:#64748b;">Date Issued : <span style="font-weight:500;color:#1e293b;">' . date('d M Y', strtotime($qt['created_at'])) . '</span></span><br/>'
                  . '          <span style="font-size:9px;color:#64748b;">Valid Until : <span style="font-weight:500;color:#1e293b;">' . ($qt['valid_until'] ? date('d M Y', strtotime($qt['valid_until'])) : 'Further Notice') . '</span></span>'
                  . '        </td>'
                  . '        <td width="40%" valign="middle" style="text-align:right;">'
                  . '          <span style="font-size:9px;color:#64748b;text-transform:uppercase;font-weight:500;">Solution Manager</span><br/>'
                  . '          <span style="font-size:11px;font-weight:500;color:#334155;">' . htmlspecialchars($fr['co_name']) . '</span>'
                  . '        </td>'
                  . '      </tr></table>'
                  . $verticalSpacer
                  . self::tcpdfParties($cl, $fr, 'PREPARED FOR', 'PREPARED BY', 'quotation')
                  . $verticalSpacer
                  . self::tcpdfItems($items, 'quotation')
                  . '    </td>'
                  . '    <td width="5%"></td>'
                  . '  </tr></table>';

        $bottomHtml = '<style>'.self::tcpdfCss('quotation').'</style>'
                    . '<table width="100%" cellspacing="0" cellpadding="0"><tr>'
                    . '  <td width="5%"></td>'
                    . '  <td width="90%">'
                    . $lowerGrid
                    . $verticalSpacer
                    . self::tcpdfHighlightBlocks('Valid Until', ($qt['valid_until'] ? date('d M Y', strtotime($qt['valid_until'])) : 'Open'), 'Quotation Date', date('d M Y', strtotime($qt['created_at'])), 'Quotation No', $qt['quotation_no'], 'quotation')
                    . '    </td>'
                    . '    <td width="5%"></td>'
                    . '  </tr></table>';
        $footerHtml = '<style>'.self::tcpdfCss('quotation').'</style>'
                    . self::tcpdfFooter('quotation', $fr['branch'] ?? '', $fr['mobile_for_pay'] ?? '');

        $pdf->writeHTML($headerHtml, true, false, true, false, '');
        $pdf->writeHTML($bodyHtml, true, false, true, false, '');
        self::writeTcpdfBottom($pdf, $bottomHtml, $footerHtml, 214);

        return $pdf->Output('', 'S');
    }
}
