<?php
namespace local_cetambi\privacy;
defined('MOODLE_INTERNAL') || die();
class provider implements \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {
    private const PRIVATE_AREAS = ['issued_documents', 'lesson_notes', 'lesson_note_images','school_requests'];
    private const TABLES = ['local_cetambi_game_profiles','local_cetambi_comment_likes','local_cetambi_devices', 'local_cetambi_resets', 'local_cetambi_tickets','local_cetambi_ai_jobs','local_cetambi_ai_items','local_cetambi_ai_audit','local_cetambi_lesson_use','local_cetambi_diary','local_cetambi_requests'];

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
        foreach(['ai_jobs','ai_items','ai_audit','lesson_use','diary','requests'] as $table){$collection->add_database_table('local_cetambi_'.$table,['userid'=>'privacy:userid','courseid'=>'privacy:metadata','timecreated'=>'privacy:time'],'privacy:metadata');}
        $collection->add_database_table('local_cetambi_diary',['actualcontent'=>'privacy:metadata','actualstart'=>'privacy:time'],'privacy:metadata');
        $collection->add_database_table('local_cetambi_game_profiles',['userid'=>'privacy:userid','courseid'=>'privacy:metadata','nickname'=>'privacy:gameprofile','nicknamekey'=>'privacy:gameprofile','emote'=>'privacy:gameprofile','color'=>'privacy:gameprofile','avatarconfig'=>'privacy:gameprofile','timecreated'=>'privacy:time','timemodified'=>'privacy:time'],'privacy:gameprofile');
        $collection->add_database_table('local_cetambi_comment_likes',['userid'=>'privacy:userid','courseid'=>'privacy:metadata','postid'=>'privacy:metadata','timecreated'=>'privacy:time'],'privacy:metadata');
        $collection->add_subsystem_link('core_role',[],'privacy:metadata');
        $collection->add_external_location_link('cetam_support_mailbox', [
            'ticket' => 'privacy:ticket',
        ], 'privacy:ticketmail');
        $collection->add_subsystem_link('core_files', [], 'privacy:documents');
        $collection->add_subsystem_link('core_files', [], 'privacy:lessonnotes');
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): \core_privacy\local\request\contextlist {
        global $DB;
        $list = new \core_privacy\local\request\contextlist();
        $list->add_from_sql("SELECT ctx.id FROM {context} ctx JOIN {files} f ON f.contextid = ctx.id
            WHERE ctx.contextlevel = :level AND ctx.instanceid = :userid
                AND f.component = :component AND f.filearea IN (:area, :notes, :images, :requests)",
            ['level' => CONTEXT_USER, 'userid' => $userid, 'component' => 'local_cetambi', 'area' => 'issued_documents', 'notes' => 'lesson_notes', 'images' => 'lesson_note_images','requests'=>'school_requests']);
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
            if ($DB->record_exists_select('files', 'contextid = :ctx AND component = :component AND filearea IN (:area, :notes, :images, :requests)',
                ['ctx'=>$context->id, 'component'=>'local_cetambi', 'area'=>'issued_documents', 'notes'=>'lesson_notes', 'images'=>'lesson_note_images','requests'=>'school_requests'])) {
                $userlist->add_user($context->instanceid);
                return;
            }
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
                foreach (self::PRIVATE_AREAS as $area) {
                    foreach (get_file_storage()->get_area_files($context->id, 'local_cetambi', $area, false, 'id', false) as $file) {
                        $writer->export_file([$area === 'issued_documents' ? 'Secretaria Digital' : 'Anotações de aula', $area], $file);
                    }
                }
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
            foreach (self::PRIVATE_AREAS as $area) { $fs->delete_area_files($context->id, 'local_cetambi', $area); }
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
            foreach(['local_cetambi_ai_jobs','local_cetambi_ai_items','local_cetambi_requests'] as $reviewtable){$DB->set_field($reviewtable,'reviewerid',0,['reviewerid'=>$context->instanceid]);}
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
