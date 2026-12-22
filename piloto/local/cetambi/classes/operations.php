<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();
final class operations {
 public static function payments(int $period): array {
  global $DB;
  if(!has_capability('local/cetambi:site',\context_system::instance()) && !sector_access::allowed('financeiro')){throw new \required_capability_exception(\context_system::instance(),'local/cetambi:financeiro','nopermissions','');}
  if(!$DB->get_manager()->table_exists('payments')){return [];}
  $where='1=1';$params=[];if($period){$where='timecreated >= :since';$params['since']=time()-$period*DAYSECS;}
  $amount=$DB->sql_cast_char2real('amount');
  return $DB->get_records_sql("SELECT currency,COUNT(*) AS quantity,SUM($amount) AS total FROM {payments} WHERE $where GROUP BY currency ORDER BY currency",$params);
 }
 public static function render(int $period): string {
  global $DB;
  require_capability('local/cetambi:site',\context_system::instance());
  $where='timedeleted=0';$params=[];if($period){$where.=' AND timecreated >= :since';$params['since']=time()-$period*DAYSECS;}
  $totals=['new'=>0,'inprogress'=>0,'resolved'=>0];$sectors=[];
  // The first selected field must be unique: iterate a recordset for topic/status pairs.
  $rows=$DB->get_recordset_sql("SELECT topic,status,COUNT(*) AS quantity FROM {local_cetambi_tickets} WHERE $where GROUP BY topic,status",$params);
  try{foreach($rows as $row){$key=ticket_service::category_for_subtopic($row->topic)??($row->topic==='certificado'?'secretaria':'suporte');$sectors[$key][$row->status]=($sectors[$key][$row->status]??0)+(int)$row->quantity;$totals[$row->status]=($totals[$row->status]??0)+(int)$row->quantity;}}finally{$rows->close();}
  $out='';$out.=\html_writer::start_tag('form',['method'=>'get','class'=>'d-flex flex-wrap align-items-end gap-3 mb-4']);$out.=\html_writer::empty_tag('input',['type'=>'hidden','name'=>'tab','value'=>'operations']);$out.=\html_writer::div(\html_writer::label('Período','operations-period').\html_writer::select([7=>'Últimos 7 dias',30=>'Últimos 30 dias',90=>'Últimos 90 dias',0=>'Todo o histórico'],'period',$period,false,['id'=>'operations-period','class'=>'form-select']));$out.=\html_writer::tag('button','Atualizar',['type'=>'submit','class'=>'btn btn-outline-primary']).\html_writer::end_tag('form');
  $out.=tabs::kpis([['Solicitações',array_sum($totals),'Abertas no período selecionado'],['Novas',$totals['new'],'Aguardam atendimento'],['Em atendimento',$totals['inprogress'],'Situação atual'],['Resolvidas',$totals['resolved'],'Situação atual']]);
  $table=new \html_table();$table->head=['Setor','Novas','Em atendimento','Resolvidas','Total'];foreach(sector_access::SECTORS as $key=>$meta){$stats=$sectors[$key]??[];$table->data[]=[s($meta[0]),$stats['new']??0,$stats['inprogress']??0,$stats['resolved']??0,array_sum($stats)];}
  $out.=\html_writer::div(\html_writer::tag('h2','Atendimento por setor').\html_writer::tag('p','Contagem por data de abertura e situação atual. Inclui solicitações da Secretaria, Financeiro, Suporte, Pedagógico e Administrativo.').\html_writer::div(\html_writer::table($table),'table-responsive'),'portal-panel');
  $requestwhere=$period?'timecreated>=?':'1=1';$requestparams=$period?[time()-$period*DAYSECS]:[];$requests=$DB->get_recordset_sql('SELECT kind,status,COUNT(*) AS quantity FROM {local_cetambi_requests} WHERE '.$requestwhere.' GROUP BY kind,status',$requestparams);$requesttable=new \html_table();$requesttable->head=['Requerimento acadêmico','Situação','Quantidade'];try{foreach($requests as $r)$requesttable->data[]=[s(school_requests::KINDS[$r->kind]??$r->kind),s(['pending'=>'Em análise','approved'=>'Deferido','rejected'=>'Indeferido'][$r->status]??$r->status),(int)$r->quantity];}finally{$requests->close();}$out.=\html_writer::div(\html_writer::tag('h2','Segunda chamada e abono de faltas').\html_writer::table($requesttable),'portal-panel');
  $pay=self::payments($period);$out.=\html_writer::start_div('portal-panel');$out.=\html_writer::tag('h2','Pagamentos registrados no Moodle');
  if($pay){$table=new \html_table();$table->head=['Moeda','Registros','Valor registrado'];foreach($pay as $row){$table->data[]=[s($row->currency),(int)$row->quantity,number_format((float)$row->total,2,',','.')];}$out.=\html_writer::div(\html_writer::table($table),'table-responsive');}else{$out.=\html_writer::tag('p','Nenhum pagamento registrado no período. Os valores aparecerão quando um meio de pagamento integrado ao Moodle registrar transações.');}
  $out.=\html_writer::tag('p','Os boletos e PIX demonstrativos do portal não entram nestes totais. Valores de moedas diferentes são apresentados separadamente.',['class'=>'portal-ops-note']);$out.=\html_writer::end_div();return $out;
 }
}
