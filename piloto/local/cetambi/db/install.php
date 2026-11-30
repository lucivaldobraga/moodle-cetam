<?php
defined('MOODLE_INTERNAL') || die();
function xmldb_local_cetambi_install(): void {
    set_config('historysince', time(), 'local_cetambi');
}
