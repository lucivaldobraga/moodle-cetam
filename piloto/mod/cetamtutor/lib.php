<?php
defined('MOODLE_INTERNAL') || die();

function cetamtutor_supports($feature) {
    return match ($feature) {
        FEATURE_MOD_ARCHETYPE => MOD_ARCHETYPE_RESOURCE,
        FEATURE_MOD_PURPOSE => MOD_PURPOSE_CONTENT,
        FEATURE_BACKUP_MOODLE2 => true,
        default => null,
    };
}

function cetamtutor_add_instance(stdClass $data): int {
    global $DB;
    $data->timemodified = time();
    return $DB->insert_record('cetamtutor', $data);
}

function cetamtutor_update_instance(stdClass $data): bool {
    global $DB;
    $data->id = $data->instance;
    $data->timemodified = time();
    return $DB->update_record('cetamtutor', $data);
}

function cetamtutor_delete_instance(int $id): bool {
    global $DB;
    return $DB->delete_records('cetamtutor', ['id' => $id]);
}
