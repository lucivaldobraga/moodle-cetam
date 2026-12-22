<?php
namespace local_cetamprogress;
defined('MOODLE_INTERNAL') || die();
/** Estimate active time from real course events, excluding gaps over 30 minutes. */
final class engagement {
    public static function has_completion(int $courseid,int $userid): bool {
        global $DB;
        return $DB->record_exists_sql('SELECT 1 FROM {course_modules_completion} c JOIN {course_modules} cm ON cm.id=c.coursemoduleid WHERE cm.course=? AND c.userid=? AND c.completionstate>0',[$courseid,$userid]);
    }
    public static function time(int $courseid,int $userid): array {
        global $DB;
        if(!$DB->get_manager()->table_exists('logstore_standard_log')){return ['seconds'=>0,'sessions'=>0];}
        $records=$DB->get_recordset_select('logstore_standard_log','courseid=? AND userid=? AND anonymous=0',[$courseid,$userid],'timecreated ASC,id ASC','id,timecreated');
        $last=null;$seconds=0;$sessions=0;
        foreach($records as $record){$now=(int)$record->timecreated;if($last===null||$now-$last>1800){$sessions++;}else{$seconds+=max(0,$now-$last);}$last=$now;}
        $records->close();return ['seconds'=>$seconds,'sessions'=>$sessions];
    }
    public static function duration(int $seconds): string {
        if($seconds<60){return $seconds>0?'Menos de 1 min':'Sem dados suficientes';}
        $minutes=(int)floor($seconds/60);$hours=intdiv($minutes,60);$minutes%=60;
        return $hours?($hours.' h'.($minutes?' '.$minutes.' min':'')):($minutes.' min');
    }
}
