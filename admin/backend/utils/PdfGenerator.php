<?php
class PdfGenerator
{

  private static function uploadImageDataUri(?string $fileUrl, array $fallbackFolders = []): string
  {
    if (!$fileUrl)
      return '';

    $rawPath = parse_url(trim($fileUrl), PHP_URL_PATH) ?: trim($fileUrl);
    $rawPath = str_replace('\\', '/', $rawPath);
    $rel = ltrim($rawPath, '/');

    // Most robust path extraction: keep everything after the last "files/" or "uploads/" marker.
    $filesPos = strripos($rel, 'files/');
    if ($filesPos !== false) {
      $rel = substr($rel, $filesPos + strlen('files/'));
    } else {
      $uploadsPos = strripos($rel, 'uploads/');
      if ($uploadsPos !== false) {
        $rel = substr($rel, $uploadsPos + strlen('uploads/'));
      } else {
        $prefixes = [
          rtrim(str_replace('\\', '/', UPLOAD_URL_PREFIX), '/') . '/',
          '/files/',
          'files/',
          '/uploads/',
          'uploads/',
        ];
        foreach ($prefixes as $prefix) {
          $normalizedPrefix = ltrim($prefix, '/');
          if (strpos($rel, $normalizedPrefix) === 0) {
            $rel = substr($rel, strlen($normalizedPrefix));
            break;
          }
        }
      }
    }

    $path = UPLOAD_PATH . ltrim($rel, '/');
    $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    if (!file_exists($path) || !is_readable($path)) {
      // Fallback for legacy/odd URLs: try file basename in configured upload folders.
      $name = basename($rawPath);
      if ($name === '' || $name === '.' || $name === '..')
        return '';
      foreach ($fallbackFolders as $folder) {
        $path = UPLOAD_PATH . trim($folder, '/\\') . '/' . $name;
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        if (file_exists($path) && is_readable($path)) {
          break;
        }
      }
      if (!file_exists($path) || !is_readable($path))
        return '';
    }
    $mime = mime_content_type($path) ?: 'image/jpeg';
    return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
  }

  private static function imageDataUriFromBlob($imageData, ?string $mime): string
  {
    if (is_resource($imageData)) {
      $imageData = stream_get_contents($imageData);
    }
    if (!is_string($imageData) || $imageData === '') {
      return '';
    }
    return 'data:' . ($mime ?: 'image/png') . ';base64,' . base64_encode($imageData);
  }

  private static function uploadImageDiskPath(?string $fileUrl, array $fallbackFolders = []): string
  {
    if (!$fileUrl)
      return '';

    $rawPath = parse_url(trim($fileUrl), PHP_URL_PATH) ?: trim($fileUrl);
    $rawPath = str_replace('\\', '/', $rawPath);
    $rel = ltrim($rawPath, '/');

    $filesPos = strripos($rel, 'files/');
    if ($filesPos !== false) {
      $rel = substr($rel, $filesPos + strlen('files/'));
    } else {
      $uploadsPos = strripos($rel, 'uploads/');
      if ($uploadsPos !== false) {
        $rel = substr($rel, $uploadsPos + strlen('uploads/'));
      } else {
        $prefixes = [
          rtrim(str_replace('\\', '/', UPLOAD_URL_PREFIX), '/') . '/',
          '/files/',
          'files/',
          '/uploads/',
          'uploads/',
        ];
        foreach ($prefixes as $prefix) {
          $normalizedPrefix = ltrim($prefix, '/');
          if (strpos($rel, $normalizedPrefix) === 0) {
            $rel = substr($rel, strlen($normalizedPrefix));
            break;
          }
        }
      }
    }

    $path = UPLOAD_PATH . ltrim($rel, '/');
    $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    if (file_exists($path) && is_readable($path)) {
      return $path;
    }

    $name = basename($rawPath);
    if ($name === '' || $name === '.' || $name === '..')
      return '';
    foreach ($fallbackFolders as $folder) {
      $path = UPLOAD_PATH . trim($folder, '/\\') . '/' . $name;
      $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
      if (file_exists($path) && is_readable($path)) {
        return $path;
      }
    }

    return '';
  }

  private static function sealDiskPath(?string $sealUrl): string
  {
    return self::uploadImageDiskPath($sealUrl, ['seals', 'logos']);
  }

  private static function logoDataUri(?string $coLogo): string
  {
    return self::uploadImageDataUri($coLogo, ['logos']);
  }

  private static function sealDataUri(?string $sealUrl): string
  {
    return self::uploadImageDataUri($sealUrl, ['seals', 'logos']);
  }

  private static function tcpdfPath(): string
  {
    return __DIR__ . '/../libs/TCPDF-main/tcpdf.php';
  }

  private static function e($value): string
  {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
  }

  /**
   * All GSTINs recorded for a client, primary first, as a display string.
   * Falls back to the legacy single clients.gst value.
   */
  private static function clientGstins(array $cl): string
  {
    $list = [];
    foreach (($cl['gstins'] ?? []) as $row) {
      $gstin = is_array($row) ? ($row['gstin'] ?? '') : (string) $row;
      if ($gstin !== '') $list[] = $gstin;
    }
    if (!$list && !empty($cl['gst'])) $list[] = $cl['gst'];
    return implode(', ', array_unique($list));
  }

  /** Financial year for a document, derived from its date when not stored. */
  private static function financialYear(array $doc): string
  {
    $fy = trim((string) ($doc['financial_year'] ?? ''));
    if ($fy !== '') return $fy;

    $ts    = strtotime($doc['created_at'] ?? 'now') ?: time();
    $year  = (int) date('Y', $ts);
    $start = (int) date('n', $ts) >= 4 ? $year : $year - 1;
    return $start . '-' . str_pad((string) (($start + 1) % 100), 2, '0', STR_PAD_LEFT);
  }

  private static function firstValue(array $row, array $keys): string
  {
    foreach ($keys as $key) {
      $value = trim((string) ($row[$key] ?? ''));
      if ($value !== '')
        return $value;
    }
    return '';
  }

  private static function initials(string $name, string $fallback = 'FR'): string
  {
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach ($words as $word) {
      if ($word === '' || in_array(strtolower($word), ['&', 'and', 'co', 'company'], true))
        continue;
      $initials .= strtoupper(substr($word, 0, 1));
      if (strlen($initials) >= 3)
        break;
    }
    return $initials ?: $fallback;
  }

  private static function brandColor(array $fr): string
  {
    $color = self::firstValue($fr, ['brand_color', 'primary_color', 'branding_color']);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#1e3a8a';
  }

  private static function franchiseProfile(array $fr): array
  {
    $name = self::firstValue($fr, ['co_name', 'franchise_name']);
    $alphaCode = self::firstValue($fr, ['alpha_code', 'franchise_no']);

    return [
      'name' => $name ?: 'Franchise',
      'logo' => self::firstValue($fr, ['co_logo', 'logo_url']),
      'logo_blob' => $fr['co_logo_blob'] ?? null,
      'logo_mime' => $fr['co_logo_mime'] ?? null,
      'logo_jpg' => UPLOAD_PATH . 'logos' . DIRECTORY_SEPARATOR . 'franchise_' . (int)($fr['id'] ?? 0) . '.jpg',
     'address' => self::firstValue($fr, ['address']),
      'gstin' => self::firstValue($fr, ['gstin', 'gst_no', 'gst_number', 'gst']),
      'email' => self::firstValue($fr, ['email_preferred', 'email']),
      'mobile' => self::firstValue($fr, ['contact_mobile']),
      'franchise_code' => self::firstValue($fr, ['franchise_code', 'alpha_code']),
      'initials' => $alphaCode ?: self::initials($name),
      'color' => self::brandColor($fr),
      'tagline' => self::firstValue($fr, ['tagline', 'branding_tagline']) ?: 'Accounting to Audit - Professionally at your service',
      'signatory' => self::firstValue($fr, ['authorised_signatory', 'authorized_signatory', 'contact_person']),
      'designation' => self::firstValue($fr, ['signatory_designation', 'designation']) ?: 'Authorised Signatory',
      'signed_seal' => self::firstValue($fr, ['signed_seal', 'seal_url']),
      'signed_seal_blob' => $fr['signed_seal_blob'] ?? null,
      'signed_seal_mime' => $fr['signed_seal_mime'] ?? null,
      'seal_jpg' => UPLOAD_PATH . 'seals' . DIRECTORY_SEPARATOR . 'franchise_' . (int)($fr['id'] ?? 0) . '.jpg',

    ];
  }

