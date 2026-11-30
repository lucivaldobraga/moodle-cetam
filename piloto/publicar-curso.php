<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/lib/testing/generator/lib.php';
require_once $CFG->dirroot . '/course/lib.php';
require_once $CFG->dirroot . '/mod/quiz/locallib.php';
require_once $CFG->dirroot . '/mod/feedback/lib.php';
require_once $CFG->libdir . '/completionlib.php';
require_once $CFG->dirroot . '/completion/criteria/completion_criteria.php';
require_once $CFG->dirroot . '/completion/criteria/completion_criteria_activity.php';
require_once $CFG->dirroot . '/backup/util/includes/backup_includes.php';

$admin = get_admin();
\core\session\manager::set_user($admin);
$course = $DB->get_record('course', ['shortname' => 'INFO-BASICA'], '*', MUST_EXIST);
$units = require __DIR__ . '/informatica.php';
$generator = new testing_data_generator();
$questiongenerator = $generator->get_plugin_generator('core_question');
$transaction = $DB->start_delegated_transaction();

$summaries = [
    ['Boas-vindas', trim(file_get_contents(__DIR__ . '/boas-vindas-informatica.html'))],
    ['Programação', 'Comece por aqui para conhecer os objetivos e planejar seus estudos.'],
    ['Apoio ao estudante', 'Consulte o tutor de estudos para tirar dúvidas sobre o material das aulas.'],
];
foreach ($units as $index => [$title, $summary]) {
    $summaries[] = ['Unidade ' . ($index + 1) . ' — ' . $title, $summary];
}
$summaries[] = ['Feedback', 'Conte como foi sua experiência com o curso.'];
$summaries[] = ['Certificação', 'Consulte os critérios de conclusão e encontre seu certificado.'];
course_create_sections_if_missing($course, range(0, count($summaries) - 1));
$sections = $DB->get_records('course_sections', ['course' => $course->id], '', 'section,id,name,summary,summaryformat');
foreach ($summaries as $index => [$title, $summary]) {
    $html = $index === 0 ? $summary : '<p class="cetam-section-intro">' . s($summary) . '</p>';
    if ($sections[$index]->name !== $title || $sections[$index]->summary !== $html) {
        course_update_section($course, $sections[$index], [
            'name' => $title, 'summary' => $html, 'summaryformat' => FORMAT_HTML,
        ]);
    }
}

$module = static function (string $type, string $code, array $record) use ($course, $generator, $DB) {
    $existing = $DB->get_record('course_modules', ['course' => $course->id, 'idnumber' => $code]);
    if ($existing) {
        return $DB->get_record($type, ['id' => $existing->instance], '*', MUST_EXIST);
    }
    return $generator->create_module($type, ['course' => $course->id, 'idnumber' => $code] + $record);
};
$page = static function (string $code, int $section, string $name, string $html, bool $tracked = false) use ($module) {
    return $module('page', $code, [
        'section' => $section, 'name' => $name, 'intro' => '', 'content' => '<div class="cetam-lesson">' . $html . '</div>',
        'contentformat' => FORMAT_HTML, 'completion' => $tracked ? COMPLETION_TRACKING_MANUAL : COMPLETION_TRACKING_NONE,
    ]);
};

$page('ib-programa', 1, 'Apresentação e objetivos do curso',
    '<p>Este curso parte do uso cotidiano do computador e termina com uma apresentação completa. '
    . 'Você vai planejar uma oficina fictícia, documentar sua programação, calcular os custos e apresentar o plano.</p>'
    . '<h3>O que você vai aprender</h3><ol><li>Organizar arquivos e usar a internet com segurança.</li>'
    . '<li>Preparar e revisar um roteiro no Word.</li><li>Calcular um orçamento e criar um gráfico no Excel.</li>'
    . '<li>Preparar e apresentar slides no PowerPoint.</li></ol>'
    . '<h3>Do que você precisa</h3><p>Um computador com acesso aos aplicativos. Os passos usam os nomes das guias em português. '
    . 'Se você usar a versão web ou outro editor compatível, alguns comandos podem aparecer em locais diferentes.</p>');
$page('ib-roteiro', 1, 'Roteiro de estudos e projeto prático',
    '<p>Estude uma unidade por vez. Leia as aulas, faça as práticas com seus próprios arquivos e responda ao questionário. '
    . 'Cada questionário tem cinco questões com feedback e aceita novas tentativas.</p>'
    . '<h3>Projeto Oficina</h3><ol><li>Crie uma pasta de trabalho com subpastas para documentos, planilhas e slides.</li>'
    . '<li>Monte o roteiro da oficina no Word e exporte uma cópia em PDF.</li>'
    . '<li>Calcule o orçamento no Excel e crie um gráfico dos custos.</li>'
    . '<li>Prepare cinco slides com o objetivo, a programação, os custos e os próximos passos.</li></ol>'
    . '<h3>Concluir o curso</h3><p>Obtenha pelo menos 6 de 10 em cada um dos quatro questionários. '
    . 'A pesquisa de feedback é opcional.</p>');

