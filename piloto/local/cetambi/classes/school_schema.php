<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();
/** Additive schema for generation, review and lesson-level school operations. */
final class school_schema {
    public static function install(): void {
        global $DB;$manager=$DB->get_manager();
        $definitions=[
            'ai_jobs'=>['courseid'=>'int','userid'=>'int','status'=>'char','inputdata'=>'text','outputdata'=>'text','message'=>'char','model'=>'char','inputtokens'=>'int','outputtokens'=>'int','reviewerid'=>'int','reviewedat'=>'int','timecreated'=>'int','timemodified'=>'int'],
            'ai_items'=>['jobid'=>'int','courseid'=>'int','userid'=>'int','sectionnum'=>'int','kind'=>'char','title'=>'char','status'=>'char','payload'=>'text','cmid'=>'int','reviewerid'=>'int','reviewedat'=>'int','timecreated'=>'int','timemodified'=>'int'],
            'ai_audit'=>['jobid'=>'int','courseid'=>'int','userid'=>'int','itemid'=>'int','action'=>'char','model'=>'char','inputtokens'=>'int','outputtokens'=>'int','details'=>'text','timecreated'=>'int'],
            'lesson_use'=>['courseid'=>'int','cmid'=>'int','userid'=>'int','sessionhash'=>'char','state'=>'char','activeseconds'=>'int','timecreated'=>'int','timemodified'=>'int'],
            'diary'=>['courseid'=>'int','cmid'=>'int','userid'=>'int','title'=>'char','plannedstart'=>'int','duration'=>'int','state'=>'char','content'=>'text','actualcontent'=>'text','actualstart'=>'int','privatenotes'=>'text','replacementid'=>'int','timecreated'=>'int','timemodified'=>'int'],
            'requests'=>['courseid'=>'int','cmid'=>'int','userid'=>'int','kind'=>'char','status'=>'char','reason'=>'text','decision'=>'text','reviewerid'=>'int','reviewedat'=>'int','ticketid'=>'int','timecreated'=>'int','timemodified'=>'int'],
        ];
        foreach($definitions as $suffix=>$fields){$table=new \xmldb_table('local_cetambi_'.$suffix);if($manager->table_exists($table))continue;
            $table->add_field('id',XMLDB_TYPE_INTEGER,'10',null,XMLDB_NOTNULL,XMLDB_SEQUENCE);
            foreach($fields as $name=>$type){
                $table->add_field($name,$type==='int'?XMLDB_TYPE_INTEGER:($type==='char'?XMLDB_TYPE_CHAR:XMLDB_TYPE_TEXT),$type==='int'?'10':($type==='char'?'255':null),null,$type==='text'?null:XMLDB_NOTNULL,null,$type==='int'?'0':($type==='char'?'':null));
            }
            $table->add_key('primary',XMLDB_KEY_PRIMARY,['id']);
            $table->add_index('owner_course',XMLDB_INDEX_NOTUNIQUE,['userid','courseid']);
            if(isset($fields['cmid']))$table->add_index('course_activity',XMLDB_INDEX_NOTUNIQUE,['courseid','cmid']);
            if(isset($fields['jobid']))$table->add_index('generation_job',XMLDB_INDEX_NOTUNIQUE,['jobid']);
            $manager->create_table($table);
        }
        $diary=new \xmldb_table('local_cetambi_diary');
        foreach([new \xmldb_field('actualcontent',XMLDB_TYPE_TEXT),new \xmldb_field('actualstart',XMLDB_TYPE_INTEGER,'10',null,XMLDB_NOTNULL,null,0)] as $field)if(!$manager->field_exists($diary,$field))$manager->add_field($diary,$field);

    }
}
