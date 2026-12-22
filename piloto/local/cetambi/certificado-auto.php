<?php
defined('MOODLE_INTERNAL') || die();

require_once $CFG->dirroot . '/course/lib.php';
require_once $CFG->dirroot . '/course/modlib.php';
require_once $CFG->libdir . '/filelib.php';

/**
 * Gera (e faz cache em disco) as imagens universais de frente e verso (A4 paisagem, 1754x1240 px)
 * para o Simple Certificate de qualquer curso do Portal EaD.
 *
 * @return array{front: string, back: string} Caminhos absolutos dos arquivos PNG.
 */
function local_cetambi_certificate_backgrounds(): array {
    global $CFG;

    $dir = make_temp_directory('portal-certificados-v2');
    $frontpath = $dir . '/portal-certificado-frente.png';
    $backpath = $dir . '/portal-certificado-verso.png';

    if (!is_file($frontpath) || filesize($frontpath) < 1000) {
        local_cetambi_draw_certificate_png($frontpath, false);
    }
    if (!is_file($backpath) || filesize($backpath) < 1000) {
        local_cetambi_draw_certificate_png($backpath, true);
    }

    return ['front' => $frontpath, 'back' => $backpath];
}

/**
 * Desenha a moldura institucional em alta resolução (1754x1240 px, proporção A4 paisagem 297x210mm).
 */
