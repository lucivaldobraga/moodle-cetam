<?php
defined('MOODLE_INTERNAL') || die();

function local_cetambi_can_convert_word(): bool {
    return function_exists('exec') && is_executable('/usr/bin/libreoffice') && is_executable('/usr/bin/timeout');
}

function local_cetambi_convert_word(stored_file $source): string {
    $directory = make_request_directory();
    $document = $directory . '/material.docx';
    $source->copy_content_to($document);
    $command = '/usr/bin/timeout --kill-after=3s 40s /usr/bin/libreoffice '
        . escapeshellarg('-env:UserInstallation=file://' . $directory . '/profile')
        . ' --headless --norestore --convert-to pdf:writer_pdf_Export --outdir '
        . escapeshellarg($directory) . ' ' . escapeshellarg($document) . ' 2>&1';
    exec($command, $output, $status);
    $pdf = $directory . '/material.pdf';
    if ($status !== 0 || !is_file($pdf) || !filesize($pdf)) {
        throw new moodle_exception('error');
    }
    return $pdf;
}

function local_cetambi_ebook_preview(stored_file|string $body, stdClass $preview, context_user $context): void {
    global $CFG;
    require_once $CFG->libdir . '/pdflib.php';

    if (!is_executable('/usr/bin/pdfunite') || !function_exists('exec')) {
        throw new moodle_exception('error');
    }
    $branding = get_config('local_cetambi');
    $cover = new pdf();
    $cover->setPrintHeader(false);
    $cover->setPrintFooter(false);
    $cover->SetMargins(19, 16, 19);
    $cover->AddPage();
    $cover->SetFont(PDF_FONT_NAME_MAIN, '', 12);
    $hex = $branding->ebookcolor ?? '';
    $rgb = preg_match('/^#[0-9a-f]{6}$/i', $hex) ? sscanf($hex, '#%2x%2x%2x') : [25, 63, 117];
    [$red, $green, $blue] = $rgb;
    $cover->SetTextColor($red, $green, $blue);
    $storage = get_file_storage();
    $logos = $storage->get_area_files(context_system::instance()->id, 'local_cetambi', 'ebooklogo', 0, 'id', false);
    $assets = $CFG->dirroot . '/cetam-assets/';
    if ($logo = reset($logos)) {
        $cover->Image('@' . $logo->get_content(), 16, 18, 44, 0, '', '', '', false, 300, '', false, false, 0, true);
    } else {
        $cover->Image($assets . 'portal-ead-timbrado.png', 0, 0, $cover->getPageWidth());
    }
    $width = $cover->getPageWidth();
    $height = $cover->getPageHeight();
    $cover->SetAutoPageBreak(false);
    $cover->SetFillColor(239, 247, 245);
    $cover->Rect(0, 54, $width, 173, 'F');
    $cover->SetFillColor(225, 241, 236);
    $cover->RoundedRect($width - 71, 182, 52, 33, 5, '1111', 'F');
    $cover->SetDrawColor(111, 170, 154);
    $cover->SetLineWidth(0.35);
    $cover->Image($assets . 'portal-ead-icone.png', $width - 62, 183, 31);
    $cover->SetFillColor(18, 120, 99);
    $cover->Rect(19, 75, 14, 1.1, 'F');

    $cover->SetXY(19, 84);
    $cover->SetFont('helvetica', 'B', 10);
    $cover->SetTextColor(18, 103, 86);
    $cover->MultiCell(0, 6, $branding->ebookheader ?? 'Material de estudo', 0, 'L');
    $cover->Ln(7);
    $cover->SetTextColor($red, $green, $blue);
    $title = $preview->title;
    $titlewidth = $width - 44;
    for ($fontsize = 34; $fontsize > 18; $fontsize -= 2) {
        $cover->SetFont('helvetica', 'B', $fontsize);
        if ($cover->getStringHeight($titlewidth, $title) <= 77) {
            break;
        }
    }
    $cover->SetFont('helvetica', 'B', $fontsize);
    $cover->MultiCell($titlewidth, 12, $title, 0, 'L');

    $cover->SetFillColor($red, $green, $blue);
    $cover->Rect(0, $height - 43, $width, 43, 'F');
    $cover->SetFillColor(56, 170, 140);
    $cover->Rect(19, $height - 43, 23, 1.2, 'F');
    $cover->SetXY(19, $height - 31);
    $cover->SetTextColor(255, 255, 255);
    $cover->SetFont('helvetica', 'B', 12);
    $cover->Cell(0, 6, 'Portal EaD', 0, 1);
    if (!empty($branding->ebookfooter)) {
        $cover->SetX(19);
        $cover->SetFont('helvetica', '', 9);
        $cover->MultiCell(0, 4, $branding->ebookfooter, 0, 'L');
    }

    $directory = make_request_directory();
    $coverpath = $directory . '/capa.pdf';
    $bodypath = is_string($body) ? $body : $directory . '/miolo.pdf';
    $result = $directory . '/ebook.pdf';
    $cover->Output($coverpath, 'F');
    if ($body instanceof stored_file) {
        $body->copy_content_to($bodypath);
    }
    $header = new pdf('L', 'mm', [210, 210 * 200 / 2480]);
    $header->setPrintHeader(false);
    $header->setPrintFooter(false);
    $header->SetAutoPageBreak(false);
    $header->AddPage();
    $header->Image($assets . 'portal-ead-cabecalho.png', 0, 0, $header->getPageWidth());
    $headerpath = $directory . '/cabecalho.pdf';
    $header->Output($headerpath, 'F');

    $footerpath = $directory . '/rodapes.pdf';
    local_cetambi_ebook_footers($bodypath, $footerpath);

    $brandedpath = $directory . '/miolo-timbrado.pdf';
    exec('/usr/bin/timeout --kill-after=3s 30s /usr/bin/python3 ' . escapeshellarg(__DIR__ . '/ebook-timbrado.py')
        . ' ' . escapeshellarg($bodypath) . ' ' . escapeshellarg($headerpath) . ' ' . escapeshellarg($footerpath) . ' ' . escapeshellarg($brandedpath),
        $output, $status);
    if ($status !== 0 || !is_file($brandedpath)) {
        throw new moodle_exception('error');
    }
    exec('/usr/bin/pdfunite ' . escapeshellarg($coverpath) . ' ' . escapeshellarg($brandedpath)
        . ' ' . escapeshellarg($result), $output, $status);
    if ($status !== 0 || !is_file($result)) {
        throw new moodle_exception('error');
    }
    $storage->create_file_from_pathname([
        'contextid' => $context->id, 'component' => 'user', 'filearea' => 'draft',
        'itemid' => $preview->draft, 'filepath' => '/', 'filename' => 'ebook.pdf',
    ], $result);
}

