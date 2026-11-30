<?php
defined('MOODLE_INTERNAL') || die();

function block_cetambanners_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    require_login();
    if (isguestuser() || $context->contextlevel !== CONTEXT_SYSTEM || !preg_match('/^image[1-5]$/D', $filearea)
            || count($args) !== 2 || $args[0] !== '0') {
        send_file_not_found();
    }
    $file = get_file_storage()->get_file($context->id, 'block_cetambanners', $filearea, 0, '/', $args[1]);
    if (!$file || $file->is_directory()) {
        send_file_not_found();
    }
    send_stored_file($file, 3600, 0, false, $options);
}