function local_cetambi_draw_certificate_png(string $targetpath, bool $isback): void {
    $w = 1754;
    $h = 1240;
    $im = imagecreatetruecolor($w, $h);
    imageantialias($im, true);

    $bg = imagecolorallocate($im, 251, 252, 254);
    $navy = imagecolorallocate($im, 16, 45, 87);
    $blue = imagecolorallocate($im, 30, 75, 143);
    $softblue = imagecolorallocate($im, 232, 240, 252);
    $emerald = imagecolorallocate($im, 18, 110, 91);
    $gold = imagecolorallocate($im, 198, 153, 58);
    $goldsoft = imagecolorallocate($im, 238, 224, 188);
    $slate = imagecolorallocate($im, 110, 128, 152);
    $white = imagecolorallocate($im, 255, 255, 255);

    imagefilledrectangle($im, 0, 0, $w - 1, $h - 1, $bg);

    // Faixas externas azul-marinho
    imagefilledrectangle($im, 0, 0, $w - 1, 28, $navy);
    imagefilledrectangle($im, 0, $h - 29, $w - 1, $h - 1, $navy);
    imagefilledrectangle($im, 0, 0, 28, $h - 1, $navy);
    imagefilledrectangle($im, $w - 29, 0, $w - 1, $h - 1, $navy);

    // Friso esmeralda e dourado no topo
    imagefilledrectangle($im, 28, 28, $w - 29, 36, $emerald);
    imagefilledrectangle($im, 28, $h - 37, $w - 29, $h - 29, $gold);

    // Moldura dupla interna (azul royal + filete dourado)
    imagesetthickness($im, 4);
    imagerectangle($im, 56, 56, $w - 57, $h - 57, $navy);
    imagesetthickness($im, 2);
    imagerectangle($im, 70, 70, $w - 71, $h - 71, $gold);
    imagerectangle($im, 78, 78, $w - 79, $h - 79, $softblue);

    // Ornamentos geométricos nos 4 cantos
    $corners = [
        [56, 56, 1, 1],
        [$w - 57, 56, -1, 1],
        [56, $h - 57, 1, -1],
        [$w - 57, $h - 57, -1, -1],
    ];
    imagesetthickness($im, 3);
    foreach ($corners as [$cx, $cy, $dx, $dy]) {
        imagefilledrectangle(
            $im,
            min($cx, $cx + $dx * 36),
            min($cy, $cy + $dy * 36),
            max($cx, $cx + $dx * 36),
            max($cy, $cy + $dy * 36),
            $navy
        );
        imagerectangle(
            $im,
            min($cx + $dx * 10, $cx + $dx * 54),
            min($cy + $dy * 10, $cy + $dy * 54),
            max($cx + $dx * 10, $cx + $dx * 54),
            max($cy + $dy * 10, $cy + $dy * 54),
            $gold
        );
    }

    if (!$isback) {
        // Medalhão institucional discreto no topo central
        imagefilledellipse($im, (int) ($w / 2), 145, 86, 86, $navy);
        imagefilledellipse($im, (int) ($w / 2), 145, 72, 72, $gold);
        imagefilledellipse($im, (int) ($w / 2), 145, 62, 62, $navy);
        // Ícone de livro/diploma estilizado dentro do medalhão
        imagefilledrectangle($im, (int) ($w / 2) - 16, 134, (int) ($w / 2) + 16, 156, $white);
        imageline($im, (int) ($w / 2), 132, (int) ($w / 2), 158, $gold);

        // Linhas ornamentais laterais ao medalhão
        imagesetthickness($im, 2);
        imageline($im, (int) ($w / 2) - 260, 145, (int) ($w / 2) - 60, 145, $gold);
        imageline($im, (int) ($w / 2) + 60, 145, (int) ($w / 2) + 260, 145, $gold);

        // Selo dourado de certificação no canto inferior esquerdo
        $sealx = 270;
        $sealy = $h - 195;
        imagefilledellipse($im, $sealx, $sealy, 124, 124, $goldsoft);
        imagefilledellipse($im, $sealx, $sealy, 108, 108, $gold);
        imagefilledellipse($im, $sealx, $sealy, 92, 92, $navy);
        imageellipse($im, $sealx, $sealy, 80, 80, $gold);
        // Fitas do selo
        $ribbonLeft = [
            $sealx - 24, $sealy + 45,
            $sealx - 42, $sealy + 95,
            $sealx - 20, $sealy + 82,
            $sealx - 6,  $sealy + 98,
            $sealx - 6,  $sealy + 48,
        ];
        $ribbonRight = [
            $sealx + 24, $sealy + 45,
            $sealx + 42, $sealy + 95,
            $sealx + 20, $sealy + 82,
            $sealx + 6,  $sealy + 98,
            $sealx + 6,  $sealy + 48,
        ];
        imagefilledpolygon($im, $ribbonLeft, $emerald);
        imagefilledpolygon($im, $ribbonRight, $blue);

        // Linha de assinatura centralizada na base
        imagesetthickness($im, 2);
        imageline($im, (int) ($w / 2) - 210, $h - 180, (int) ($w / 2) + 210, $h - 180, $slate);
    } else {
        // Verso: cabeçalho de registro e caixa reservada para o QR Code de autenticidade
        imagefilledrectangle($im, 110, 115, $w - 111, 175, $softblue);
        imagesetthickness($im, 2);
        imagerectangle($im, 110, 115, $w - 111, 175, $gold);

        // Moldura guia suave para área de validação no canto inferior direito
        imagerectangle($im, $w - 540, $h - 520, $w - 125, $h - 125, $softblue);
    }

    imagepng($im, $targetpath, 6);
    imagedestroy($im);
}

/**
 * Retorna a configuração padrão e dinâmica do Simple Certificate para um curso.
 */
