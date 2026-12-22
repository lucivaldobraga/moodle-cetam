<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL')||die();
final class school_diary {
 public static function sync(\stdClass $row):void {
  global $DB,$CFG;require_once $CFG->dirroot.'/calendar/lib.php';$course=get_course($row->courseid);$existing=$DB->get_record('event',['component'=>'local_cetambi','eventtype'=>'lesson','instance'=>$row->id,'courseid'=>$row->courseid]);
  $data=(object)['name'=>$row->title,'description'=>\html_writer::link(new \moodle_url('/local/portal/diario.php',['id'=>$row->courseid]),'Cronograma e diário da turma'),'format'=>FORMAT_HTML,'courseid'=>$row->courseid,'groupid'=>0,'userid'=>0,'modulename'=>'','component'=>'local_cetambi','instance'=>$row->id,'eventtype'=>'lesson','timestart'=>$row->plannedstart,'timeduration'=>$row->duration,'visible'=>(int)($course->visible&&$row->state!=='cancelled')];
  if($existing){$data->id=$existing->id;\calendar_event::load($existing->id)->update($data,false);}else \calendar_event::create($data,false);
 }
}
