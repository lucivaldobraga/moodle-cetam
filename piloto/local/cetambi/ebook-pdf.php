<?php
defined('MOODLE_INTERNAL') || die();

function local_cetambi_can_convert_word(): bool {
    return function_exists('exec') && is_executable('/usr/bin/libreoffice') && is_executable('/usr/bin/timeout');
}

function local_cetambi_ebook_themes(): array {
    return [
        'editorial_blue' => [
            'label' => 'Azul Editorial (Padrão)',
            'deep' => [15, 39, 71],
            'primary' => [30, 75, 143],
            'accent' => [20, 132, 109],
            'tint' => [241, 246, 253],
            'soft' => [228, 238, 251],
            'muted' => [82, 104, 132],
            'rule' => [210, 224, 240],
        ],
        'academic_green' => [
            'label' => 'Verde Acadêmico',
            'deep' => [14, 59, 51],
            'primary' => [18, 110, 91],
            'accent' => [196, 145, 52],
            'tint' => [241, 248, 246],
            'soft' => [223, 240, 235],
            'muted' => [72, 104, 97],
            'rule' => [203, 226, 219],
        ],
        'classic_slate' => [
            'label' => 'Clássico Grafite',
            'deep' => [26, 35, 50],
            'primary' => [51, 65, 85],
            'accent' => [37, 99, 235],
            'tint' => [244, 246, 250],
            'soft' => [231, 236, 244],
            'muted' => [92, 105, 124],
            'rule' => [214, 220, 230],
        ],
    ];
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
    $themes = local_cetambi_ebook_themes();
    $themekey = $preview->theme ?? 'editorial_blue';
    $palette = $themes[$themekey] ?? $themes['editorial_blue'];

    if (!empty($branding->ebookcolor) && preg_match('/^#[0-9a-f]{6}$/i', $branding->ebookcolor) && $themekey === 'editorial_blue') {
        $palette['primary'] = sscanf($branding->ebookcolor, '#%2x%2x%2x');
    }

    [$deepR, $deepG, $deepB] = $palette['deep'];
    [$priR, $priG, $priB] = $palette['primary'];
    [$accR, $accG, $accB] = $palette['accent'];
    [$tintR, $tintG, $tintB] = $palette['tint'];
    [$softR, $softG, $softB] = $palette['soft'];
    [$mutR, $mutG, $mutB] = $palette['muted'];
    [$ruleR, $ruleG, $ruleB] = $palette['rule'];

    $storage = get_file_storage();
    $logos = $storage->get_area_files(context_system::instance()->id, 'local_cetambi', 'ebooklogo', 0, 'id', false);
    $assets = is_dir($CFG->dirroot . '/portal-assets')
        ? $CFG->dirroot . '/portal-assets/'
        : $CFG->dirroot . '/cetam-assets/';

    $title = trim((string) ($preview->title ?? 'Material de Estudo'));
    $subtitle = trim((string) ($preview->subtitle ?? ''));
    $author = trim((string) ($preview->author ?? ''));
    $coursename = trim((string) ($preview->coursename ?? ''));
    $includehalftitle = !empty($preview->halftitle);
    $kicker = trim((string) ($branding->ebookheader ?? '')) ?: 'MATERIAL DIDÁTICO DIGITAL';
    $year = date('Y');

    // Cover inspired by a study handout: subtle pattern, folded masthead, title band.
    $cover = new pdf('P', 'mm', 'A4');
    $cover->setPrintHeader(false);
    $cover->setPrintFooter(false);
    $cover->SetAutoPageBreak(false);
    $cover->SetMargins(0, 0, 0);
    $cover->AddPage();
    $w = $cover->getPageWidth();
    $h = $cover->getPageHeight();
    $cover->SetFillColor(255, 255, 255);
    $cover->Rect(0, 0, $w, $h, 'F');
    $iconpath = $assets . 'portal-ead-icone.png';
    $logodata = ($logo = reset($logos)) ? '@' . $logo->get_content() : $assets . 'portal-ead-logo.png';
    if (is_file($iconpath)) {
        $cover->SetAlpha(0.055);
        for ($py = 8; $py < 214; $py += 22) {
            for ($px = 5; $px < 210; $px += 23) {
                $cover->Image($iconpath, $px, $py, 15);
            }
        }
        $cover->SetAlpha(1);
    }
    $cover->SetFillColor($ruleR, $ruleG, $ruleB);
    $cover->Polygon([0, 0, $w, 0, $w / 2, 89], 'F');
    $cover->SetFillColor(255, 255, 255);
    $cover->Polygon([0, 0, $w, 0, $w / 2, 84], 'F');
    if (str_starts_with($logodata, '@') || is_file($logodata)) {
        $cover->Image($logodata, 57, 18, 96, 0, '', '', '', false, 300, '', false, false, 0, true);
    }
    $cover->SetFillColor($priR, $priG, $priB);
    $cover->Rect(0, 212, $w, $h - 212, 'F');
    $cover->SetFillColor($accR, $accG, $accB);
    $cover->Rect(0, 210.5, $w, 1.5, 'F');
    $cover->SetFillColor(255, 255, 255);
    $cover->Polygon([0, 212, 49, 212, 66, 235, 59, 265, 40, $h, 0, $h], 'F');
    if (is_file($iconpath)) {
        $cover->Image($iconpath, 5, 238, 46);
    }
    $cover->SetTextColor(255, 255, 255);
    $cover->SetXY(73, 221);
    $cover->SetFont('helvetica', 'B', 8);
    $cover->Cell(122, 5, core_text::strtoupper($kicker), 0, 1);
    for ($fontsize = 23; $fontsize >= 12; $fontsize--) {
        $cover->SetFont('helvetica', 'B', $fontsize);
        if ($cover->getStringHeight(122, $title) <= 34) { break; }
    }
    $cover->SetXY(73, 232);
    $cover->MultiCell(122, 7, $title, 0, 'L', false, 1, '', '', true, 0, false, true, 34, 'T', true);
    $cover->SetFont('helvetica', '', 9);
    $cover->SetXY(73, 268);
    $cover->MultiCell(122, 4.5, $subtitle !== '' ? $subtitle : $coursename, 0, 'L', false, 1, '', '', true, 0, false, true, 10, 'T', true);
    $cover->SetXY(73, 284);
    $cover->Cell(122, 5, $author !== '' ? $author : 'Portal EaD · ' . $year, 0, 1);

    // === 2. FOLHA DE ROSTO EDITORIAL (OPCIONAL) ===
    if ($includehalftitle) {
        $cover->AddPage();
        $cover->SetFillColor(255, 255, 255);
        $cover->Rect(0, 0, $w, $h, 'F');
        $cover->SetFillColor($priR, $priG, $priB);
        $cover->Rect(22, 24, 18, 1.2, 'F');

        $cover->SetXY(22, 32);
        $cover->SetFont('helvetica', 'B', 8.5);
        $cover->SetTextColor($accR, $accG, $accB);
        $cover->Cell($w - 44, 5, 'FOLHA DE ROSTO · ' . core_text::strtoupper($kicker), 0, 1, 'L');

        $cover->SetXY(22, 54);
        $cover->SetFont('helvetica', 'B', 22);
        $cover->SetTextColor($deepR, $deepG, $deepB);
        $cover->MultiCell($w - 44, 10, $title, 0, 'L');

        if ($subtitle !== '') {
            $cover->Ln(3);
            $cover->SetX(22);
            $cover->SetFont('helvetica', '', 12.5);
            $cover->SetTextColor($mutR, $mutG, $mutB);
            $cover->MultiCell($w - 44, 6.5, $subtitle, 0, 'L');
        }

        // Ficha técnica na base da folha de rosto.
        $boxy = $h - 74;
        $cover->SetFillColor($tintR, $tintG, $tintB);
        $cover->SetDrawColor($ruleR, $ruleG, $ruleB);
        $cover->SetLineWidth(0.3);
        $cover->RoundedRect(22, $boxy, $w - 44, 48, 3, '1111', 'DF');

        $cover->SetXY(28, $boxy + 7);
        $cover->SetFont('helvetica', 'B', 9);
        $cover->SetTextColor($deepR, $deepG, $deepB);
        $cover->Cell($w - 56, 5, 'Informações da edição', 0, 1, 'L');

        $lines = [];
        if ($coursename !== '') {
            $lines[] = 'Curso: ' . $coursename;
        }
        if ($author !== '') {
            $lines[] = 'Autoria / Organização: ' . $author;
        }
        $lines[] = 'Publicação digital: Portal EaD (' . $year . ')';
        $lines[] = 'Este e-book foi preparado para leitura em tela e impressão em formato A4.';

        $cover->SetX(28);
        $cover->SetFont('helvetica', '', 9);
        $cover->SetTextColor($mutR, $mutG, $mutB);
        $cover->MultiCell($w - 56, 5.5, implode("\n", $lines), 0, 'L');
    }

    $directory = make_request_directory();
    $coverpath = $directory . '/capa.pdf';
    $bodypath = is_string($body) ? $body : $directory . '/miolo.pdf';
    $result = $directory . '/ebook.pdf';
    $cover->Output($coverpath, 'F');
    if ($body instanceof stored_file) {
        $body->copy_content_to($bodypath);
    }

    // === 3. CABEÇALHO VETORIAL LIMPO DO MIOLO ===
    $shorttitle = core_text::strlen($title) > 58 ? core_text::substr($title, 0, 55) . '...' : $title;
    $header = new pdf('L', 'mm', [210, 13]);
    $header->setPrintHeader(false);
    $header->setPrintFooter(false);
    $header->SetAutoPageBreak(false);
    $header->SetMargins(0, 0, 0);
    $header->AddPage();

    $header->SetXY(17, 2);
    $header->SetFont('helvetica', 'I', 8);
    $header->SetTextColor($deepR, $deepG, $deepB);
    $header->Cell(115, 5, $shorttitle, 0, 0, 'L');
    $header->SetXY(134, 2);
    $header->SetFont('helvetica', '', 7);
    $header->SetTextColor($accR, $accG, $accB);
    $header->Cell(59, 5, core_text::substr($author, 0, 44), 0, 0, 'R');
    $header->SetDrawColor($ruleR, $ruleG, $ruleB);
    $header->SetLineWidth(0.25);
    $header->Line(17, 9, 193, 9);

    $headerpath = $directory . '/cabecalho.pdf';
    $header->Output($headerpath, 'F');

    // === 4. RODAPÉ EDITORIAL COM NUMERAÇÃO ===
    $footerpath = $directory . '/rodapes.pdf';
    local_cetambi_ebook_footers($bodypath, $footerpath, $palette, $coursename !== '' ? $coursename : 'Material de Estudo', $includehalftitle ? 2 : 1);

    $watermarkpath = $directory . '/marca.pdf';
    $watermark = new pdf('P', 'mm', 'A4');
    $watermark->setPrintHeader(false); $watermark->setPrintFooter(false);
    $watermark->SetMargins(0, 0, 0); $watermark->SetAutoPageBreak(false); $watermark->AddPage();
    if (is_file($iconpath)) {
        $watermark->SetAlpha(0.035);
        $watermark->Image($iconpath, 53, 104, 104);
        $watermark->SetAlpha(1);
    }
    $watermark->Output($watermarkpath, 'F');
    $brandedpath = $directory . '/miolo-timbrado.pdf';
    exec('/usr/bin/timeout --kill-after=3s 30s /usr/bin/python3 ' . escapeshellarg(__DIR__ . '/ebook-timbrado.py')
        . ' ' . escapeshellarg($bodypath) . ' ' . escapeshellarg($headerpath) . ' ' . escapeshellarg($footerpath) . ' ' . escapeshellarg($brandedpath) . ' ' . escapeshellarg($watermarkpath),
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

/** Generates a clean editorial footer with page numbering for interior pages. */
function local_cetambi_ebook_footers(string $bodypath, string $output, array $palette, string $label, int $offset = 1): void {
    exec('LC_ALL=C /usr/bin/pdfinfo ' . escapeshellarg($bodypath), $info, $status);
    if ($status !== 0 || !preg_match('/^Pages:\s+(\d+)$/m', implode("\n", $info), $match)) {
        throw new moodle_exception('error');
    }
    $pages = (int) $match[1];
    [$deepR, $deepG, $deepB] = $palette['deep'];
    [$accR, $accG, $accB] = $palette['accent'];
    [$softR, $softG, $softB] = $palette['soft'];
    [$mutR, $mutG, $mutB] = $palette['muted'];
    [$ruleR, $ruleG, $ruleB] = $palette['rule'];

    $shortlabel = core_text::strlen($label) > 64 ? core_text::substr($label, 0, 61) . '...' : $label;

    $footer = new pdf('L', 'mm', [210, 12]);
    $footer->setPrintHeader(false);
    $footer->setPrintFooter(false);
    $footer->SetAutoPageBreak(false);
    $footer->SetMargins(0, 0, 0);
    for ($number = 1; $number <= $pages; $number++) {
        $footer->AddPage();
        $footer->SetDrawColor($mutR, $mutG, $mutB);
        $footer->SetLineWidth(0.25);
        $footer->RoundedRect(17, 1.5, 176, 8, 3, '1111', 'D');
        $footer->SetXY(21, 3);
        $footer->SetFont('helvetica', '', 7.5);
        $footer->SetTextColor($deepR, $deepG, $deepB);
        $domain = (string) parse_url($GLOBALS['CFG']->wwwroot, PHP_URL_HOST);
        $footer->Cell(137, 5, ($number + $offset) . ' de ' . ($pages + $offset) . ' | ' . $domain, 0, 0, 'L');
        $assetdir = is_dir($GLOBALS['CFG']->dirroot . '/portal-assets') ? '/portal-assets/' : '/cetam-assets/';
        $footerlogo = $GLOBALS['CFG']->dirroot . $assetdir . 'portal-ead-logo.png';
        if (is_file($footerlogo)) { $footer->Image($footerlogo, 158, 3, 30); }

    }
    $footer->Output($output, 'F');
}
