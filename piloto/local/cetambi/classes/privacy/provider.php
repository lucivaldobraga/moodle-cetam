<?php
namespace local_cetambi\privacy;
defined('MOODLE_INTERNAL') || die();
class provider implements \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {
    private const TABLES = ['local_cetambi_devices', 'local_cetambi_resets', 'local_cetambi_tickets'];

    public static function get_metadata(\core_privacy\local\metadata\collection $collection): \core_privacy\local\metadata\collection {
        $collection->add_database_table('local_cetambi_devices', [
            'userid' => 'privacy:userid', 'timecreated' => 'privacy:time', 'timebucket' => 'privacy:time',
            'device' => 'privacy:device', 'os' => 'privacy:device',
        ], 'privacy:metadata');
        $collection->add_database_table('local_cetambi_resets', [
            'userid' => 'privacy:userid', 'timecreated' => 'privacy:time', 'timesent' => 'privacy:time',
            'timeused' => 'privacy:time', 'status' => 'privacy:reset', 'resetref' => 'privacy:reset', 'expires' => 'privacy:time',
        ], 'privacy:metadata');
        $collection->add_database_table('local_cetambi_tickets', [
            'userid' => 'privacy:userid', 'protocol' => 'privacy:ticket', 'contactname' => 'privacy:ticket',
            'assigneeid' => 'privacy:userid', 'timedeleted' => 'privacy:time', 'cpf' => 'privacy:ticket', 'contactemail' => 'privacy:ticket', 'topic' => 'privacy:ticket',
            'course' => 'privacy:ticket', 'description' => 'privacy:ticket', 'status' => 'privacy:ticket',
            'mailstatus' => 'privacy:ticket', 'timecreated' => 'privacy:time', 'timemodified' => 'privacy:time',
        ], 'privacy:ticket');
        $collection->add_database_table('local_cetambi_ticket_events', [
            'ticketid' => 'privacy:ticket', 'actorid' => 'privacy:userid', 'kind' => 'privacy:ticket',
            'content' => 'privacy:ticket', 'fromstatus' => 'privacy:ticket', 'tostatus' => 'privacy:ticket',
            'fromassignee' => 'privacy:userid', 'toassignee' => 'privacy:userid',
            'mailstatus' => 'privacy:ticket', 'replyid' => 'privacy:ticket', 'timecreated' => 'privacy:time',
        ], 'privacy:ticket');
        $collection->add_external_location_link('cetam_support_mailbox', [
            'ticket' => 'privacy:ticket',
        ], 'privacy:ticketmail');
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): \core_privacy\local\request\contextlist {
        global $DB;
        $list = new \core_privacy\local\request\contextlist();
        foreach (self::TABLES as $table) {
            if ($DB->record_exists($table, ['userid' => $userid])) {
                $list->add_user_context($userid);
                break;
            }
        }
        if (!$list->count() && $DB->record_exists('local_cetambi_ticket_events', ['actorid' => $userid])) {
            $list->add_user_context($userid);
        }
        return $list;
    }

    public static function get_users_in_context(\core_privacy\local\request\userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if ($context instanceof \context_user) {
            if ($DB->record_exists('local_cetambi_ticket_events', ['actorid' => $context->instanceid])) {
                $userlist->add_user($context->instanceid);
                return;
            }
            foreach (self::TABLES as $table) {
                if ($DB->record_exists($table, ['userid' => $context->instanceid])) {
                    $userlist->add_user($context->instanceid);
                    break;
                }
            }
        }
    }

    public static function export_user_data(\core_privacy\local\request\approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist as $context) {
            if ($context instanceof \context_user && $context->instanceid == $contextlist->get_user()->id) {
                foreach (self::TABLES as $table) {
                    $records = array_values($DB->get_records($table, ['userid' => $context->instanceid], 'id'));
                    \core_privacy\local\request\writer::with_context($context)->export_data(['BI Acadêmico', $table], (object) ['records' => $records]);
                }
                $writer = \core_privacy\local\request\writer::with_context($context);
                foreach ($DB->get_records('local_cetambi_tickets', ['userid' => $context->instanceid], '', 'id,protocol') as $ticket) {
                    $file = \local_cetambi\ticket_attachment::get('ticketupload', $ticket->id);
                    if ($file) {
                        $writer->export_file(['Chamados', $ticket->protocol], $file);
                    }
                }
                $events = $DB->get_records_sql(
                    'SELECT e.* FROM {local_cetambi_ticket_events} e
                      JOIN {local_cetambi_tickets} t ON t.id = e.ticketid
                     WHERE (t.userid = :userid AND e.kind = :reply) OR e.actorid = :actorid
                  ORDER BY e.id',
                    ['userid' => $context->instanceid, 'actorid' => $context->instanceid, 'reply' => 'reply']
                );
                foreach ($events as $event) {
                    unset($event->requestkey);
                    if ($event->kind === 'reply' && ($file = \local_cetambi\ticket_attachment::get('ticketreply', $event->id))) {
                        $writer->export_file(['Chamados', 'Resposta ' . $event->id], $file);
                    }
                    if ((int) $event->actorid !== (int) $context->instanceid) {
                        unset($event->actorid);
                    }
                }
                \core_privacy\local\request\writer::with_context($context)->export_data(
                    ['Chamados', 'Respostas e ações'], (object) ['records' => array_values($events)]
                );
            }
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context instanceof \context_user) {
            $fs = get_file_storage();
            $systemid = \context_system::instance()->id;
            foreach ($DB->get_records('local_cetambi_tickets', ['userid' => $context->instanceid], '', 'id') as $ticket) {
                $fs->delete_area_files($systemid, 'local_cetambi', 'ticketupload', $ticket->id);
                foreach ($DB->get_records('local_cetambi_ticket_events', ['ticketid' => $ticket->id, 'kind' => 'reply'], '', 'id') as $reply) {
                    $fs->delete_area_files($systemid, 'local_cetambi', 'ticketreply', $reply->id);
                }
            }
            $DB->delete_records_select('local_cetambi_ticket_events',
                'ticketid IN (SELECT id FROM {local_cetambi_tickets} WHERE userid = ?)', [$context->instanceid]);
            $DB->set_field('local_cetambi_ticket_events', 'actorid', 0, ['actorid' => $context->instanceid]);
            $DB->set_field('local_cetambi_tickets', 'assigneeid', 0, ['assigneeid' => $context->instanceid]);
            foreach (['fromassignee', 'toassignee'] as $field) {
                $DB->set_field('local_cetambi_ticket_events', $field, 0, [$field => $context->instanceid]);
            }
            foreach (self::TABLES as $table) {
                $DB->delete_records($table, ['userid' => $context->instanceid]);
            }
        }
    }

    public static function delete_data_for_user(\core_privacy\local\request\approved_contextlist $contextlist) {
        foreach ($contextlist as $context) {
            if ($context instanceof \context_user && $context->instanceid == $contextlist->get_user()->id) {
                self::delete_data_for_all_users_in_context($context);
            }
        }
    }

    public static function delete_data_for_users(\core_privacy\local\request\approved_userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \context_user && in_array($context->instanceid, $userlist->get_userids())) {
            self::delete_data_for_all_users_in_context($context);
        }
    }
}