  private static function partnerName(): string
  {
    return 'EnnKha';
  }

  private static function partnerTagline(): string
  {
    return 'Accounting to Audit - Professionally at your service';
  }

  
private static function logoHtml(array $profile, bool $tcpdf = false): string
{
    if ($tcpdf) {
        $logoPath = $profile['logo_jpg'] ?? '';

        if ($logoPath && is_file($logoPath) && is_readable($logoPath)) {
            return '<img src="' . self::e($logoPath) . '" width="80">';
        }
    }

    $logoUri = self::imageDataUriFromBlob(
        $profile['logo_blob'] ?? null,
        $profile['logo_mime'] ?? null
    ) ?: self::logoDataUri($profile['logo'] ?? null);

    if ($logoUri) {
        return $tcpdf
            ? '<img src="' . $logoUri . '" width="80">'
            : '<img src="' . $logoUri . '" style="width:80px; height:auto; display:block;">';
    }

    $style = 'font-size:24px;font-weight:bold;color:' . self::e($profile['color']) . ';';

    if (!$tcpdf) {
        $style = str_replace(';', '; ', $style);
    }

    $tag = $tcpdf ? 'span' : 'div';

    return '<' . $tag . ' style="' . $style . '">' .
        self::e($profile['initials']) .
        '</' . $tag . '>';
}
private static function signatureSealHtml(array $profile, bool $tcpdf = false): string
{
    if ($tcpdf) {
        $sealPath = $profile['seal_jpg'] ?? '';

        if ($sealPath && is_file($sealPath) && is_readable($sealPath)) {
            return '<img src="' . self::e($sealPath) . '" width="90"><br/>';
        }
    }

    $sealUri = self::imageDataUriFromBlob(
        $profile['signed_seal_blob'] ?? null,
        $profile['signed_seal_mime'] ?? null
    ) ?: self::sealDataUri($profile['signed_seal'] ?? '');

    if (!$sealUri) {
        return '';
    }

    return '<div style="margin-bottom:8px;"><img src="' .
        $sealUri .
        '" style="width:90px; height:auto; display:inline-block;"></div>';
}
  private static function contactLineHtml(array $profile, bool $tcpdf = false): string
  {
    $mobile = $profile['mobile'] !== '' ? 'Mobile: ' . self::e($profile['mobile']) : '';
    $email = $profile['email'] !== '' ? 'E-Mail: ' . self::e($profile['email']) : '';
    $parts = array_filter([$mobile, $email]);

    if ($tcpdf) {
      return '<span style="font-size:8.5px; color:' . self::e($profile['color']) . '; font-style:italic; font-weight:bold;">' . implode(' &nbsp;&nbsp; ', $parts) . '</span><br/>';
    }

    return '<div style="font-size:10px; color:' . self::e($profile['color']) . '; font-style:italic; font-weight:500; margin-top:2px; text-align:left;">'
      . implode(' &nbsp;&nbsp; ', $parts)
      . '</div>';
  }

  private static function headerMetaHtml(array $profile, bool $tcpdf = false): string
{
    $parts = [];

    if ($profile['gstin'] !== '') {
        $parts[] = 'GSTIN: ' . self::e($profile['gstin']);
    }

    // Hide franchise code for EnnKha.
    $franchiseName = strtolower(trim($profile['name'] ?? ''));

    if (
        $profile['franchise_code'] !== '' &&
        $franchiseName !== 'ennkha no.1 audit firm'
    ) {
        $parts[] = 'Franchise Code: ' . self::e($profile['franchise_code']);
    }

    if (!$parts) {
        return '';
    }

    $fontSize = $tcpdf ? '8.5px' : '10px';

    return '<span style="font-size:' . $fontSize .
        '; font-weight:bold; color:' . self::e($profile['color']) .
        ';">' . implode(' &nbsp; | &nbsp; ', $parts) . '</span><br/>';
}
  private static function bankName(array $fr): string
  {
    $stored = self::firstValue($fr, ['bank_name']);
    if ($stored !== '')
      return $stored;
    $ifsc = self::firstValue($fr, ['ifsc']);
    return $ifsc !== '' ? self::getBankName($ifsc) : '';
  }

  private static function bankRowsHtml(array $fr, bool $tcpdf = false): string
  {
    $rows = [
      ['Name', self::firstValue($fr, ['account_holder_name', 'co_name', 'franchise_name'])],
      ['Bank', self::bankName($fr)],
      ['Branch', self::firstValue($fr, ['branch'])],
      ['Account Type', self::firstValue($fr, ['account_type'])],
      ['Account No.', self::firstValue($fr, ['bank_account_no'])],
      ['IFSC', self::firstValue($fr, ['ifsc'])],
      ['UPI / Mobile', self::firstValue($fr, ['upi_id', 'mobile_for_pay'])],
    ];

    $html = '';
    foreach ($rows as [$label, $value]) {
      if ($value === '')
        continue;
      if ($tcpdf) {
        $html .= '<tr><td width="95" align="left" style="font-weight:bold;">' . self::e($label) . '</td><td align="left">: ' . self::e($value) . '</td></tr>';
      } else {
        $html .= '<tr>'
          . '<td style="width:100px; font-weight:bold; padding:2px 0; text-align:left;">' . self::e($label) . '</td>'
          . '<td style="padding:2px 0; text-align:left;">: ' . self::e($value) . '</td>'
          . '</tr>';
      }
    }
    return $html;
  }

  private static function getBankName(string $ifsc): string
  {
    $code = strtoupper(substr(trim($ifsc), 0, 4));
    $banks = [
      'SBIN' => 'State Bank of India',
      'SBI' => 'State Bank of India',
      'HDFC' => 'HDFC Bank',
      'ICIC' => 'ICICI Bank',
      'BARB' => 'Bank of Baroda',
      'PUNB' => 'Punjab National Bank',
      'CNRB' => 'Canara Bank',
      'UTIB' => 'Axis Bank',
      'IBKL' => 'IDBI Bank',
      'IOBA' => 'Indian Overseas Bank',
      'IDIB' => 'Indian Bank',
      'UBIN' => 'Union Bank of India',
      'YESB' => 'Yes Bank',
      'KKBK' => 'Kotak Mahindra Bank',
      'FDRL' => 'Federal Bank',
      'KVBL' => 'Karur Vysya Bank',
      'TMBL' => 'Tamilnad Mercantile Bank',
      'ANDB' => 'Andhra Bank',
      'CORP' => 'Corporation Bank',
      'VIJB' => 'Vijaya Bank',
    ];
    return $banks[$code] ?? 'Bank Transfer / UPI';
  }

  private static function amountInWords(float $amount): string
  {
    $amount = round($amount, 2);
    $parts = explode('.', (string) $amount);
    $r = (int) $parts[0];
    $p = isset($parts[1]) ? (int) substr($parts[1], 0, 2) : 0;
    if (strlen((string) ($parts[1] ?? '')) == 1) {
      $p *= 10;
    }

    $rupeesStr = self::numberToWordsIndian($r);
    $paiseStr = $p > 0 ? self::numberToWordsIndian($p) : '';

    $out = '';
    if ($rupeesStr) {
      $out .= $rupeesStr . ' Rupees';
    } else {
      $out .= 'Zero Rupees';
    }

    if ($paiseStr) {
      $out .= ' and ' . $paiseStr . ' Paise';
    }
    return $out;
  }