/** Generates a compact footer with the current page number, excluding the cover. */
function local_cetambi_ebook_footers(string $bodypath, string $output): void {
    exec('LC_ALL=C /usr/bin/pdfinfo ' . escapeshellarg($bodypath), $info, $status);
    if ($status !== 0 || !preg_match('/^Pages:\s+(\d+)$/m', implode("\n", $info), $match)) {
        throw new moodle_exception('error');
    }
    $pages = (int) $match[1];
    $footer = new pdf('L', 'mm', [210, 11]);
    $footer->setPrintHeader(false);
    $footer->setPrintFooter(false);
    $footer->SetAutoPageBreak(false);
    $footer->SetMargins(0, 0, 0);
    for ($number = 1; $number <= $pages; $number++) {
        $footer->AddPage();
        $footer->SetDrawColor(188, 213, 206);
        $footer->SetLineWidth(0.25);
        $footer->Line(17, 1, 193, 1);
        $footer->SetDrawColor(18, 120, 99);
        $footer->SetLineWidth(0.55);
        $footer->Line(17, 1, 34, 1);
        $footer->SetXY(17, 2);
        $footer->SetFont('helvetica', 'B', 8);
        $footer->SetTextColor(25, 47, 83);
        $footer->Cell(55, 6, 'Portal EaD');
        $footer->SetFillColor(231, 244, 240);
        $footer->RoundedRect(169, 2.5, 24, 5.5, 1.8, '1111', 'F');
        $footer->SetXY(169, 2.5);
        $footer->Cell(24, 5.5, $number . ' / ' . $pages, 0, 0, 'C');
    }
    $footer->Output($output, 'F');
}
