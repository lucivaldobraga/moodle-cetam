<?php
// CLI only. Changes the course presentation, never the course activities or enrolments.
define('CLI_SCRIPT',true);require '/var/www/html/config.php';require_once $CFG->dirroot.'/course/lib.php';
if(!get_config('format_portal','version'))throw new RuntimeException('Instale primeiro format_portal.');
\core\session\manager::set_user(get_admin());
$courses=$DB->get_records_select('course','id<>?',[SITEID],'id ASC');$selected=[];$before=[];
function portal_course_signature(int $id): string {
    global $DB;
    return hash('sha256',serialize([
        $DB->get_records('course_modules',['course'=>$id],'id ASC','id,module,instance,section,visible,visibleoncoursepage,availability,completion,completionview,completiongradeitemnumber'),
        $DB->get_records('course_sections',['course'=>$id],'id ASC','id,section,name,summary,summaryformat,visible,availability'),
        $DB->get_records('enrol',['courseid'=>$id],'id ASC','id,enrol,status'),
        $DB->get_records_sql('SELECT ue.id,ue.userid,ue.status,ue.timestart,ue.timeend FROM {user_enrolments} ue JOIN {enrol} e ON e.id=ue.enrolid WHERE e.courseid=? ORDER BY ue.id',[$id]),
    ]));
}
foreach($courses as $course){if($course->format==='portal'||!empty($course->pendingdeletion))continue;$selected[]=$course;
    $before[$course->id]=['format'=>$course->format,'visible'=>$course->visible,'signature'=>portal_course_signature($course->id),
        'options'=>array_values($DB->get_records('course_format_options',['courseid'=>$course->id],'id ASC'))];}
echo count($selected).' cursos serão atualizados para Sala Portal EaD.'.PHP_EOL;
if(!in_array('--apply',$argv,true)){echo 'Verificação apenas. Use --apply para aplicar.'.PHP_EOL;exit;}
$backup='/tmp/portal-course-formats-before-'.date('Ymd-His').'.json';
file_put_contents($backup,json_encode(['courses'=>$before,'default'=>get_config('moodlecourse','format')],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));chmod($backup,0600);
$transaction=$DB->start_delegated_transaction();
try{
    foreach($selected as $course){$data=clone $course;$data->format='portal';$data->numsections=(int)$DB->get_field_sql('SELECT MAX(section) FROM {course_sections} WHERE course=?',[$course->id]);
        $oldoptions=course_get_format($course)->get_format_options();foreach(['hiddensections','coursedisplay'] as $name){if(isset($oldoptions[$name]))$data->$name=$oldoptions[$name];}
        update_course($data);
        if(portal_course_signature($course->id)!==$before[$course->id]['signature'] || $DB->get_field('course','visible',['id'=>$course->id])!=$before[$course->id]['visible']){
            throw new RuntimeException('A verificação de preservação falhou no curso '.$course->id);
        }
    }
    set_config('format','portal','moodlecourse');$transaction->allow_commit();
}catch(Throwable $e){$transaction->rollback($e);}
echo 'Aplicado a '.count($selected).' cursos. Atividades, seções, visibilidade e matrículas preservadas.'.PHP_EOL;
echo 'Novos cursos: Sala Portal EaD. Cópia anterior: '.basename($backup).PHP_EOL;
