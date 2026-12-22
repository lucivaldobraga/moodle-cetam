<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once $CFG->dirroot.'/local/cetambi/aula-video.php';
$settings=local_cetambi_video_settings();
if(!$settings){throw new Exception('Jitsi settings unavailable');}
$room='qa-roles-'.bin2hex(random_bytes(12));
class QaBosh {
 public $sid=null;public $rid;public $nick;public $jid;private $url;private $domain;public $room;
 function __construct($settings,$room,$moderator){
  $this->rid=random_int(100000,900000);$this->nick=bin2hex(random_bytes(4));$this->domain=$settings['host'];$this->room=$room.'@muc.'.$settings['host'];
  $person=(object)['id'=>$moderator?900000002:900000001,'firstname'=>$moderator?'Professor':'Aluno','lastname'=>'Verificação temporária'];
  $token=local_cetambi_video_token($settings,$room,$person,$moderator);
  $this->url='https://'.$settings['host'].'/http-bind?room='.rawurlencode($room).'&token='.rawurlencode($token);
 }
 function send($inner='', $extra=''){
  $attrs=' rid="'.(++$this->rid).'" xmlns="http://jabber.org/protocol/httpbind" '.$extra;
  if($this->sid){$attrs.=' sid="'.$this->sid.'"';}else{$attrs.=' to="'.$this->domain.'" wait="1" hold="0" ver="1.6" xmlns:xmpp="urn:xmpp:xbosh" xmpp:version="1.0"';}
  $ch=curl_init($this->url);curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>'<body'.$attrs.'>'.$inner.'</body>',CURLOPT_HTTPHEADER=>['Content-Type: text/xml; charset=utf-8'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>12]);$body=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);
  if($body===false||$code!==200){throw new Exception('BOSH request failed: HTTP '.$code);}
  $doc=new DOMDocument();if(!@$doc->loadXML($body)){throw new Exception('Invalid BOSH XML');}
  if(!$this->sid){$this->sid=$doc->documentElement->getAttribute('sid');}
  return $doc;
 }
 function corruptToken(){$this->url=preg_replace('/&token=.*/', '&token=invalid-qa-token', $this->url);}
 function refresh(){return $this->send('<presence xmlns="jabber:client" to="'.$this->room.'/'.$this->nick.'"><x xmlns="http://jabber.org/protocol/muc"/></presence>');}
 function connect(){
  $this->send();if(!$this->sid){throw new Exception('Missing BOSH session');}
  $auth=$this->send('<auth xmlns="urn:ietf:params:xml:ns:xmpp-sasl" mechanism="ANONYMOUS"/>');
  if(!$auth->getElementsByTagName('success')->length){throw new Exception('JWT authentication failed');}
  $this->send('', 'xmlns:xmpp="urn:xmpp:xbosh" xmpp:restart="true" to="'.$this->domain.'"');
  $bound=$this->send('<iq xmlns="jabber:client" type="set" id="bind1"><bind xmlns="urn:ietf:params:xml:ns:xmpp-bind"><resource>'.$this->nick.'</resource></bind></iq>');
  $this->jid=$bound->getElementsByTagName('jid')->item(0)?->textContent;if(!$this->jid){throw new Exception('XMPP bind failed');}
  $this->send('<iq xmlns="jabber:client" type="set" id="session1"><session xmlns="urn:ietf:params:xml:ns:xmpp-session"/></iq>');
 }
 function prepare(){
  $doc=$this->send('<iq xmlns="jabber:client" type="set" to="focus.'.$this->domain.'" id="focus1"><conference xmlns="http://jitsi.org/protocol/focus" room="'.$this->room.'" machine-uid="'.bin2hex(random_bytes(16)).'"/></iq>');

  $xp=new DOMXPath($doc);if(!$xp->query('//*[local-name()="conference" and @ready="true"]')->length){$doc=$this->send();$xp=new DOMXPath($doc);}
  if(!$xp->query('//*[local-name()="conference" and @ready="true"]')->length){throw new Exception('Focus did not prepare test room');}
 }
 function join(){return $this->send('<presence xmlns="jabber:client" to="'.$this->room.'/'.$this->nick.'"><x xmlns="http://jabber.org/protocol/muc"/></presence>');}
 function close(){if($this->sid){try{$this->send('', 'type="terminate"');}catch(Throwable $e){}$this->sid=null;}}
}
function own_role($doc,$nick){foreach($doc->getElementsByTagName('presence') as $presence){if(str_ends_with($presence->getAttribute('from'),'/'.$nick)){foreach($presence->getElementsByTagName('item') as $item){return [$item->getAttribute('affiliation'),$item->getAttribute('role')];}}}return null;}
$clients=[];
try {
 $student=new QaBosh($settings,$room,false);$clients[]=$student;$student->connect();$student->prepare();$doc=$student->join();$role=own_role($doc,$student->nick);if(!$role){$role=own_role($student->send(),$student->nick);}if($role!==['member','participant']){throw new Exception('Student first role: '.json_encode($role));}echo 'OK: first student enters as member/participant'.PHP_EOL;
 $teacher=new QaBosh($settings,$room,true);$clients[]=$teacher;$teacher->connect();$doc=$teacher->join();$role=own_role($doc,$teacher->nick);if(!$role){$role=own_role($teacher->send(),$teacher->nick);}if($role!==['owner','moderator']){throw new Exception('Teacher role: '.json_encode($role));}echo 'OK: teacher enters same room as owner/moderator'.PHP_EOL;
 $denied=$student->send('<iq xmlns="jabber:client" type="set" to="'.$student->room.'" id="qa-kick"><query xmlns="http://jabber.org/protocol/muc#admin"><item nick="'.$teacher->nick.'" role="none"/></query></iq>');

 $xpath=new DOMXPath($denied);if(!$xpath->query('//*[local-name()="iq" and @id="qa-kick" and @type="error"]')->length){$denied=$student->send();$xpath=new DOMXPath($denied);}if(!$xpath->query('//*[local-name()="iq" and @id="qa-kick" and @type="error"]')->length){throw new Exception('Student moderation request was not rejected');}echo 'OK: server rejects student attempt to remove teacher'.PHP_EOL;
 $teacher->close();$doc=$student->refresh();$role=own_role($doc,$student->nick);if(!$role){$role=own_role($student->send(),$student->nick);}if($role!==['member','participant']){throw new Exception('Student promoted after teacher left');}echo 'OK: student stays participant after teacher leaves'.PHP_EOL;
 $invalid=new QaBosh($settings,$room,false);$clients[]=$invalid;$invalid->corruptToken();$rejected=false;try{$invalid->connect();}catch(Exception $e){$rejected=$e->getMessage()==='JWT authentication failed';}if(!$rejected){throw new Exception('Invalid token was not rejected');}echo 'OK: invalid token rejected by Jitsi authentication'.PHP_EOL;
} finally {foreach(array_reverse($clients) as $client){$client->close();}echo 'Temporary XMPP sessions closed; no Moodle users or courses created'.PHP_EOL;}
