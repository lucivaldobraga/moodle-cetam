<?php
namespace local_cetambi\task;
defined('MOODLE_INTERNAL') || die();
class generate_classroom extends \core\task\adhoc_task {
    public function get_name(): string {return 'Gerar sala completa com IA';}
    public function execute(): void {
        global $DB;
        $id=(int)$this->get_custom_data()->jobid;$lock=\core\lock\lock_config::get_lock_factory('local_cetambi')->get_lock('ai-classroom-'.$id,0);
        if(!$lock)return;
        try{while(!\local_cetambi\classroom_ai::step($id)){mtrace('Etapa de geração concluída.');}}
        catch(\Throwable $e){$DB->set_field('local_cetambi_ai_jobs','status','failed',['id'=>$id]);$DB->set_field('local_cetambi_ai_jobs','message','Não foi possível concluir. O trabalho pode ser retomado na curadoria.',['id'=>$id]);\local_cetambi\classroom_ai::audit($id,'failed');mtrace('Geração pausada. Consulte a curadoria.');}
        finally{$lock->release();}
    }
}