$editor = static fn(string $text): array => ['text' => $text, 'format' => FORMAT_HTML, 'itemid' => 0];
$required = [];
foreach ($units as $index => [$title, $summary, $lessons, $questions]) {
    $unit = $index + 1;
    $section = $index + 3;
    foreach ($lessons as $lesson => [$name, $paragraphs, $practice]) {
        $number = $lesson + 1;
        $html = '<p class="cetam-eyebrow">Unidade ' . $unit . ' · Aula ' . $number . '</p><h3>Conceitos e exemplos</h3>';
        foreach ($paragraphs as $paragraph) {
            $html .= '<p>' . s($paragraph) . '</p>';
        }
        $html .= '<aside class="cetam-practice"><h3>Pratique no projeto Oficina</h3><p>' . s($practice) . '</p></aside>';
        $page("ib-u{$unit}-a{$number}", $section, "{$unit}.{$number} {$name}", $html, true);
    }

    $quiz = $module('quiz', "ib-u{$unit}-quiz", [
        'section' => $section, 'name' => "Atividade {$unit} — {$title}",
        'intro' => '<p>Responda às cinco questões. A nota mínima é 6 de 10. Consulte o feedback e tente novamente se precisar.</p>',
        'questionsperpage' => 1, 'grade' => 10, 'completion' => COMPLETION_TRACKING_AUTOMATIC,
        'completionusegrade' => 1, 'completiongradeitemnumber' => 0, 'completionpassgrade' => 1,
    ]);
    $cm = get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);
    $required[$cm->id] = 1;
    if (!$DB->record_exists('quiz_slots', ['quizid' => $quiz->id])) {
        $context = context_module::instance($cm->id);
        $category = $questiongenerator->create_question_category(['name' => $title, 'contextid' => $context->id]);
        foreach ($questions as $number => [$statement, $answers, $feedback]) {
            $question = question_bank::get_qtype('multichoice')->save_question((object) ['qtype' => 'multichoice'], (object) [
                'category' => $category->id . ',' . $context->id,
                'name' => "Unidade {$unit} · Questão " . ($number + 1),
                'questiontext' => $editor('<p>' . s($statement) . '</p>'),
                'generalfeedback' => $editor('<p>' . s($feedback) . '</p>'),
                'defaultmark' => 1,
                'status' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY,
                'answer' => array_map(static fn($answer) => $editor(s($answer)), $answers),
                'fraction' => [1, 0, 0],
                'feedback' => array_fill(0, 3, $editor('')),
                'single' => 1, 'answernumbering' => 'abc', 'shuffleanswers' => 1,
                'correctfeedback' => $editor(''), 'partiallycorrectfeedback' => $editor(''), 'incorrectfeedback' => $editor(''),
            ]);
            quiz_add_quiz_question($question->id, $quiz, 0, 1);
        }
        \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        $gradeitem = grade_item::fetch([
            'courseid' => $course->id, 'itemtype' => 'mod', 'itemmodule' => 'quiz',
            'iteminstance' => $quiz->id, 'itemnumber' => 0,
        ]);
        $gradeitem->gradepass = 6;
        $gradeitem->update();
    }
}

$feedback = $module('feedback', 'ib-feedback', [
    'section' => 7, 'name' => 'Avaliação do curso',
    'intro' => '<p>Pesquisa opcional e anônima sobre a experiência de estudo.</p>', 'anonymous' => FEEDBACK_ANONYMOUS_YES,
]);
if (!$DB->record_exists('feedback_item', ['feedback' => $feedback->id])) {
    $feedbackgenerator = $generator->get_plugin_generator('mod_feedback');
    foreach (['O que ajudou você a aprender?', 'O que podemos melhorar nas aulas ou na navegação?'] as $question) {
        $feedbackgenerator->create_item_textarea($feedback, ['name' => $question, 'required' => 0]);
    }
}
$page('ib-certificado', 8, 'Como acessar seu certificado',
    '<p>Quando obtiver a nota mínima nos quatro questionários, aguarde o Moodle atualizar a conclusão. '
    . 'Depois, abra <strong>Painel → Meus certificados</strong> para baixar o PDF.</p>'
    . '<p>O certificado emitido neste ambiente identifica a conclusão do curso piloto.</p>');

$oldactivities = [
    'page' => ['Organizando arquivos e pastas', 3],
    'quiz' => ['Questionário — Arquivos e pastas', 3],
    'url' => ['Tutor de estudos', 2],
];
foreach ($oldactivities as $type => [$name, $section]) {
    $existing = $DB->get_record($type, ['course' => $course->id, 'name' => $name]);
    if ($existing) {
        $cm = get_coursemodule_from_instance($type, $existing->id, $course->id, false, MUST_EXIST);
        if ($cm->section != $sections[$section]->id) {
            moveto_module($cm, $DB->get_record('course_sections', ['id' => $sections[$section]->id], '*', MUST_EXIST));
        }
        if ($type !== 'url') {
            $oldcriterion = $DB->get_record('course_completion_criteria', ['course' => $course->id, 'moduleinstance' => $cm->id]);
            if ($oldcriterion) {
                (new completion_criteria_activity((array) $oldcriterion))->delete();
            }
        }
    }
}
foreach (array_keys($required) as $cmid) {
    if ($DB->record_exists('course_completion_criteria', ['course' => $course->id, 'moduleinstance' => $cmid])) {
        unset($required[$cmid]);
    }
}
if ($required) {
    $criteria = new completion_criteria_activity();
    $data = (object) ['id' => $course->id, 'criteria_activity' => $required];
    $criteria->update_config($data);
}
rebuild_course_cache($course->id, true);
$transaction->allow_commit();

$filename = 'informatica-basica-completo.mbz';
$backup = new backup_controller(backup::TYPE_1COURSE, $course->id, backup::FORMAT_MOODLE,
    backup::INTERACTIVE_YES, backup::MODE_GENERAL, $admin->id);
$backup->get_plan()->get_setting('users')->set_value(false);
$backup->get_plan()->get_setting('filename')->set_value($filename);
$backup->finish_ui();
$backup->execute_plan();
$file = $backup->get_results()['backup_destination'];
if (!$file->copy_content_to('/tmp/' . $filename)) {
    throw new RuntimeException('Falha ao gravar o backup.');
}
$backup->destroy();
echo "Curso publicado e backup gerado.\n";