function local_cetambi_default_certificate_spec(stdClass $course): array {
    $profileurl = (new moodle_url('/user/edit.php'))->out(false);
    $secretariaurl = (new moodle_url('/local/secretaria.php'))->out(false);
    $supporturl = (new moodle_url('/local/suporte.php', ['categoria' => 'secretaria', 'subtopico' => 'certificados']))->out(false);

    $intro = '<div class="portal-cert-intro">'
        . '<p><strong>Emissão do Certificado Digital de Conclusão</strong></p>'
        . '<p>Antes de emitir seu certificado, confira se o seu <strong>nome completo</strong> está escrito corretamente no seu <a href="' . s($profileurl) . '">Perfil de Estudante</a>.</p>'
        . '<p>Você também pode emitir declarações e seu Histórico Escolar Digital a qualquer momento na <a href="' . s($secretariaurl) . '">Secretaria Digital</a>, ou solicitar suporte em nossa <a href="' . s($supporturl) . '">Central de Atendimento</a>.</p>'
        . '</div>';

    $fronttext = '<p align="center" style="font-size:10pt;color:#126e5b;letter-spacing:2px;"><b>PORTAL EAD · EDUCAÇÃO A DISTÂNCIA</b></p>'
        . '<p align="center" style="font-size:24pt;color:#102d57;"><b>CERTIFICADO DE CONCLUSÃO</b></p>'
        . '<p align="center" style="font-size:11.5pt;color:#405775;">Certificamos, para os devidos fins acadêmicos e profissionais, que</p>'
        . '<p align="center" style="font-size:21pt;color:#102d57;"><b>{USERNAME}</b></p>'
        . '<p align="center" style="font-size:11.5pt;color:#405775;">concluiu com aproveitamento o curso de formação e qualificação em</p>'
        . '<p align="center" style="font-size:17pt;color:#1e4b8f;"><b>{COURSENAME}</b></p>'
        . '<p align="center" style="font-size:10.5pt;color:#354c68;">realizado na modalidade de Educação a Distância, cumprindo as atividades e avaliações previstas na matriz curricular.</p>'
        . '<p align="center" style="font-size:10.5pt;color:#102d57;">Emitido em <b>{DATE}</b></p>'
        . '<p align="center" style="font-size:8.5pt;color:#506680;"><br><b>Coordenação Acadêmica · Portal EaD</b><br>Certificação Digital Registrada</p>';

    $backtext = '<p align="left" style="font-size:13pt;color:#102d57;"><b>REGISTRO E AUTENTICIDADE DO CERTIFICADO</b></p>'
        . '<p align="left" style="font-size:10.5pt;color:#172e4d;line-height:1.6;">'
        . '<b>Estudante:</b> {USERNAME}<br>'
        . '<b>Curso / Turma:</b> {COURSENAME}<br>'
        . '<b>Data de emissão:</b> {DATE}<br>'
        . '<b>Aproveitamento registrado:</b> {GRADE}<br>'
        . '<b>Código de autenticidade:</b> <b>{CERTIFICATECODE}</b>'
        . '</p>'
        . '<p align="left" style="font-size:9.5pt;color:#405775;line-height:1.5;">'
        . 'Certificado emitido eletronicamente pelo Portal EaD em conformidade com a Lei nº 9.394/1996 (LDB). '
        . 'A autenticidade deste documento pode ser conferida pela leitura do QR Code impresso nesta página ou pelo código de registro na plataforma.'
        . '</p>';

    return [
        'name' => 'Certificado de Conclusão',
        'coursename' => trim($course->fullname),
        'intro' => $intro,
        'introformat' => FORMAT_HTML,
        'width' => 297,
        'height' => 210,
        'certificateimage' => 'portal-certificado-frente.png',
        'certificatetext' => $fronttext,
        'certificatetextformat' => FORMAT_HTML,
        'certificatetextx' => 18,
        'certificatetexty' => 38,
        'outcome' => 0,
        'certdate' => -2,
        'certdatefmt' => '',
        'certgrade' => 1,
        'gradefmt' => 1,
        'emailfrom' => '',
        'emailothers' => '',
        'emailteachers' => 0,
        'reportcert' => 1,
        'delivery' => 0,
        'requiredtime' => 0,
        'printqrcode' => 1,
        'qrcodefirstpage' => 0,
        'codex' => 215,
        'codey' => 126,
        'enablesecondpage' => 1,
        'secondpagex' => 22,
        'secondpagey' => 24,
        'secondpagetext' => $backtext,
        'secondpagetextformat' => FORMAT_HTML,
        'secondimage' => 'portal-certificado-verso.png',
        'timestartdatefmt' => '',
        'usesignature' => 0,
    ];
}

