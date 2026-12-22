<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL')||die();
final class guardians {
 public static function role():int {global $DB;return (int)$DB->get_field('role','id',['shortname'=>'portalguardian']);}
 public static function children(?int $userid=null):array {
  global $DB,$USER;$userid=$userid??$USER->id;$role=self::role();if(!$role)return [];
  $children=$DB->get_records_sql('SELECT DISTINCT u.id,u.firstname,u.lastname,u.lastaccess FROM {role_assignments} ra JOIN {context} ctx ON ctx.id=ra.contextid JOIN {user} u ON u.id=ctx.instanceid WHERE ra.userid=? AND ra.roleid=? AND ctx.contextlevel=? AND u.deleted=0 AND u.suspended=0 ORDER BY u.firstname',[$userid,$role,CONTEXT_USER]);
  return array_filter($children,static fn($child)=>has_capability('local/cetambi:viewchild',\context_user::instance($child->id),$userid));
 }
 public static function linked(int $child,?int $userid=null):bool{return isset(self::children($userid)[$child]);}
 public static function setup():void {
  global $DB;$id=self::role();if(!$id){$id=create_role('Responsável · consulta','portalguardian','Consulta somente os estudantes vinculados.');set_role_contextlevels($id,[CONTEXT_USER]);}if(get_capability_info('local/cetambi:viewchild'))assign_capability('local/cetambi:viewchild',CAP_ALLOW,$id,\context_system::instance()->id,true);
 }
}
