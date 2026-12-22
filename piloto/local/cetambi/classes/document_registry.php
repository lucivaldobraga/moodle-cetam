<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

/** Registers documents only after their PDF was generated successfully. */
final class document_registry {
    public static function new_code(): string {
        return strtoupper(bin2hex(random_bytes(12)));
    }

    public static function record(string $code, string $type, array $courses, string $pdf): void {
        global $USER;
        if (!preg_match('/^[A-F0-9]{24}$/D', $code)
                || !in_array($type, ['historico', 'matricula', 'conclusao'], true)
                || !str_starts_with($pdf, '%PDF-')) {
            throw new \invalid_parameter_exception('Invalid issued document');
        }
        $data = ['code' => $code, 'userid' => (int)$USER->id, 'name' => fullname($USER), 'type' => $type,
            'courses' => array_values(array_map(static fn($r) => trim(strip_tags($r->fullname)), $courses)),
            'issued' => time(), 'sha256' => hash('sha256', $pdf)];
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($USER->id)->id, 'component' => 'local_cetambi',
            'filearea' => 'issued_documents', 'itemid' => 0, 'filepath' => '/',
            'filename' => $code . '.json', 'userid' => $USER->id,
        ], json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public static function find(string $input): ?array {
        global $DB;
        $code = certificate_verification::normalise($input);
        if (!preg_match('/^[A-F0-9]{24}$/D', $code)) { return null; }
        $record = $DB->get_record_sql("SELECT f.id FROM {files} f
            JOIN {context} ctx ON ctx.id = f.contextid
            JOIN {user} u ON u.id = ctx.instanceid
            WHERE ctx.contextlevel = :level AND f.component = :component AND f.filearea = :area
                AND f.filename = :filename AND u.deleted = 0",
            ['level' => CONTEXT_USER, 'component' => 'local_cetambi', 'area' => 'issued_documents', 'filename' => $code . '.json']);
        if (!$record || !($file = get_file_storage()->get_file_by_id($record->id))) { return null; }
        $data = json_decode($file->get_content(), true);
        if (!is_array($data) || ($data['code'] ?? '') !== $code
                || (int)($data['userid'] ?? 0) !== (int)$file->get_userid()) { return null; }
        return $data;
    }
}