/**
 * Grava as imagens universais de frente e verso na filearea do contexto do módulo Simple Certificate.
 */
function local_cetambi_attach_certificate_images(int $modcontextid): void {
    $paths = local_cetambi_certificate_backgrounds();
    $fs = get_file_storage();

    foreach ([1 => ['portal-certificado-frente.png', $paths['front']], 2 => ['portal-certificado-verso.png', $paths['back']]] as $itemid => [$filename, $filepath]) {
        $existing = $fs->get_file($modcontextid, 'mod_simplecertificate', 'image', $itemid, '/', $filename);
        if ($existing) {
            continue;
        }
        $fs->delete_area_files($modcontextid, 'mod_simplecertificate', 'image', $itemid);
        $fs->create_file_from_pathname([
            'contextid' => $modcontextid,
            'component' => 'mod_simplecertificate',
            'filearea' => 'image',
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => $filename,
        ], $filepath);
    }
}

/**
 * Configura os padrões globais do plugin mod_simplecertificate para que qualquer certificado criado
 * manualmente também já nasça com o layout universal do Portal EaD.
 */
function local_cetambi_configure_simplecertificate_defaults(): void {
    global $DB;
    if (!$DB->record_exists('modules', ['name' => 'simplecertificate'])) {
        return;
    }
    $dummy = (object) ['fullname' => '{COURSENAME}'];
    $spec = local_cetambi_default_certificate_spec($dummy);
    foreach ([
        'width' => $spec['width'],
        'height' => $spec['height'],
        'certificatetext' => $spec['certificatetext'],
        'certificatetextx' => $spec['certificatetextx'],
        'certificatetexty' => $spec['certificatetexty'],
        'enablesecondpage' => $spec['enablesecondpage'],
        'secondpagex' => $spec['secondpagex'],
        'secondpagey' => $spec['secondpagey'],
        'secondpagetext' => $spec['secondpagetext'],
        'certdate' => $spec['certdate'],
        'certgrade' => $spec['certgrade'],
        'gradefmt' => $spec['gradefmt'],
        'printqrcode' => $spec['printqrcode'],
        'qrcodefirstpage' => $spec['qrcodefirstpage'],
        'codex' => $spec['codex'],
        'codey' => $spec['codey'],
        'delivery' => $spec['delivery'],
    ] as $key => $val) {
        set_config($key, $val, 'simplecertificate');
    }
}

/**
 * Garante automaticamente que o curso possua uma atividade Simple Certificate padronizada
 * com o design universal do Portal EaD, sem necessidade de criar ou enviar imagens manualmente por curso.
 */
function local_cetambi_ensure_course_certificate(stdClass $course, bool $forceupdate = false): ?int {
    $lock = \core\lock\lock_config::get_lock_factory('local_cetambi')
        ->get_lock('certificate-course-' . $course->id, 10);
    if (!$lock) {
        throw new moodle_exception('locktimeout');
    }
    try {
        return local_cetambi_update_course_certificate($course, $forceupdate);
    } finally {
        $lock->release();
    }
}

