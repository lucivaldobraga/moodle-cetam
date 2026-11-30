<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot . '/lib/testing/generator/lib.php';
require_once $CFG->dirroot . '/course/lib.php';
require_once $CFG->dirroot . '/mod/quiz/locallib.php';

\core\session\manager::set_user(get_admin());
$generator = new testing_data_generator();
$questiongenerator = $generator->get_plugin_generator('core_question');
$self = enrol_get_plugin('self');
if (!enrol_is_enabled('self') || !$self) {
    throw new RuntimeException('A autoinscrição precisa estar habilitada.');
}
$transaction = $DB->start_delegated_transaction();
$category = $DB->get_record('course_categories', ['idnumber' => 'MOODLE-EAD-DEMO']);
if (!$category) {
    $category = core_course_category::create((object) [
        'name' => 'Cursos abertos', 'idnumber' => 'MOODLE-EAD-DEMO',
    ]);
}
$editor = static fn(string $text): array => ['text' => '<p>' . s($text) . '</p>', 'format' => FORMAT_HTML, 'itemid' => 0];
foreach (require __DIR__ . '/cursos-abertos.php' as $code => [$title, $summary, $lessons]) {
    $course = $DB->get_record('course', ['idnumber' => $code, 'category' => $category->id]);
    if ($course) {
        continue;
    }
    $course = create_course((object) [
        'category' => $category->id, 'fullname' => $title, 'shortname' => $code, 'idnumber' => $code,
        'summary' => '<p>' . s($summary) . '</p>', 'summaryformat' => FORMAT_HTML,
        'format' => 'topics', 'numsections' => 3, 'visible' => 1,
    ]);
    $self->add_instance($course, [
        'status' => ENROL_INSTANCE_ENABLED, 'customint6' => 1,
        'roleid' => $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST),
    ]);
    course_create_sections_if_missing($course, [1, 2, 3]);
    foreach (['Unidade 1', 'Unidade 2', 'Questionário final'] as $index => $name) {
        course_update_section($course, get_fast_modinfo($course)->get_section_info($index + 1, MUST_EXIST), ['name' => $name]);
    }
    foreach ($lessons as $index => [$name, $lesson, $practice]) {
        $generator->create_module('page', [
            'course' => $course->id, 'section' => $index + 1, 'name' => $name,
            'intro' => '', 'content' => '<p>' . s($lesson) . '</p><h3>Prática</h3><p>' . s($practice) . '</p>',
            'contentformat' => FORMAT_HTML,
        ]);
    }
    $quiz = $generator->create_module('quiz', [
        'course' => $course->id, 'section' => 3, 'name' => 'Verifique o que aprendeu',
        'intro' => '<p>Responda às questões e confira o feedback ao concluir.</p>', 'grade' => 10,
    ]);
    $cm = get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);
    $context = context_module::instance($cm->id);
    $bank = $questiongenerator->create_question_category(['name' => $title, 'contextid' => $context->id]);
    foreach ($lessons as $index => [, $lesson, , $statement, $correct, $wrong]) {
        $question = question_bank::get_qtype('multichoice')->save_question((object) ['qtype' => 'multichoice'], (object) [
            'category' => $bank->id . ',' . $context->id, 'name' => 'Questão ' . ($index + 1),
            'questiontext' => $editor($statement), 'generalfeedback' => $editor($lesson), 'defaultmark' => 1,
            'status' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY,
            'answer' => [$editor($correct), $editor($wrong)], 'fraction' => [1, 0],
            'feedback' => [$editor(''), $editor('')], 'single' => 1, 'answernumbering' => 'abc', 'shuffleanswers' => 1,
            'correctfeedback' => $editor(''), 'partiallycorrectfeedback' => $editor(''), 'incorrectfeedback' => $editor(''),
        ]);
        quiz_add_quiz_question($question->id, $quiz, 0, 1);
    }
    \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
}
$transaction->allow_commit();
echo "Cursos abertos publicados.\n";
