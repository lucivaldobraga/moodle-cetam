<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL')||die();
final class assets {
 public static function url(string $name):\moodle_url{global $CFG;if(!preg_match('/^[a-z0-9-]+\.(css|js)$/D',$name))throw new \invalid_parameter_exception('Recurso inválido.');$path=$CFG->dirroot.'/portal-assets/'.$name;return new \moodle_url('/portal-assets/'.$name,['v'=>is_file($path)?substr(sha1_file($path),0,12):'1']);}
}
