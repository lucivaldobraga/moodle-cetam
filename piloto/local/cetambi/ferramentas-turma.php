<?php
require_once dirname(__DIR__, 3) . '/config.php';
require_once $CFG->dirroot . '/course/modlib.php';
require_once $CFG->libdir . '/formslib.php';
require_once $CFG->libdir . '/resourcelib.php';
require_once __DIR__ . '/turma-atividades.php';

function local_cetambi_course_tool(string $route, string $title, string $capability): array {
    global $PAGE;
    $course = get_course(required_param('id', PARAM_INT));
    require_login($course);
    $context = context_course::instance($course->id);
    require_capability('moodle/course:manageactivities', $context);
    require_capability($capability, $context);
    $url = new moodle_url('/local/cetambi/' . $route . '.php', ['id' => $course->id]);
    $PAGE->set_url($url);
    $PAGE->set_pagelayout('incourse');
    $PAGE->set_title($title);
    $PAGE->set_heading($title);
    return [$course, $context, $url];
}

abstract class local_cetambi_section_form extends moodleform {
    protected function add_course_fields(bool $selectsection = true): void {
        $form = $this->_form;
        $form->addElement('hidden', 'id', $this->_customdata->id);
        $form->setType('id', PARAM_INT);
        $form->addElement('text', 'title', 'Título', ['maxlength' => 100]);
        $form->setType('title', PARAM_TEXT);
        $form->addRule('title', 'Informe um título.', 'required', null, 'client');
        if (!$selectsection) {
            return;
        }
        $sections = [];
        foreach (get_fast_modinfo($this->_customdata)->get_section_info_all() as $number => $section) {
            $sections[$number] = get_section_name($this->_customdata, $section);
        }
        $form->addElement('select', 'section', 'Seção do curso', $sections);
        $form->setType('section', PARAM_INT);
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (trim($data['title']) === '' || core_text::strlen($data['title']) > 100) {
            $errors['title'] = 'Informe um título de até 100 caracteres.';
        }
        if (isset($data['section']) && !get_fast_modinfo($this->_customdata)->get_section_info($data['section'])) {
            $errors['section'] = 'Escolha uma seção disponível.';
        }
        return $errors;
    }
}
