<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL')||die();
/** Locally bundled Lucide 0.468.0 SVG subset. Never reads user-provided paths. */
final class portal_icons {
 const NAMES=['orbit','compass','shield','cat','leaf','crown','waves','aperture','bot','sparkles','rocket','eclipse','user-round','play','pause'];
 public static function svg(string $name):string{global $CFG;static $cache=[];if(!in_array($name,self::NAMES,true))$name='user-round';if(!isset($cache[$name])){$svg=file_get_contents($CFG->dirroot.'/portal-assets/icons/lucide/'.$name.'.svg');$svg=preg_replace('/<\?xml[^>]*\?>/','',$svg);$svg=preg_replace('/class="[^"]*"/','class="portal-svg-icon"',$svg,1);$cache[$name]=preg_replace('/<svg\b/','<svg aria-hidden="true" focusable="false"',$svg,1);}return $cache[$name];}
}