  private static function numberToWordsIndian(int $num): string
  {
    if ($num == 0)
      return '';

    $words = array(
      0 => '',
      1 => 'One',
      2 => 'Two',
      3 => 'Three',
      4 => 'Four',
      5 => 'Five',
      6 => 'Six',
      7 => 'Seven',
      8 => 'Eight',
      9 => 'Nine',
      10 => 'Ten',
      11 => 'Eleven',
      12 => 'Twelve',
      13 => 'Thirteen',
      14 => 'Fourteen',
      15 => 'Fifteen',
      16 => 'Sixteen',
      17 => 'Seventeen',
      18 => 'Eighteen',
      19 => 'Nineteen',
      20 => 'Twenty',
      30 => 'Thirty',
      40 => 'Forty',
      50 => 'Fifty',
      60 => 'Sixty',
      70 => 'Seventy',
      80 => 'Eighty',
      90 => 'Ninety'
    );

    if ($num < 20) {
      return $words[$num];
    }
    if ($num < 100) {
      return $words[floor($num / 10) * 10] . ($num % 10 ? ' ' . $words[$num % 10] : '');
    }
    if ($num < 1000) {
      return $words[floor($num / 100)] . ' Hundred' . ($num % 100 ? ' and ' . self::numberToWordsIndian($num % 100) : '');
    }
    if ($num < 100000) {
      return self::numberToWordsIndian(floor($num / 1000)) . ' Thousand' . ($num % 1000 ? ' ' . self::numberToWordsIndian($num % 1000) : '');
    }
    if ($num < 10000000) {
      return self::numberToWordsIndian(floor($num / 100000)) . ' Lakh' . ($num % 100000 ? ' ' . self::numberToWordsIndian($num % 100000) : '');
    }
    return self::numberToWordsIndian(floor($num / 10000000)) . ' Crore' . ($num % 10000000 ? ' ' . self::numberToWordsIndian($num % 10000000) : '');
  }

  public static function invoice(array $invoice, array $franchise, array $client): string
{
    if (!file_exists(self::tcpdfPath())) {
        throw new RuntimeException('TCPDF is required to generate invoice PDFs.');
    }

    return self::invoiceTcpdf($invoice, $franchise, $client);
}

public static function quotation(array $quotation, array $franchise, array $client): string
{
    if (!file_exists(self::tcpdfPath())) {
        throw new RuntimeException('TCPDF is required to generate quotation PDFs.');
    }

    return self::quotationTcpdf($quotation, $franchise, $client);
}
  private static function formatTermsHtml(string $terms): string
  {
    return nl2br(htmlspecialchars($terms));
  }

  // â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
  //  HTML â€” Browser view & Print
  // â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•

