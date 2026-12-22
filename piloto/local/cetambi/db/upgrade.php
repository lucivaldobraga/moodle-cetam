<?php
defined('MOODLE_INTERNAL') || die();
function xmldb_local_cetambi_upgrade($oldversion): bool {
    global $DB;
    if ($oldversion < 2026110502) {
        $manager = $DB->get_manager();
        $schema = new xmldb_file(__DIR__ . '/install.xml');
        $schema->loadXMLStructure();
        foreach ($schema->getStructure()->getTables() as $table) {
            if (!$manager->table_exists($table)) {
                $manager->create_table($table);
            }
        }
        set_config('historysince', time(), 'local_cetambi');
        upgrade_plugin_savepoint(true, 2026110502, 'local', 'cetambi');
    }
    if ($oldversion < 2026110900) {
        $manager = $DB->get_manager();
        $schema = new xmldb_file(__DIR__ . '/install.xml');
        $schema->loadXMLStructure();
        $table = $schema->getStructure()->getTable('local_cetambi_tickets');
        if (!$manager->table_exists($table)) {
            $manager->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026110900, 'local', 'cetambi');
    }
    if ($oldversion < 2026110901) {
        // When the capability is new, Moodle applies its archetype defaults after this upgrade.
        if (get_capability_info('local/cetambi:managetickets')) {
            $context = context_system::instance();
            foreach (get_archetype_roles('manager') as $role) {
                assign_capability('local/cetambi:managetickets', CAP_ALLOW, $role->id, $context->id);
            }
        }
        upgrade_plugin_savepoint(true, 2026110901, 'local', 'cetambi');
    }
    if ($oldversion < 2026110902) {
        $schema = new xmldb_file(__DIR__ . '/install.xml');
        $schema->loadXMLStructure();
        $table = $schema->getStructure()->getTable('local_cetambi_ticket_events');
        $manager = $DB->get_manager();
        if (!$manager->table_exists($table)) {
            $manager->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026110902, 'local', 'cetambi');
    }
    if ($oldversion < 2026110903) {
        $manager = $DB->get_manager();
        $schema = new xmldb_file(__DIR__ . '/install.xml');
        $schema->loadXMLStructure();
        foreach (['local_cetambi_tickets' => ['assigneeid'],
                'local_cetambi_ticket_events' => ['fromassignee', 'toassignee']] as $name => $fields) {
            $table = $schema->getStructure()->getTable($name);
            foreach ($fields as $namefield) {
                $field = $table->getField($namefield);
                if (!$manager->field_exists($table, $field)) {
                    $manager->add_field($table, $field);
                }
            }
            if ($name === 'local_cetambi_tickets') {
                $index = $table->getIndex('assigneeid');
                if (!$manager->index_exists($table, $index)) {
                    $manager->add_index($table, $index);
                }
            }
        }
        upgrade_plugin_savepoint(true, 2026110903, 'local', 'cetambi');
    }
    if ($oldversion < 2026110904) {
        $manager = $DB->get_manager();
        $table = new xmldb_table('local_cetambi_tickets');
        $field = new xmldb_field('timedeleted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        if (!$manager->field_exists($table, $field)) {
            $manager->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2026110904, 'local', 'cetambi');
    }
    if ($oldversion < 2026113001) {
        require_once dirname(__DIR__) . '/aula-video.php';
        local_cetambi_ensure_attendance_table();
        upgrade_plugin_savepoint(true, 2026113001, 'local', 'cetambi');
    }
    if ($oldversion < 2026120900) {
        require_once dirname(__DIR__).'/classes/school_schema.php';
        \local_cetambi\school_schema::install();
        upgrade_plugin_savepoint(true,2026120900,'local','cetambi');
    }
    if($oldversion<2026120901){\local_cetambi\guardians::setup();upgrade_plugin_savepoint(true,2026120901,'local','cetambi');}
    if($oldversion<2026120902){\local_cetambi\school_schema::install();upgrade_plugin_savepoint(true,2026120902,'local','cetambi');}
    if($oldversion<2026121000){\local_cetambi\game_identity::install();upgrade_plugin_savepoint(true,2026121000,'local','cetambi');}
    if($oldversion<2026121001){\local_cetambi\game_identity::install();upgrade_plugin_savepoint(true,2026121001,'local','cetambi');}
    if($oldversion<2026121002){\local_cetambi\lesson_discussion::install();upgrade_plugin_savepoint(true,2026121002,'local','cetambi');}
    if ($oldversion < 2026121601) {
        require_once $GLOBALS['CFG']->dirroot . '/course/lib.php';
        $courses = [];
        $items = $DB->get_recordset('local_cetambi_ai_items', ['status' => 'approved'], '', 'id,courseid,cmid');
        try {
            foreach ($items as $item) {
                if (\local_cetambi\classroom_materials::clear_review_notice($item)) {
                    $courses[$item->courseid] = true;
                }
            }
        } finally {
            $items->close();
        }
        foreach (array_keys($courses) as $courseid) {
            rebuild_course_cache($courseid, true);
        }
        upgrade_plugin_savepoint(true, 2026121601, 'local', 'cetambi');
    }
    return true;
}