function local_cetambi_update_course_certificate(stdClass $course, bool $forceupdate = false): ?int {
    global $DB;

    if ((int) $course->id === SITEID) {
        return null;
    }
    $module = $DB->get_record('modules', ['name' => 'simplecertificate', 'visible' => 1]);
    if (!$module) {
        return null;
    }

    $spec = local_cetambi_default_certificate_spec($course);
    $instances = $DB->get_records('simplecertificate', ['course' => $course->id], 'id ASC');

    if ($instances) {
        $firstid = null;
        $changed = false;
        foreach ($instances as $instance) {
            $firstid ??= (int) $instance->id;
            $cm = get_coursemodule_from_instance('simplecertificate', $instance->id, $course->id, false, IGNORE_MISSING);
            if (!$cm) {
                continue;
            }
            $modcontext = context_module::instance($cm->id);
            $needsupgrade = $forceupdate
                || stripos((string) $instance->intro, 'cetam') !== false
                || stripos((string) $instance->name, 'Certificado_') !== false
                || in_array($instance->certificateimage, ['', 'Roberta  Luana.PNG'], true)
                || in_array($instance->secondimage, ['', 'verso_informaticaavançada.png'], true);

            if ($needsupgrade) {
                foreach ($spec as $k => $v) {
                    if (in_array($k, ['requiredtime', 'emailfrom', 'emailothers', 'emailteachers'], true)) {
                        continue;
                    }
                    $instance->$k = $v;
                }
                $instance->timemodified = time();
                $DB->update_record('simplecertificate', $instance);
                local_cetambi_attach_certificate_images($modcontext->id);
                // Marcar emissões antigas para regenerar o PDF com o novo design no próximo download.
                $DB->set_field('simplecertificate_issues', 'haschange', 1, ['certificateid' => $instance->id]);
                $changed = true;
            }
        }
        if ($changed) {
            rebuild_course_cache($course->id, true);
        }
        return $firstid;
    }

    // Criar automaticamente a atividade de Certificado de Conclusão na última seção do curso.
    $sections = $DB->get_records('course_sections', ['course' => $course->id], 'section ASC');
    $targetsection = 1;
    foreach ($sections as $sec) {
        if ((int) $sec->section > 0) {
            $targetsection = (int) $sec->section;
        }
        if (stripos((string) $sec->name, 'certificad') !== false || stripos((string) $sec->name, 'avalia') !== false) {
            $targetsection = (int) $sec->section;
        }
    }

    $record = (object) array_merge($spec, [
        'course' => $course->id,
        'timecreated' => time(),
        'timemodified' => time(),
    ]);
    $transaction = $DB->start_delegated_transaction();
    $instanceid = $DB->insert_record('simplecertificate', $record);

    $cm = new stdClass();
    $cm->course = $course->id;
    $cm->module = $module->id;
    $cm->instance = $instanceid;
    $cm->section = 0;
    $cm->idnumber = '';
    $cm->added = time();
    $conditions = [];
    $gradeitem = $DB->get_record('grade_items', ['courseid' => $course->id, 'itemtype' => 'course']);
    if ($gradeitem && (float) $gradeitem->gradepass > 0 && $gradeitem->grademax > $gradeitem->grademin) {
        $conditions[] = ['type' => 'grade', 'id' => (int) $gradeitem->id,
            'min' => 100 * ($gradeitem->gradepass - $gradeitem->grademin)
                / ($gradeitem->grademax - $gradeitem->grademin)];
    }
    $activities = $DB->get_records_select('course_modules',
        'course = :course AND completion > 0 AND deletioninprogress = 0 AND module <> :certificate',
        ['course' => $course->id, 'certificate' => $module->id], 'id', 'id');
    foreach ($activities as $activity) {
        $conditions[] = ['type' => 'completion', 'cm' => (int) $activity->id, 'e' => COMPLETION_COMPLETE];
    }
    $cm->availability = $conditions
        ? json_encode(['op' => '&', 'c' => $conditions, 'showc' => array_fill(0, count($conditions), true)])
        : null;
    $cm->visible = $conditions ? 1 : 0;
    $cm->visibleoncoursepage = 1;
    $cm->visibleold = $cm->visible;
    $cm->groupmode = 0;
    $cm->groupingid = 0;
    $cm->completion = 0;
    $cm->id = add_course_module($cm);

    course_add_cm_to_section($course->id, $cm->id, $targetsection);
    $modcontext = context_module::instance($cm->id);
    local_cetambi_attach_certificate_images($modcontext->id);
    rebuild_course_cache($course->id, true);

    $transaction->allow_commit();
    return (int) $instanceid;
}