  private static function css(): string
  {
    return '
        @import url(\'https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap\');
        * { box-sizing:border-box; margin:0; padding:0; }
        body {
            background:#f1f5f9;
            font-family:\'Outfit\', Arial, sans-serif;
            font-weight:400; margin:0; padding:0;
            font-size:11.5px; color:#000000;
            -webkit-print-color-adjust:exact; print-color-adjust:exact;
        }
        .page {
            width:210mm; min-height:297mm;
            margin:20px auto; padding:10mm 15mm; background:#fff;
            box-shadow:0 10px 30px rgba(0,0,0,0.08);
            position:relative;
            display:flex;
            flex-direction:column;
        }
        @media print {
            body { background:#fff; margin:0; padding:0; }
            .page { margin:0; box-shadow:none; width:210mm; min-height:297mm; page-break-after:always; }
        }
        @page { size:A4; margin:0; }
        table { font-size:11.5px; }
        ';
  }

  private static function invoiceHtml(array $inv, array $fr, array $cl): string
  {
    $profile = self::franchiseProfile($fr);
    $items = BillingCalculator::decodeItems($inv);
    $invDate = date('d-M-Y', strtotime($inv['created_at']));
    $financialYear = self::financialYear($inv);
    $clientAddress = implode(', ', array_filter([$cl['address_line1'], $cl['address_line2'], $cl['address_line3'], $cl['district'], $cl['state'], $cl['pin_code']]));

    $logoHtml = self::logoHtml($profile);

    // Table Rows
    $rowsHtml = '';
    foreach ($items as $idx => $item) {
      $amount = (float) ($item['amount'] ?? ((float) ($item['quantity'] ?? 1) * (float) ($item['rate'] ?? 0)));
      $rowsHtml .= '<tr style="border-bottom:1px solid #000;">'
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:center; vertical-align:top;">' . ($idx + 1) . '</td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:left; vertical-align:top;">'
        . '<div style="font-weight:bold;">' . htmlspecialchars($item['service_name'] ?? 'Service') . '</div>'
        . ($item['description'] ? '<div style="font-size:9.5px; color:#555; margin-top:2px;">' . nl2br(htmlspecialchars($item['description'])) . '</div>' : '')
        . (($item['quantity'] > 1 || (float) $item['rate'] != $amount) ? '<div style="font-size:9px; color:#666; margin-top:2px;">Rate: Rs. ' . number_format((float) $item['rate'], 2) . ' | Qty: ' . (floor((float) $item['quantity']) == (float) $item['quantity'] ? (int) $item['quantity'] : number_format((float) $item['quantity'], 2)) . '</div>' : '')
        . '</td>'
        // F.Y. / Period â€” a per-item value wins, else the document's financial year
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:center; vertical-align:top;">'
        . self::e(trim((string) ($item['period'] ?? '')) ?: $financialYear) . '</td>'
        . '<td style="padding:8px 10px; text-align:right; vertical-align:top; font-weight:bold;">' . number_format($amount, 2) . '</td>'
        . '</tr>';
    }

    // Tax Rows
    $taxAmount = (float) ($inv['tax_amount'] ?? 0);
    if ($taxAmount > 0) {
      $halfTax = $taxAmount / 2;
      $halfPercent = (float) ($inv['tax_percent'] ?? 0) / 2;
      $rowsHtml .= '<tr style="border-bottom:1px solid #000;">'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:left;">CGST (' . number_format($halfPercent, 2) . '%)</td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="padding:8px 10px; text-align:right; font-weight:bold;">' . number_format($halfTax, 2) . '</td>'
        . '</tr>'
        . '<tr style="border-bottom:1px solid #000;">'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:left;">SGST (' . number_format($halfPercent, 2) . '%)</td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="padding:8px 10px; text-align:right; font-weight:bold;">' . number_format($halfTax, 2) . '</td>'
        . '</tr>';
    }

    // Discount Row
    $discount = (float) ($inv['discount_amount'] ?? 0);
    if ($discount > 0) {
      $rowsHtml .= '<tr style="border-bottom:1px solid #000;">'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:left;">Discount</td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="padding:8px 10px; text-align:right; font-weight:bold;">- ' . number_format($discount, 2) . '</td>'
        . '</tr>';
    }

    // Grand Total Row
    $rowsHtml .= '<tr style="border-bottom:1px solid #000;">'
      . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
      . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:left; font-weight:bold;">Grand Total</td>'
      . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
      . '<td style="padding:8px 10px; text-align:right; font-weight:bold;">' . number_format((float) $inv['total_amount'], 2) . '</td>'
      . '</tr>';

    // Words Row
    $words = self::amountInWords((float) $inv['total_amount']);
    $rowsHtml .= '<tr>'
      . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
      . '<td style="border-right:1px solid #000; padding:8px 10px; font-style:italic;" colspan="2">(in words) ' . $words . ' only</td>'
      . '<td style="padding:8px 10px;"></td>'
      . '</tr>';

    // Bank details setup
    $bankRows = self::bankRowsHtml($fr);
    $termsContent = trim((string) ($inv['terms_conditions'] ?? ''));
    $termsHtml = $termsContent !== '' ? '<div style="margin-top:10px; font-size:9.5px; border-top:1px dashed #ddd; padding-top:6px;"><strong>Terms & Conditions:</strong><br>' . self::formatTermsHtml($termsContent) . '</div>' : '';
    $signatureSealHtml = self::signatureSealHtml($profile);

    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
<title>Invoice ' . htmlspecialchars($inv['invoice_no']) . '</title>
<style>' . self::css() . '</style></head><body><div class="page">

<!-- Header Table -->
<table style="width:100%; border-collapse:collapse; margin-bottom:6px;">
  <tr>
    <td style="width:22%; vertical-align:middle;">
      ' . $logoHtml . '
    </td>
    <td style="width:78%; text-align:left; padding-left:20px; font-family:\'Outfit\', Arial, sans-serif;">
      <div style="font-size:24px; font-weight:bold; color:' . self::e($profile['color']) . '; line-height:1.2;">' . self::e($profile['name']) . '</div>
      ' . self::headerMetaHtml($profile) . '
      <div style="font-size:11px; font-weight:bold; color:' . self::e($profile['color']) . '; text-transform:uppercase; margin-top:2px;">' . self::e($profile['address']) . '</div>
      <div style="font-size:10px; color:' . self::e($profile['color']) . '; font-style:italic; margin-top:5px; font-weight:500;">Services available at:</div>
      ' . self::contactLineHtml($profile) . '
    </td>
  </tr>
</table>

<hr style="border:none; border-top:1.5px solid #000; margin:6px 0 10px 0;">

<div style="text-align:left; font-size:22px; font-weight:bold; color:#000; margin-bottom:12px;">Invoice</div>
<!-- Details Block -->
<table style="width:100%; border-collapse:collapse; margin-bottom:15px; font-size:11.5px;">
  <tr>
    <td style="width:60%; vertical-align:top; line-height:1.6;">
      <table style="width:100%; border-collapse:collapse;">
        <tr>
          <td style="width:70px; font-weight:bold; vertical-align:top; padding:2px 0;">Name:</td>
          <td style="vertical-align:top; padding:2px 0; font-weight:normal;">' . htmlspecialchars($cl['name'] ?? '') . '</td>
        </tr>
        <tr>
          <td style="font-weight:bold; vertical-align:top; padding:2px 0;">Address:</td>
          <td style="vertical-align:top; padding:2px 0; font-weight:normal;">' . htmlspecialchars($clientAddress) . '</td>
        </tr>
        <tr>
          <td style="font-weight:bold; vertical-align:top; padding:8px 0 2px 0;">GSTIN:</td>
          <td style="vertical-align:top; padding:8px 0 2px 0; font-weight:normal;">' . self::e(self::clientGstins($cl)) . '</td>
        </tr>
      </table>
    </td>
    <td style="width:40%; vertical-align:top; line-height:1.6;">
      <table style="border-collapse:collapse; margin-left:auto; margin-right:0;">
        <tr>
          <td style="font-weight:bold; text-align:right; white-space:nowrap; padding:2px 6px 2px 0; vertical-align:top;">Date:</td>
          <td style="font-weight:normal; text-align:left; white-space:nowrap; padding:2px 0; min-width:120px; vertical-align:top;">' . $invDate . '</td>
        </tr>
        <tr>
          <td style="font-weight:bold; text-align:right; white-space:nowrap; padding:2px 6px 2px 0; vertical-align:top;">No:</td>
          <td style="font-weight:normal; text-align:left; white-space:nowrap; padding:2px 0; min-width:120px; vertical-align:top;">' . htmlspecialchars($inv['invoice_no'] ?? '') . '</td>
        </tr>
      </table>
    </td>
  </tr>
</table>

<!-- Items Table -->
<table style="width:100%; border-collapse:collapse; border:1px solid #000; font-size:11.5px; margin-bottom:10px;">
  <thead>
    <tr style="border-bottom:1px solid #000; background:#fcfcfc;">
      <th style="width:8%; border-right:1px solid #000; padding:8px 10px; text-align:center; font-weight:bold;">Sl. No.</th>
      <th style="width:52%; border-right:1px solid #000; padding:8px 10px; text-align:left; font-weight:bold;">Particulars</th>
      <th style="width:20%; border-right:1px solid #000; padding:8px 10px; text-align:center; font-weight:bold;">F. Y. / Period</th>
      <th style="width:20%; padding:8px 10px; text-align:right; font-weight:bold;">Amount<br>(Rs.)</th>
    </tr>
  </thead>
  <tbody>
    ' . $rowsHtml . '
  </tbody>
</table>

<div style="font-size:10px; margin-bottom:15px; font-weight:bold;">E. & O.E.</div>

<!-- Payment & Signature Section -->
<table style="width:100%; border-collapse:collapse; margin-top:18px; font-size:11.5px;">
  <tr>
    <td style="width:60%; vertical-align:top; line-height:1.5;">
      <div style="font-weight:bold; margin-bottom:6px;">Please make payment to the following Bank account:</div>
      <table style="width:100%; border-collapse:collapse;">
        ' . $bankRows . '
      </table>
      ' . $termsHtml . '
    </td>
    <td style="width:40%; vertical-align:top; text-align:right; padding-top:15px;">
      <div style="font-weight:bold; margin-bottom:10px; padding-right:10px;">For ' . self::e($profile['name']) . '</div>
      ' . $signatureSealHtml . '
      <div style="font-weight:bold; padding-right:10px;">' . ($profile['signatory'] !== '' ? '(' . self::e($profile['signatory']) . ')' : '') . '</div>
      <div style="padding-right:10px; font-size:11px; margin-top:2px;">' . self::e($profile['designation']) . '</div>
    </td>
  </tr>
</table>

<!-- Pinned bottom footer banner -->
<div style="margin-top:auto; padding-top:20px;">
  <hr style="border:none; border-top:1px solid #000; margin:8px 0 8px 0;">
  <div style="text-align:center; font-size:10.5px; line-height:1.4; color:#000;">
    <div style="font-size:11.5px;">Franchise Partner:</div>
    <div style="font-size:15px; font-weight:bold; margin:1px 0; text-transform:uppercase;">' . self::e(self::partnerName()) . '</div>
    <div style="font-style:italic; margin-bottom:1px; font-size:9.5px;">' . self::e(self::partnerTagline()) . '</div>
  </div>
</div>

</div></body></html>';
  }

  private static function quotationHtml(array $qt, array $fr, array $cl): string
  {
    $profile = self::franchiseProfile($fr);
    $items = BillingCalculator::decodeItems($qt);
    $qtDate = date('d-M-Y', strtotime($qt['created_at']));
    $financialYear = self::financialYear($qt);
    $clientAddress = implode(', ', array_filter([$cl['address_line1'], $cl['address_line2'], $cl['address_line3'], $cl['district'], $cl['state'], $cl['pin_code']]));

    $logoHtml = self::logoHtml($profile);

    // Table Rows
    $rowsHtml = '';
    foreach ($items as $idx => $item) {
      $amount = (float) ($item['amount'] ?? ((float) ($item['quantity'] ?? 1) * (float) ($item['rate'] ?? 0)));
      $rowsHtml .= '<tr style="border-bottom:1px solid #000;">'
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:center; vertical-align:top;">' . ($idx + 1) . '</td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:left; vertical-align:top;">'
        . '<div style="font-weight:bold;">' . htmlspecialchars($item['service_name'] ?? 'Service') . '</div>'
        . ($item['description'] ? '<div style="font-size:9.5px; color:#555; margin-top:2px;">' . nl2br(htmlspecialchars($item['description'])) . '</div>' : '')
        . (($item['quantity'] > 1 || (float) $item['rate'] != $amount) ? '<div style="font-size:9px; color:#666; margin-top:2px;">Rate: Rs. ' . number_format((float) $item['rate'], 2) . ' | Qty: ' . (floor((float) $item['quantity']) == (float) $item['quantity'] ? (int) $item['quantity'] : number_format((float) $item['quantity'], 2)) . '</div>' : '')
        . '</td>'
        // F.Y. / Period â€” a per-item value wins, else the document's financial year
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:center; vertical-align:top;">'
        . self::e(trim((string) ($item['period'] ?? '')) ?: $financialYear) . '</td>'
        . '<td style="padding:8px 10px; text-align:right; vertical-align:top; font-weight:bold;">' . number_format($amount, 2) . '</td>'
        . '</tr>';
    }

    // Tax Rows
    $taxAmount = (float) ($qt['tax_amount'] ?? 0);
    if ($taxAmount > 0) {
      $halfTax = $taxAmount / 2;
      $halfPercent = (float) ($qt['tax_percent'] ?? 0) / 2;
      $rowsHtml .= '<tr style="border-bottom:1px solid #000;">'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:left;">CGST (' . number_format($halfPercent, 2) . '%)</td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="padding:8px 10px; text-align:right; font-weight:bold;">' . number_format($halfTax, 2) . '</td>'
        . '</tr>'
        . '<tr style="border-bottom:1px solid #000;">'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:left;">SGST (' . number_format($halfPercent, 2) . '%)</td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="padding:8px 10px; text-align:right; font-weight:bold;">' . number_format($halfTax, 2) . '</td>'
        . '</tr>';
    }

    // Discount Row
    $discount = (float) ($qt['discount_amount'] ?? 0);
    if ($discount > 0) {
      $rowsHtml .= '<tr style="border-bottom:1px solid #000;">'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:left;">Discount</td>'
        . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
        . '<td style="padding:8px 10px; text-align:right; font-weight:bold;">- ' . number_format($discount, 2) . '</td>'
        . '</tr>';
    }

    // Grand Total Row
    $rowsHtml .= '<tr style="border-bottom:1px solid #000;">'
      . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
      . '<td style="border-right:1px solid #000; padding:8px 10px; text-align:left; font-weight:bold;">Grand Total</td>'
      . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
      . '<td style="padding:8px 10px; text-align:right; font-weight:bold;">' . number_format((float) $qt['total_amount'], 2) . '</td>'
      . '</tr>';

    // Words Row
    $words = self::amountInWords((float) $qt['total_amount']);
    $rowsHtml .= '<tr>'
      . '<td style="border-right:1px solid #000; padding:8px 10px;"></td>'
     . '<td style="border-right:1px solid #000; padding:8px 10px; font-style:italic;" colspan="2">(in words) ' . $words . ' only</td>'
      . '<td style="padding:8px 10px;"></td>'
      . '</tr>';

    // Bank details setup
    $bankRows = self::bankRowsHtml($fr);
    $termsContent = trim((string) ($qt['terms_conditions'] ?? ''));
    $termsHtml = $termsContent !== '' ? '<div style="margin-top:10px; font-size:9.5px; border-top:1px dashed #ddd; padding-top:6px;"><strong>Terms & Conditions:</strong><br>' . self::formatTermsHtml($termsContent) . '</div>' : '';
    $signatureSealHtml = self::signatureSealHtml($profile);

    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">
<title>Quotation ' . htmlspecialchars($qt['quotation_no']) . '</title>
<style>' . self::css() . '</style></head><body><div class="page">

<!-- Header Table -->
<table style="width:100%; border-collapse:collapse; margin-bottom:6px;">
  <tr>
    <td style="width:22%; vertical-align:middle;">
      ' . $logoHtml . '
    </td>
    <td style="width:78%; text-align:left; padding-left:20px; font-family:\'Outfit\', Arial, sans-serif;">
      <div style="font-size:24px; font-weight:bold; color:' . self::e($profile['color']) . '; line-height:1.2;">' . self::e($profile['name']) . '</div>
      ' . self::headerMetaHtml($profile) . '
      <div style="font-size:11px; font-weight:bold; color:' . self::e($profile['color']) . '; text-transform:uppercase; margin-top:2px;">' . self::e($profile['address']) . '</div>
      <div style="font-size:10px; color:' . self::e($profile['color']) . '; font-style:italic; margin-top:5px; font-weight:500;">Services available at:</div>
      ' . self::contactLineHtml($profile) . '
    </td>
  </tr>
</table>

<hr style="border:none; border-top:1.5px solid #000; margin:6px 0 10px 0;">

<div style="text-align:center; font-size:22px; font-weight:bold; color:#000; margin-bottom:12px;">QUOTATION</div>
<!-- Details Block -->
<table style="width:100%; border-collapse:collapse; margin-bottom:15px; font-size:11.5px;">
  <tr>
    <td style="width:60%; vertical-align:top; line-height:1.6;">
      <table style="width:100%; border-collapse:collapse;">
        <tr>
          <td style="width:70px; font-weight:bold; vertical-align:top; padding:2px 0;">Name:</td>
          <td style="vertical-align:top; padding:2px 0; font-weight:normal;">' . htmlspecialchars($cl['name'] ?? '') . '</td>
        </tr>
        <tr>
          <td style="font-weight:bold; vertical-align:top; padding:2px 0;">Address:</td>
          <td style="vertical-align:top; padding:2px 0; font-weight:normal;">' . htmlspecialchars($clientAddress) . '</td>
        </tr>
        <tr>
          <td style="font-weight:bold; vertical-align:top; padding:8px 0 2px 0;">GSTIN:</td>
          <td style="vertical-align:top; padding:8px 0 2px 0; font-weight:normal;">' . self::e(self::clientGstins($cl)) . '</td>
        </tr>
      </table>
    </td>
    <td style="width:40%; vertical-align:top; line-height:1.6;">
      <table style="border-collapse:collapse; margin-left:auto; margin-right:0;">
        <tr>
          <td style="font-weight:bold; text-align:right; white-space:nowrap; padding:2px 6px 2px 0; vertical-align:top;">Date:</td>
          <td style="font-weight:normal; text-align:left; white-space:nowrap; padding:2px 0; min-width:120px; vertical-align:top;">' . $qtDate . '</td>
        </tr>
        <tr>
          <td style="font-weight:bold; text-align:right; white-space:nowrap; padding:2px 6px 2px 0; vertical-align:top;">No:</td>
          <td style="font-weight:normal; text-align:left; white-space:nowrap; padding:2px 0; min-width:120px; vertical-align:top;">' . htmlspecialchars($qt['quotation_no'] ?? '') . '</td>
        </tr>
        <tr>
          <td style="font-weight:bold; text-align:right; white-space:nowrap; padding:2px 6px 2px 0; vertical-align:top;">Financial Year:</td>
          <td style="font-weight:normal; text-align:left; white-space:nowrap; padding:2px 0; min-width:120px; vertical-align:top;">' . self::e($financialYear) . '</td>
        </tr>
      </table>
    </td>
  </tr>
</table>

<!-- Items Table -->
<table style="width:100%; border-collapse:collapse; border:1px solid #000; font-size:11.5px; margin-bottom:10px;">
  <thead>
    <tr style="border-bottom:1px solid #000; background:#fcfcfc;">
      <th style="width:8%; border-right:1px solid #000; padding:8px 10px; text-align:center; font-weight:bold;">Sl. No.</th>
      <th style="width:52%; border-right:1px solid #000; padding:8px 10px; text-align:left; font-weight:bold;">Particulars</th>
      <th style="width:20%; border-right:1px solid #000; padding:8px 10px; text-align:center; font-weight:bold;">F. Y. / Period</th>
      <th style="width:20%; padding:8px 10px; text-align:right; font-weight:bold;">Amount<br>(Rs.)</th>
    </tr>
  </thead>
  <tbody>
    ' . $rowsHtml . '
  </tbody>
</table>

<div style="font-size:10px; margin-bottom:15px; font-weight:bold;">E. & O.E.</div>

<!-- Payment & Signature Section -->
<table style="width:100%; border-collapse:collapse; margin-top:18px; font-size:11.5px;">
  <tr>
    <td style="width:60%; vertical-align:top; line-height:1.5;">
      <div style="font-weight:bold; margin-bottom:6px;">Please make payment to the following Bank account:</div>
      <table style="width:100%; border-collapse:collapse;">
        ' . $bankRows . '
      </table>
      ' . $termsHtml . '
    </td>
    <td style="width:40%; vertical-align:top; text-align:right; padding-top:15px;">
      <div style="font-weight:bold; margin-bottom:10px; padding-right:10px;">For ' . self::e($profile['name']) . '</div>
      ' . $signatureSealHtml . '
      <div style="font-weight:bold; padding-right:10px;">' . ($profile['signatory'] !== '' ? '(' . self::e($profile['signatory']) . ')' : '') . '</div>
      <div style="padding-right:10px; font-size:11px; margin-top:2px;">' . self::e($profile['designation']) . '</div>
    </td>
  </tr>
</table>

<!-- Pinned bottom footer banner -->
<div style="margin-top:auto; padding-top:20px;">
  <hr style="border:none; border-top:1px solid #000; margin:8px 0 8px 0;">
  <div style="text-align:center; font-size:10.5px; line-height:1.4; color:#000;">
    <div style="font-size:11.5px;">Franchise Partner:</div>
    <div style="font-size:15px; font-weight:bold; margin:1px 0; text-transform:uppercase;">' . self::e(self::partnerName()) . '</div>
    <div style="font-style:italic; margin-bottom:1px; font-size:9.5px;">' . self::e(self::partnerTagline()) . '</div>
  </div>
</div>

</div></body></html>';
  }

  // â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
  //  TCPDF â€” PDF download
  // â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•

  private static function makeTcpdf(string $title): object
  {
    require_once self::tcpdfPath();
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');
    $pdf->SetCreator('EnnKha');
    $pdf->SetTitle($title);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 10, 15);
    $pdf->SetAutoPageBreak(true, 10);
    $pdf->AddPage();
    $pdf->SetFont('dejavusans', '', 9.5);
    return $pdf;
  }

  private static function writeTcpdfBottom(object $pdf, string $bottomHtml, string $footerHtml, float $footerY = 258): void
  {
    $currentY = $pdf->GetY();
    $bottomHeight = 55;

    if ($currentY + $bottomHeight <= $footerY) {
      $pdf->SetY($currentY + 12);
    } else {
      $pdf->AddPage();
      $pdf->SetY(15);
    }

    $pdf->writeHTML($bottomHtml, true, false, true, false, '');

    $pdf->SetAutoPageBreak(false, 0);
    $pdf->SetY($footerY);
    $pdf->writeHTML($footerHtml, true, false, true, false, '');
    $pdf->SetAutoPageBreak(true, 10);
  }

  private static function tcpdfCss(): string
  {
    return '
        body  { font-family:dejavusans; font-size:9.5px; color:#000000; }
        table { font-size:9.5px; margin:0; padding:0; }
        .bold { font-weight:bold; }
        .blue { color:#1e3a8a; }
        .center { text-align:center; }
        .right { text-align:right; }
        ';
  }

  private static function invoiceTcpdf(array $inv, array $fr, array $cl): string
  {
    $pdf = self::makeTcpdf('Invoice ' . $inv['invoice_no']);
    $profile = self::franchiseProfile($fr);
    $items = BillingCalculator::decodeItems($inv);
    $invDate = date('d-M-Y', strtotime($inv['created_at']));
    $financialYear = self::financialYear($inv);
    $clientAddress = implode(', ', array_filter([$cl['address_line1'], $cl['address_line2'], $cl['address_line3'], $cl['district'], $cl['state'], $cl['pin_code']]));

    $logoHtml = self::logoHtml($profile, true);

    $headerHtml = '<style>' . self::tcpdfCss() . '</style>'
      . '<table width="100%" cellspacing="0" cellpadding="0" border="0">'
      . '  <tr>'
      . '    <td width="22%" valign="middle">' . $logoHtml . '</td>'
      . '    <td width="3%"></td>'
      . '    <td width="75%" align="left" style="line-height:1.3;">'
      . '<span style="font-size:20px; font-weight:bold; color:' . self::e($profile['color']) . ';">' . self::e($profile['name']) . '</span><br/>'
      . self::headerMetaHtml($profile, true)
      . '<span style="font-size:9.5px; font-weight:bold; color:' . self::e($profile['color']) . '; text-transform:uppercase;">' . self::e($profile['address']) . '</span><br/>'
      . '<span style="font-size:8.5px; color:' . self::e($profile['color']) . '; font-style:italic; font-weight:bold;">Services available at:</span><br/>'
      . self::contactLineHtml($profile, true)
      . '    </td>'
      . '  </tr>'
      . '</table>'
      . '<table width="100%"><tr><td height="5"></td></tr></table>'
      . '<hr height="1.5" style="border:none; background-color:#000000;"/>'
      . '<table width="100%"><tr><td height="5"></td></tr></table>'
      . '<div style="text-align:center; font-size:18px; font-weight:bold;">Invoice</div>'
      . '<table width="100%"><tr><td height="10"></td></tr></table>'
      . '<table width="100%" cellspacing="0" cellpadding="2" style="font-size:9.5px; line-height:1.4;">'
      . '  <tr>'
      . '    <td width="60%" valign="top">'
      . '      <table width="100%" cellspacing="0" cellpadding="1">'
      . '        <tr><td width="70px" style="font-weight:bold;">Name:</td><td style="font-weight:normal;">' . htmlspecialchars($cl['name'] ?? '') . '</td></tr>'
      . '        <tr><td style="font-weight:bold; valign:top;">Address:</td><td style="font-weight:normal;">' . htmlspecialchars($clientAddress) . '</td></tr>'
      . '        <tr><td style="font-weight:bold; padding-top:4px;">GSTIN:</td><td style="padding-top:4px; font-weight:normal;">' . self::e(self::clientGstins($cl)) . '</td></tr>'
      . '      </table>'
      . '    </td>'
      . '    <td width="40%" valign="top">'
      . '      <table cellspacing="0" cellpadding="1">'
      . '        <tr>'
      . '          <td width="38" align="left" style="font-weight:bold; white-space:nowrap;">Date:</td>'
      . '          <td align="left" style="font-weight:normal; white-space:nowrap;">' . $invDate . '</td>'
      . '        </tr>'
      . '        <tr>'
      . '          <td width="38" align="left" style="font-weight:bold; white-space:nowrap;">No:</td>'
      . '          <td align="left" style="font-weight:normal; white-space:nowrap;">' . htmlspecialchars($inv['invoice_no'] ?? '') . '</td>'
      . '        </tr>'
      . '      </table>'
      . '    </td>'
      . '  </tr>'
      . '</table>'
      . '<table width="100%"><tr><td height="8"></td></tr></table>';

    // Item rows
    $rowsHtml = '';
    foreach ($items as $idx => $item) {
      $amount = (float) ($item['amount'] ?? ((float) ($item['quantity'] ?? 1) * (float) ($item['rate'] ?? 0)));
      $itemDesc = $item['description'] ? '<br/><span style="font-size:8px;color:#555555;">' . nl2br(htmlspecialchars($item['description'])) . '</span>' : '';
      $qtyRate = ($item['quantity'] > 1 || (float) $item['rate'] != $amount) ? '<br/><span style="font-size:7.5px;color:#666666;">Rate: Rs. ' . number_format((float) $item['rate'], 2) . ' | Qty: ' . (floor((float) $item['quantity']) == (float) $item['quantity'] ? (int) $item['quantity'] : number_format((float) $item['quantity'], 2)) . '</span>' : '';

      $rowsHtml .= '<tr>'
        . '<td width="8%" border="1" align="center" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . ($idx + 1) . '</td>'
        . '<td width="52%" border="1" align="left" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>' . htmlspecialchars($item['service_name'] ?? 'Service') . '</b>' . $itemDesc . $qtyRate . '</td>'
        . '<td width="20%" border="1" align="center" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;">'
        . self::e(trim((string) ($item['period'] ?? '')) ?: $financialYear) . '</td>'
        . '<td width="20%" border="1" align="right" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>' . number_format($amount, 2) . '</b></td>'
        . '</tr>';
    }

    // Tax Rows
    $taxAmount = (float) ($inv['tax_amount'] ?? 0);
    if ($taxAmount > 0) {
      $halfTax = $taxAmount / 2;
      $halfPercent = (float) ($inv['tax_percent'] ?? 0) / 2;
      $rowsHtml .= '<tr>'
        . '<td width="8%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"></td>'
        . '<td width="52%" border="1" align="left" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;">CGST (' . number_format($halfPercent, 2) . '%)</td>'
        . '<td width="20%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"></td>'
        . '<td width="20%" border="1" align="right" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>' . number_format($halfTax, 2) . '</b></td>'
        . '</tr>'
        . '<tr>'
        . '<td width="8%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"></td>'
        . '<td width="52%" border="1" align="left" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;">SGST (' . number_format($halfPercent, 2) . '%)</td>'
        . '<td width="20%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"></td>'
        . '<td width="20%" border="1" align="right" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>' . number_format($halfTax, 2) . '</b></td>'
        . '</tr>';
    }

    // Discount Row
    $discount = (float) ($inv['discount_amount'] ?? 0);
    if ($discount > 0) {
      $rowsHtml .= '<tr>'
        . '<td width="8%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"></td>'
        . '<td width="52%" border="1" align="left" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;">Discount</td>'
        . '<td width="20%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"></td>'
        . '<td width="20%" border="1" align="right" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>- ' . number_format($discount, 2) . '</b></td>'
        . '</tr>';
    }

    // Grand Total Row
    $rowsHtml .= '<tr>'
      . '<td width="8%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"></td>'
      . '<td width="52%" border="1" align="left" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>Grand Total</b></td>'
      . '<td width="20%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"></td>'
      . '<td width="20%" border="1" align="right" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>' . number_format((float) $inv['total_amount'], 2) . '</b></td>'
      . '</tr>';

    // Words Row
    $words = self::amountInWords((float) $inv['total_amount']);
    $rowsHtml .= '<tr>'
      . '<td width="8%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"></td>'
      . '<td width="72%" border="1" align="left" colspan="2" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;font-style:italic;">(in words) ' . $words . ' only</td>'
      . '<td width="20%" border="1" style="border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"></td>'
      . '</tr>';

    $tableHtml = '<style>' . self::tcpdfCss() . '</style>'
      . '<table width="100%" cellspacing="0" cellpadding="5" style="border:1px solid #000000; border-collapse:collapse;">'
      . '  <thead>'
      . '    <tr style="background-color:#fafafa;">'
      . '      <th width="8%" border="1" align="center" style="padding:5px; font-weight:bold; border-top:1px solid #000000; border-bottom:1px solid #000000; border-left:1px solid #000000; border-right:1px solid #000000;">Sl. No.</th>'
      . '      <th width="52%" border="1" align="left" style="padding:5px; font-weight:bold; border-top:1px solid #000000; border-bottom:1px solid #000000; border-left:none; border-right:1px solid #000000;">Particulars</th>'
      . '      <th width="20%" border="1" align="center" style="padding:5px; font-weight:bold; border-top:1px solid #000000; border-bottom:1px solid #000000; border-left:none; border-right:1px solid #000000;">F. Y. / Period</th>'
      . '      <th width="20%" border="1" align="right" style="padding:5px; font-weight:bold; border-top:1px solid #000000; border-bottom:1px solid #000000; border-left:none; border-right:1px solid #000000;">Amount<br/>(Rs.)</th>'
      . '    </tr>'
      . '  </thead>'
      . '  <tbody>'
      . '    ' . $rowsHtml
      . '  </tbody>'
      . '</table>'
      . '<table width="100%"><tr><td height="4"></td></tr></table>'
      . '<div style="font-size:9px; font-weight:bold;">E. & O.E.</div>';

    // Bank info setup
    $bankRows = self::bankRowsHtml($fr, true);
    $termsContent = trim((string) ($inv['terms_conditions'] ?? ''));
    $termsHtml = $termsContent !== '' ? '<table width="100%"><tr><td style="font-size:8px; line-height:1.2; border-top:1px dashed #dddddd; padding-top:4px;"><b>Terms & Conditions:</b><br/>' . self::formatTermsHtml($termsContent) . '</td></tr></table>' : '';
    $signatureSealHtml = self::signatureSealHtml($profile, true);

    $bottomHtml = '<style>' . self::tcpdfCss() . '</style>'
      . '<table width="100%" cellspacing="0" cellpadding="0">'
      . '<tr><td height="10"></td></tr>'
      . '<tr>'
      . '<td width="60%" align="left" valign="top" style="line-height:1.4;">'
      . '<span style="font-weight:bold; font-size:9.5px;">Please make payment to the following Bank account:</span><br/>'
      . '<table width="100%" cellspacing="0" cellpadding="1" style="font-size:9px;">'
      . $bankRows
      . '</table>'
      . $termsHtml
      . '</td>'
      . '<td width="40%" valign="top" align="right" style="line-height:1.3;">'
      . '<span style="font-weight:bold; font-size:9.5px;">For ' . self::e($profile['name']) . '</span><br/>'
      . $signatureSealHtml
      . '<span style="font-weight:bold; font-size:9.5px;">' . ($profile['signatory'] !== '' ? '(' . self::e($profile['signatory']) . ')' : '') . ' &nbsp;</span><br/>'
      . '<span style="font-size:8.5px;">' . self::e($profile['designation']) . ' &nbsp;</span>'
      . '</td>'
      . '</tr>'
      . '</table>';


$isEnnKha = strcasecmp(
    trim((string) ($profile['name'] ?? '')),
    'EnnKha No.1 Audit Firm'
) === 0;

$footerHtml = '<style>' . self::tcpdfCss() . '</style>';

if (!$isEnnKha) {
    $footerHtml .=
        '<hr height="0.8" style="border:none; background-color:#000000;"/>'
        . '<table width="100%" cellspacing="0" cellpadding="1" style="text-align:center; font-size:9px; line-height:1.3;">'
        . '<tr><td>Franchise Partner:</td></tr>'
        . '<tr><td style="font-size:11.5px; font-weight:bold; text-transform:uppercase;">EnnKha</td></tr>'
        . '<tr><td style="font-style:italic; font-size:8.5px;">Accounting to Audit - Professionally at your service</td></tr>'
        . '</table>';
}

    $pdf->writeHTML($headerHtml, true, false, true, false, '');
    $pdf->writeHTML($tableHtml, true, false, true, false, '');
    self::writeTcpdfBottom($pdf, $bottomHtml, $footerHtml, 258);

    return $pdf->Output('', 'S');
  }

  private static function quotationTcpdf(array $qt, array $fr, array $cl): string
  {
    $pdf = self::makeTcpdf('Quotation ' . $qt['quotation_no']);
    $profile = self::franchiseProfile($fr);
    $items = BillingCalculator::decodeItems($qt);
    $qtDate = date('d-M-Y', strtotime($qt['created_at']));
    $financialYear = self::financialYear($qt);
    $clientAddress = implode(', ', array_filter([$cl['address_line1'], $cl['address_line2'], $cl['address_line3'], $cl['district'], $cl['state'], $cl['pin_code']]));

    $logoHtml = self::logoHtml($profile, true);

    $headerHtml = '<style>' . self::tcpdfCss() . '</style>'
      . '<table width="100%" cellspacing="0" cellpadding="0" border="0">'
      . '  <tr>'
      . '    <td width="22%" valign="middle">' . $logoHtml . '</td>'
      . '    <td width="3%"></td>'
      . '    <td width="75%" align="left" style="line-height:1.3;">'
      . '<span style="font-size:20px; font-weight:bold; color:' . self::e($profile['color']) . ';">' . self::e($profile['name']) . '</span><br/>'
      . self::headerMetaHtml($profile, true)
      . '<span style="font-size:9.5px; font-weight:bold; color:' . self::e($profile['color']) . '; text-transform:uppercase;">' . self::e($profile['address']) . '</span><br/>'
      . '<span style="font-size:8.5px; color:' . self::e($profile['color']) . '; font-style:italic; font-weight:bold;">Services available at:</span><br/>'
      . self::contactLineHtml($profile, true)
      . '    </td>'
      . '  </tr>'
      . '</table>'
      . '<table width="100%"><tr><td height="5"></td></tr></table>'
      . '<hr height="1.5" style="border:none; background-color:#000000;"/>'
      . '<table width="100%"><tr><td height="5"></td></tr></table>'
      . '<div style="text-align:center; font-size:18px; font-weight:bold;">Quotation</div>'
      . '<table width="100%"><tr><td height="10"></td></tr></table>'
      . '<table width="100%" cellspacing="0" cellpadding="2" style="font-size:9.5px; line-height:1.4;">'
      . '  <tr>'
      . '    <td width="60%" valign="top">'
      . '      <table width="100%" cellspacing="0" cellpadding="1">'
      . '        <tr><td width="70px" style="font-weight:bold;">Name:</td><td style="font-weight:normal;">' . htmlspecialchars($cl['name'] ?? '') . '</td></tr>'
      . '        <tr><td style="font-weight:bold; valign:top;">Address:</td><td style="font-weight:normal;">' . htmlspecialchars($clientAddress) . '</td></tr>'
      . '        <tr><td style="font-weight:bold; padding-top:4px;">GSTIN:</td><td style="padding-top:4px; font-weight:normal;">' . self::e(self::clientGstins($cl)) . '</td></tr>'
      . '      </table>'
      . '    </td>'
      . '    <td width="40%" valign="top">'
      . '      <table cellspacing="0" cellpadding="1">'
      . '        <tr>'
      . '          <td width="38" align="left" style="font-weight:bold; white-space:nowrap;">Date:</td>'
      . '          <td align="left" style="font-weight:normal; white-space:nowrap;">' . $qtDate . '</td>'
      . '        </tr>'
      . '        <tr>'
      . '          <td width="38" align="left" style="font-weight:bold; white-space:nowrap;">No:</td>'
      . '          <td align="left" style="font-weight:normal; white-space:nowrap;">' . htmlspecialchars($qt['quotation_no'] ?? '') . '</td>'
      . '        </tr>'
      . '        <tr>'
      . '          <td width="38" align="left" style="font-weight:bold; white-space:nowrap;">F.Y.:</td>'
      . '          <td align="left" style="font-weight:normal; white-space:nowrap;">' . self::e($financialYear) . '</td>'
      . '        </tr>'
      . '      </table>'
      . '    </td>'
      . '  </tr>'
      . '</table>'
      . '<table width="100%"><tr><td height="8"></td></tr></table>';


    // Item rows
    $rowsHtml = '';
    foreach ($items as $idx => $item) {
      $amount = (float) ($item['amount'] ?? ((float) ($item['quantity'] ?? 1) * (float) ($item['rate'] ?? 0)));
      $itemDesc = $item['description'] ? '<br/><span style="font-size:8px;color:#555555;">' . nl2br(htmlspecialchars($item['description'])) . '</span>' : '';
      $qtyRate = ($item['quantity'] > 1 || (float) $item['rate'] != $amount) ? '<br/><span style="font-size:7.5px;color:#666666;">Rate: Rs. ' . number_format((float) $item['rate'], 2) . ' | Qty: ' . (floor((float) $item['quantity']) == (float) $item['quantity'] ? (int) $item['quantity'] : number_format((float) $item['quantity'], 2)) . '</span>' : '';

      $rowsHtml .= '<tr>'
        . '<td width="8%" border="1" align="center" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;">' . ($idx + 1) . '</td>'
        . '<td width="52%" border="1" align="left" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>' . htmlspecialchars($item['service_name'] ?? 'Service') . '</b>' . $itemDesc . $qtyRate . '</td>'
        . '<td width="20%" border="1" align="center" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;">'
        . self::e(trim((string) ($item['period'] ?? '')) ?: $financialYear) . '</td>'
        . '<td width="20%" border="1" align="right" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>' . number_format($amount, 2) . '</b></td>'
        . '</tr>';
    }

    // Tax Rows
    $taxAmount = (float) ($qt['tax_amount'] ?? 0);
    if ($taxAmount > 0) {
      $halfTax = $taxAmount / 2;
      $halfPercent = (float) ($qt['tax_percent'] ?? 0) / 2;
      $rowsHtml .= '<tr>'
        . '<td width="8%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"></td>'
        . '<td width="52%" border="1" align="left" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;">CGST (' . number_format($halfPercent, 2) . '%)</td>'
        . '<td width="20%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"></td>'
        . '<td width="20%" border="1" align="right" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>' . number_format($halfTax, 2) . '</b></td>'
        . '</tr>'
        . '<tr>'
        . '<td width="8%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"></td>'
        . '<td width="52%" border="1" align="left" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;">SGST (' . number_format($halfPercent, 2) . '%)</td>'
        . '<td width="20%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"></td>'
        . '<td width="20%" border="1" align="right" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>' . number_format($halfTax, 2) . '</b></td>'
        . '</tr>';
    }

    // Discount Row
    $discount = (float) ($qt['discount_amount'] ?? 0);
    if ($discount > 0) {
      $rowsHtml .= '<tr>'
        . '<td width="8%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"></td>'
        . '<td width="52%" border="1" align="left" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;">Discount</td>'
        . '<td width="20%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"></td>'
        . '<td width="20%" border="1" align="right" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>- ' . number_format($discount, 2) . '</b></td>'
        . '</tr>';
    }

    // Grand Total Row
    $rowsHtml .= '<tr>'
      . '<td width="8%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"></td>'
      . '<td width="52%" border="1" align="left" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>Grand Total</b></td>'
      . '<td width="20%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"></td>'
      . '<td width="20%" border="1" align="right" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"><b>' . number_format((float) $qt['total_amount'], 2) . '</b></td>'
      . '</tr>';

    // Words Row
    $words = self::amountInWords((float) $qt['total_amount']);
    $rowsHtml .= '<tr>'
      . '<td width="8%" border="1" align="center" style="border-top:none;border-bottom:1px solid #000000;border-left:1px solid #000000;border-right:1px solid #000000;"></td>'
      . '<td width="72%" border="1" align="left" colspan="2" style="padding:5px;border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;font-style:italic;">(in words) ' . $words . ' only</td>'
      . '<td width="20%" border="1" style="border-top:none;border-bottom:1px solid #000000;border-left:none;border-right:1px solid #000000;"></td>'
      . '</tr>';

    $tableHtml = '<style>' . self::tcpdfCss() . '</style>'
      . '<table width="100%" cellspacing="0" cellpadding="5" style="border:1px solid #000000; border-collapse:collapse;">'
      . '  <thead>'
      . '    <tr style="background-color:#fafafa;">'
      . '      <th width="8%" border="1" align="center" style="padding:5px; font-weight:bold; border-top:1px solid #000000; border-bottom:1px solid #000000; border-left:1px solid #000000; border-right:1px solid #000000;">Sl. No.</th>'
      . '      <th width="52%" border="1" align="left" style="padding:5px; font-weight:bold; border-top:1px solid #000000; border-bottom:1px solid #000000; border-left:none; border-right:1px solid #000000;">Particulars</th>'
      . '      <th width="20%" border="1" align="center" style="padding:5px; font-weight:bold; border-top:1px solid #000000; border-bottom:1px solid #000000; border-left:none; border-right:1px solid #000000;">F. Y. / Period</th>'
      . '      <th width="20%" border="1" align="right" style="padding:5px; font-weight:bold; border-top:1px solid #000000; border-bottom:1px solid #000000; border-left:none; border-right:1px solid #000000;">Amount<br/>(Rs.)</th>'
      . '    </tr>'
      . '  </thead>'
      . '  <tbody>'
      . '    ' . $rowsHtml
      . '  </tbody>'
      . '</table>'
      . '<table width="100%"><tr><td height="4"></td></tr></table>'
      . '<div style="font-size:9px; font-weight:bold;">E. & O.E.</div>';

    // Bank info setup
    $bankRows = self::bankRowsHtml($fr, true);
    $termsContent = trim((string) ($qt['terms_conditions'] ?? ''));
    $termsHtml = $termsContent !== '' ? '<table width="100%"><tr><td style="font-size:8px; line-height:1.2; border-top:1px dashed #dddddd; padding-top:4px;"><b>Terms & Conditions:</b><br/>' . self::formatTermsHtml($termsContent) . '</td></tr></table>' : '';
    $signatureSealHtml = self::signatureSealHtml($profile, true);

    $bottomHtml = '<style>' . self::tcpdfCss() . '</style>'
      . '<table width="100%" cellspacing="0" cellpadding="0">'
      . '<tr><td height="10"></td></tr>'
      . '<tr>'
      . '<td width="60%" align="left" valign="top" style="line-height:1.4;">'
      . '<span style="font-weight:bold; font-size:9.5px;">Please make payment to the following Bank account:</span><br/>'
      . '<table width="100%" cellspacing="0" cellpadding="1" style="font-size:9px;">'
      . $bankRows
      . '</table>'
      . $termsHtml
      . '</td>'
      . '<td width="40%" valign="top" align="right" style="line-height:1.3;">'
      . '<span style="font-weight:bold; font-size:9.5px;">For ' . self::e($profile['name']) . '</span><br/>'
      . $signatureSealHtml
      . '<span style="font-weight:bold; font-size:9.5px;">' . ($profile['signatory'] !== '' ? '(' . self::e($profile['signatory']) . ')' : '') . ' &nbsp;</span><br/>'
      . '<span style="font-size:8.5px;">' . self::e($profile['designation']) . ' &nbsp;</span>'
      . '</td>'
      . '</tr>'
      . '</table>';


$isEnnKha = strcasecmp(
    trim((string) ($profile['name'] ?? '')),
    'EnnKha No.1 Audit Firm'
) === 0;

$footerHtml = '<style>' . self::tcpdfCss() . '</style>';

if (!$isEnnKha) {
    $footerHtml .=
        '<hr height="0.8" style="border:none; background-color:#000000;"/>'
        . '<table width="100%" cellspacing="0" cellpadding="1" style="text-align:center; font-size:9px; line-height:1.3;">'
        . '<tr><td>Franchise Partner:</td></tr>'
        . '<tr><td style="font-size:11.5px; font-weight:bold; text-transform:uppercase;">EnnKha</td></tr>'
        . '<tr><td style="font-style:italic; font-size:8.5px;">Accounting to Audit - Professionally at your service</td></tr>'
        . '</table>';
}

    $pdf->writeHTML($headerHtml, true, false, true, false, '');
$pdf->writeHTML($tableHtml, true, false, true, false, '');
self::writeTcpdfBottom($pdf, $bottomHtml, $footerHtml, 258);

return $pdf->Output('', 'S');
  }
}
