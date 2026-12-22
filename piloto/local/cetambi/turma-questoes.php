<?php
defined('MOODLE_INTERNAL') || die();
require_once $CFG->libdir . '/questionlib.php';

/** Return only ready, latest question versions the current user can view and use. */
function local_cetambi_reusable_questions(?array $ids = null): array {
    global $DB;
    $params = ['ready' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY];
    $filter = '';
    if ($ids !== null) {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) { return []; }
        if (count($ids) > 20 || min($ids) < 1) { throw new invalid_parameter_exception('Use até 20 questões.'); }
        [$where, $inparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'reuse');
        $filter = ' AND q.id ' . $where;
        $params += $inparams;
    }
    $sql = "SELECT q.id, q.name, q.createdby, q.qtype, q.defaultmark, qc.contextid, qc.name AS categoryname,
                   qv.questionbankentryid, qv.version
              FROM {question} q
              JOIN {question_versions} qv ON qv.questionid = q.id
              JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
              JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
             WHERE qv.status = :ready
               AND qv.version = (SELECT MAX(v.version) FROM {question_versions} v WHERE v.questionbankentryid = qv.questionbankentryid)
                   $filter
          ORDER BY q.name, q.id";
    $recordset = $DB->get_recordset_sql($sql, $params);
    $available = [];
    try {
        foreach ($recordset as $question) {
            if ($question->qtype === 'description' || !question_bank::is_qtype_installed($question->qtype)
                    || !question_has_capability_on($question, 'use') || !question_has_capability_on($question, 'view')) { continue; }
            $available[(int)$question->id] = $question;
            if ($ids === null && count($available) >= 200) { break; }
        }
    } finally { $recordset->close(); }
    if ($ids !== null && count($available) !== count($ids)) {
        throw new invalid_parameter_exception('Uma questão selecionada foi alterada, ocultada ou não está disponível para sua conta. Selecione novamente.');
    }
    return $available;
}

function local_cetambi_reusable_question_options(): array {
    $options = [];
    foreach (local_cetambi_reusable_questions() as $id => $question) {
        $context = context::instance_by_id($question->contextid);
        $options[$id] = format_string($question->categoryname, true, ['context' => $context])
            . ' · ' . format_string($question->name, true, ['context' => $context]);
    }
    return $options;
}

/** Add references pinned to the reviewed versions, preserving the source question bank. */
function local_cetambi_add_reused_questions(\mod_quiz\quiz_settings $settings, array $ids): void {
    global $DB;
    $questions = local_cetambi_reusable_questions($ids);
    $context = context_module::instance($settings->get_cmid());
    foreach ($ids as $id) {
        $question = $questions[(int)$id];
        if (quiz_add_quiz_question($question->id, $settings->get_quiz(), 0, $question->defaultmark) === false) { continue; }
        $reference = $DB->get_record('question_references', [
            'usingcontextid' => $context->id, 'component' => 'mod_quiz', 'questionarea' => 'slot',
            'questionbankentryid' => $question->questionbankentryid,
        ], '*', MUST_EXIST);
        $DB->set_field('question_references', 'version', (int)$question->version, ['id' => $reference->id]);
    }
}
