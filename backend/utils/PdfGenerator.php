<?php
class PdfGenerator {
    /**
     * Returns HTML for invoice — used when TCPDF is not available.
     * When TCPDF is present (backend/libs/tcpdf/tcpdf.php), this class
     * should generate proper PDF binary. For now, returns HTML string
     * that can be printed/saved as PDF from browser.
     */
    public static function invoice(array $invoice, array $franchise, array $client): string {
        $tcpdfPath = __DIR__ . '/../libs/tcpdf/tcpdf.php';
        if (file_exists($tcpdfPath)) {
            return self::invoiceTcpdf($invoice, $franchise, $client);
        }
        return self::invoiceHtml($invoice, $franchise, $client);
    }

    public static function quotation(array $quotation, array $franchise, array $client): string {
        $tcpdfPath = __DIR__ . '/../libs/tcpdf/tcpdf.php';
        if (file_exists($tcpdfPath)) {
            return self::quotationTcpdf($quotation, $franchise, $client);
        }
        return self::quotationHtml($quotation, $franchise, $client);
    }

    private static function invoiceHtml(array $inv, array $fr, array $cl): string {
        $logoHtml = $fr['co_logo']
            ? '<img src="' . htmlspecialchars($fr['co_logo']) . '" style="height:60px;">'
            : '';
        $gstBreakdown = '';
        if ($inv['tax_percent'] > 0) {
            $half = $inv['tax_amount'] / 2;
            $gstBreakdown = '<tr><td>CGST (' . ($inv['tax_percent']/2) . '%)</td><td>₹' . number_format($half, 2) . '</td></tr>
                             <tr><td>SGST (' . ($inv['tax_percent']/2) . '%)</td><td>₹' . number_format($half, 2) . '</td></tr>';
        }
        return '<!DOCTYPE html><html><head><meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; color: #1e293b; margin: 40px; }
            .header { display: flex; justify-content: space-between; border-bottom: 2px solid #0052ff; padding-bottom: 16px; margin-bottom: 24px; }
            .co-name { font-size: 22px; font-weight: 700; color: #0052ff; }
            .invoice-title { font-size: 28px; font-weight: 700; color: #0052ff; text-align: right; }
            .invoice-no { font-size: 14px; color: #475569; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th { background: #0052ff; color: white; padding: 10px; text-align: left; }
            td { padding: 10px; border-bottom: 1px solid #e2e8f0; }
            .totals-table { width: 320px; margin-left: auto; }
            .totals-table td { border: none; padding: 6px 10px; }
            .grand-total { font-size: 18px; font-weight: 700; color: #0052ff; border-top: 2px solid #0052ff !important; }
            .footer { border-top: 1px solid #e2e8f0; margin-top: 40px; padding-top: 16px; text-align: center; font-size: 12px; color: #94a3b8; }
            .badge { display: inline-block; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; }
            .paid { background: #d1fae5; color: #065f46; }
            .unpaid { background: #fee2e2; color: #991b1b; }
        </style></head><body>
        <div class="header">
            <div>' . $logoHtml . '<div class="co-name">' . htmlspecialchars($fr['co_name']) . '</div>
                <div style="font-size:13px; color:#475569; margin-top:4px;">' . htmlspecialchars($fr['email_preferred'] ?? '') . '</div>
            </div>
            <div>
                <div class="invoice-title">INVOICE</div>
                <div class="invoice-no">' . htmlspecialchars($inv['invoice_no']) . '</div>
                <div class="invoice-no">Date: ' . date('d M Y', strtotime($inv['created_at'])) . '</div>
                <div class="invoice-no">Due: ' . ($inv['due_date'] ? date('d M Y', strtotime($inv['due_date'])) : 'N/A') . '</div>
                <span class="badge ' . ($inv['payment_status'] === 'paid' ? 'paid' : 'unpaid') . '">' . strtoupper($inv['payment_status']) . '</span>
            </div>
        </div>
        <div style="display:flex; gap:40px; margin-bottom:24px;">
            <div>
                <div style="font-size:12px; text-transform:uppercase; color:#94a3b8; font-weight:600; margin-bottom:8px;">Billed To</div>
                <div style="font-weight:600;">' . htmlspecialchars($cl['name']) . '</div>
                <div style="font-size:13px; color:#475569;">Ref: ' . htmlspecialchars($cl['client_ref_no']) . '</div>
                <div style="font-size:13px; color:#475569;">' . htmlspecialchars($cl['address_line1'] ?? '') . '</div>
                ' . ($cl['pan'] ? '<div style="font-size:13px; color:#475569;">PAN: ' . htmlspecialchars($cl['pan']) . '</div>' : '') . '
                ' . ($cl['gst'] ? '<div style="font-size:13px; color:#475569;">GST: ' . htmlspecialchars($cl['gst']) . '</div>' : '') . '
            </div>
        </div>
        <table>
            <thead><tr><th>#</th><th>Service</th><th>Description</th><th>Amount</th></tr></thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>' . htmlspecialchars($inv['service_type'] ?? '') . '</td>
                    <td>' . htmlspecialchars($inv['description'] ?? '') . '</td>
                    <td>₹' . number_format($inv['amount'], 2) . '</td>
                </tr>
            </tbody>
        </table>
        <table class="totals-table">
            <tr><td>Sub Total</td><td>₹' . number_format($inv['amount'], 2) . '</td></tr>
            ' . $gstBreakdown . '
            <tr class="grand-total"><td><strong>Total Amount</strong></td><td><strong>₹' . number_format($inv['total_amount'], 2) . '</strong></td></tr>
        </table>
        ' . (($fr['bank_account_no'] || $fr['ifsc']) ? '
        <div style="margin-top:32px; padding:16px; background:#eff4ff; border-radius:8px;">
            <div style="font-weight:600; margin-bottom:8px;">Payment Details</div>
            <div style="font-size:13px;">Bank: ' . htmlspecialchars($fr['branch'] ?? '') . '</div>
            <div style="font-size:13px;">Account No: ' . htmlspecialchars($fr['bank_account_no'] ?? '') . '</div>
            <div style="font-size:13px;">IFSC: ' . htmlspecialchars($fr['ifsc'] ?? '') . '</div>
            ' . ($fr['mobile_for_pay'] ? '<div style="font-size:13px;">UPI: ' . htmlspecialchars($fr['mobile_for_pay']) . '</div>' : '') . '
        </div>' : '') . '
        <div class="footer">EnnKha No.1 Audit Firm — Powered by EnnKha Franchise Network</div>
        </body></html>';
    }

    private static function quotationHtml(array $qt, array $fr, array $cl): string {
        $logoHtml = $fr['co_logo']
            ? '<img src="' . htmlspecialchars($fr['co_logo']) . '" style="height:60px;">'
            : '';
        $gstBreakdown = '';
        if ($qt['tax_percent'] > 0) {
            $taxAmt = ($qt['amount'] * $qt['tax_percent']) / 100;
            $half = $taxAmt / 2;
            $gstBreakdown = '<tr><td>CGST (' . ($qt['tax_percent']/2) . '%)</td><td>₹' . number_format($half, 2) . '</td></tr>
                             <tr><td>SGST (' . ($qt['tax_percent']/2) . '%)</td><td>₹' . number_format($half, 2) . '</td></tr>';
        }
        return '<!DOCTYPE html><html><head><meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; color: #1e293b; margin: 40px; }
            .header { display: flex; justify-content: space-between; border-bottom: 2px solid #0052ff; padding-bottom: 16px; margin-bottom: 24px; }
            .co-name { font-size: 22px; font-weight: 700; color: #0052ff; }
            .qt-title { font-size: 28px; font-weight: 700; color: #0052ff; text-align: right; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th { background: #0052ff; color: white; padding: 10px; text-align: left; }
            td { padding: 10px; border-bottom: 1px solid #e2e8f0; }
            .totals-table { width: 320px; margin-left: auto; }
            .totals-table td { border: none; padding: 6px 10px; }
            .grand-total { font-size: 18px; font-weight: 700; color: #0052ff; border-top: 2px solid #0052ff !important; }
            .footer { border-top: 1px solid #e2e8f0; margin-top: 40px; padding-top: 16px; text-align: center; font-size: 12px; color: #94a3b8; }
        </style></head><body>
        <div class="header">
            <div>' . $logoHtml . '<div class="co-name">' . htmlspecialchars($fr['co_name']) . '</div></div>
            <div>
                <div class="qt-title">QUOTATION</div>
                <div style="font-size:13px; color:#475569;">' . htmlspecialchars($qt['quotation_no']) . '</div>
                <div style="font-size:13px; color:#475569;">Date: ' . date('d M Y', strtotime($qt['created_at'])) . '</div>
                <div style="font-size:13px; color:#475569;">Valid Until: ' . ($qt['valid_until'] ? date('d M Y', strtotime($qt['valid_until'])) : 'N/A') . '</div>
            </div>
        </div>
        <div style="margin-bottom:24px;">
            <div style="font-weight:600;">' . htmlspecialchars($cl['name']) . '</div>
            <div style="font-size:13px; color:#475569;">Ref: ' . htmlspecialchars($cl['client_ref_no']) . '</div>
        </div>
        <table>
            <thead><tr><th>#</th><th>Service</th><th>Description</th><th>Amount</th></tr></thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>' . htmlspecialchars($qt['service_type'] ?? '') . '</td>
                    <td>' . htmlspecialchars($qt['description'] ?? '') . '</td>
                    <td>₹' . number_format($qt['amount'], 2) . '</td>
                </tr>
            </tbody>
        </table>
        <table class="totals-table">
            <tr><td>Sub Total</td><td>₹' . number_format($qt['amount'], 2) . '</td></tr>
            ' . $gstBreakdown . '
            <tr class="grand-total"><td><strong>Total</strong></td><td><strong>₹' . number_format($qt['total_amount'], 2) . '</strong></td></tr>
        </table>
        <div class="footer">EnnKha No.1 Audit Firm — Powered by EnnKha Franchise Network</div>
        </body></html>';
    }

    private static function invoiceTcpdf(array $inv, array $fr, array $cl): string {
        require_once __DIR__ . '/../libs/tcpdf/tcpdf.php';
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('EnnKha');
        $pdf->SetAuthor($fr['co_name']);
        $pdf->SetTitle('Invoice ' . $inv['invoice_no']);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();
        $html = self::invoiceHtml($inv, $fr, $cl);
        $pdf->writeHTML($html, true, false, true, false, '');
        return $pdf->Output('invoice.pdf', 'S');
    }

    private static function quotationTcpdf(array $qt, array $fr, array $cl): string {
        require_once __DIR__ . '/../libs/tcpdf/tcpdf.php';
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator('EnnKha');
        $pdf->SetAuthor($fr['co_name']);
        $pdf->SetTitle('Quotation ' . $qt['quotation_no']);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();
        $html = self::quotationHtml($qt, $fr, $cl);
        $pdf->writeHTML($html, true, false, true, false, '');
        return $pdf->Output('quotation.pdf', 'S');
    }
}
