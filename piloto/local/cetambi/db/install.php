<?php
defined('MOODLE_INTERNAL') || die();
function xmldb_local_cetambi_install(): void {
    require_once dirname(__DIR__).'/classes/school_schema.php';
    \local_cetambi\school_schema::install();\local_cetambi\game_identity::install();\local_cetambi\guardians::setup();
}
