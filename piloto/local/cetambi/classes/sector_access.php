<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();
final class sector_access {
 public const SECTORS = [
  'suporte'=>['Suporte','Acesso à plataforma e problemas técnicos','fa-life-ring'],
  'financeiro'=>['Financeiro','Cobranças, comprovantes e solicitações financeiras','fa-credit-card'],
  'pedagogico'=>['Pedagógico','Acompanhamento das turmas e questões de aprendizagem','fa-book'],
  'administrativo'=>['Administrativo','Cadastros, acessos e gestão institucional','fa-building-o'],
  'secretaria'=>['Secretaria','Documentos e solicitações acadêmicas','fa-file-text-o'],
 ];
 public static function allowed(string $sector, ?int $userid=null): bool {
  return isset(self::SECTORS[$sector]) && (is_siteadmin($userid) || has_capability('local/cetambi:'.$sector, \context_system::instance(),$userid));
 }
 public static function available(?int $userid=null): array {return array_filter(self::SECTORS,static fn($meta,$key)=>self::allowed($key,$userid),ARRAY_FILTER_USE_BOTH);}
 public static function can_manage(?int $userid=null): bool {return has_capability('local/cetambi:managetickets',\context_system::instance(),$userid) || (bool)self::available($userid);}
 public static function all_tickets(?int $userid=null): bool {return has_capability('local/cetambi:managetickets',\context_system::instance(),$userid);}
 public static function topics(?int $userid=null): array {
  if(self::all_tickets($userid)){return array_keys(ticket_service::topic_labels());}
  $topics=[];foreach(self::available($userid) as $sector=>$meta){$topics=array_merge($topics,array_keys(ticket_service::CATEGORIES[$sector]['subtopics']??[]));}
  if(self::allowed('suporte',$userid)){$topics=array_merge($topics,['acesso','curso','outro']);}
  if(self::allowed('secretaria',$userid)){$topics[]='certificado';}
  return array_values(array_unique($topics));
 }
 public static function can_ticket(\stdClass $ticket,?int $userid=null): bool {return self::all_tickets($userid) || in_array($ticket->topic,self::topics($userid),true);}
 public static function require_ticket(\stdClass $ticket,?int $userid=null): void {if(!self::can_ticket($ticket,$userid)){throw new \required_capability_exception(\context_system::instance(),'local/cetambi:managetickets','nopermissions','');}}
 public static function topic_scope(string $field='topic',?int $userid=null): array {
  global $DB;
  if(self::all_tickets($userid)){return ['1=1',[]];}
  $topics=self::topics($userid);if(!$topics){return ['1=0',[]];}
  [$sql,$params]=$DB->get_in_or_equal($topics,SQL_PARAMS_NAMED,'sectopic');return [$field.' '.$sql,$params];
 }
 public static function active(): string {global $SESSION;$key=$SESSION->portal_sector??'';return self::allowed($key)?$key:'';}
}
