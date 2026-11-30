<?php
namespace local_cetambi;

defined('MOODLE_INTERNAL') || die();

final class ticket_attachment {
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const ACCEPT = '.pdf,.png,.jpg,.jpeg,.webp,.txt';
    public const HELP = 'Um arquivo PDF, PNG, JPG, WebP ou TXT de até 5 MB.';

    public static function validate(): ?array {
        $file = $_FILES['ticketfile'] ?? null;
        if ($file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (!is_array($file) || ($file['error'] ?? null) !== UPLOAD_ERR_OK
                || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
            throw new \InvalidArgumentException('Não foi possível receber o anexo. Confira o limite de 5 MB.');
        }
        $size = filesize($file['tmp_name']);
        if (!$size || $size > self::MAX_BYTES) {
            throw new \InvalidArgumentException('Selecione um arquivo de até 5 MB.');
        }
        $name = clean_param($file['name'], PARAM_FILE);
        $types = [
            'pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'txt' => 'text/plain',
        ];
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (strlen($name) > 150 || !isset($types[$extension]) || $mime !== $types[$extension]) {
            throw new \InvalidArgumentException(self::HELP);
        }
        \core\antivirus\manager::scan_file($file['tmp_name'], $name, true);
        return ['name' => $name, 'path' => $file['tmp_name']];
    }

    public static function store(array $upload, string $area, int $id, int $userid): void {
        get_file_storage()->create_file_from_pathname([
            'contextid' => \context_system::instance()->id, 'component' => 'local_cetambi',
            'filearea' => $area, 'itemid' => $id, 'filepath' => '/',
            'filename' => $upload['name'], 'userid' => $userid ?: null,
        ], $upload['path']);
    }

    public static function get(string $area, int $id): ?\stored_file {
        $files = get_file_storage()->get_area_files(\context_system::instance()->id,
            'local_cetambi', $area, $id, 'id ASC', false);
        return $files ? reset($files) : null;
    }

    public static function link(?\stored_file $file): string {
        if (!$file) {
            return '';
        }
        $url = \moodle_url::make_pluginfile_url($file->get_contextid(), $file->get_component(),
            $file->get_filearea(), $file->get_itemid(), $file->get_filepath(), $file->get_filename(), true);
        return \html_writer::link($url, 'Baixar anexo: ' . s($file->get_filename()));
    }
}
