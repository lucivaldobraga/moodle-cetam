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
    return true;
}
