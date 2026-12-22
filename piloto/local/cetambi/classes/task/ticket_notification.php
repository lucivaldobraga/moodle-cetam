<?php
namespace local_cetambi\task;
defined('MOODLE_INTERNAL') || die();
final class ticket_notification extends \core\task\adhoc_task {
 public function execute(){
  global $DB;
  $data=$this->get_custom_data();
  $ticket=$DB->get_record('local_cetambi_tickets',['id'=>(int)$data->ticketid,'timedeleted'=>0]);
  if(!$ticket || !$DB->record_exists('local_cetambi_ticket_events',['id'=>(int)$data->eventid,'ticketid'=>$ticket->id])){return;}
  $actor=$DB->get_record('user',['id'=>(int)$data->actorid,'deleted'=>0,'suspended'=>0]);if(!$actor){return;}
  $result=\local_cetambi\ticket_service::notify($ticket,(int)$data->eventid,(int)$data->actorid);
  if($result==='failed'){throw new \RuntimeException('Ticket notification could not be delivered');}
 }
}
