<?php
namespace local_cetambi\task;
defined('MOODLE_INTERNAL') || die();
class cleanup extends \core\task\scheduled_task {
    public function get_name(): string {
        return get_string('cleanup', 'local_cetambi');
    }
    public function execute(): void {
        global $DB;
        foreach (['local_cetambi_devices', 'local_cetambi_resets','local_cetambi_lesson_use'] as $table) {
            $DB->delete_records_select($table, 'timecreated < ?', [time() - 180 * DAYSECS]);
        }
    }
}
