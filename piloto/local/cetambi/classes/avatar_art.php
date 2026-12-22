<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL')||die();
/** Whole-body and portrait views share the same vetted SVG wardrobe. */
final class avatar_art {
 public static function parts():array{global $CFG;static $parts=null;return $parts??=json_decode(file_get_contents($CFG->dirroot.'/portal-assets/avatar-parts.json'),true,512,JSON_THROW_ON_ERROR);}
 public static function render(array $cfg,string $tone='mint',string $view='portrait'):string{
  $c=game_identity::normalize_memoji($cfg);$o=game_identity::MEMOJI_OPTIONS;$p=self::parts();$skin=$o['skin'][$c['skin']];$shirt=$o['outfit'][$c['outfit']];$shoe=$o['shoecolor'][$c['shoecolor']];$bag=$o['bagcolor'][$c['bagcolor']];$hat=$o['hatcolor'][$c['hatcolor']];$bg=game_identity::TONE_BACKDROPS[$tone]??game_identity::TONE_BACKDROPS['mint'];
  $colors=['{{skin}}'=>$skin['hex'],'{{shade}}'=>$skin['shade'],'{{outfit}}'=>$shirt['hex'],'{{outfitaccent}}'=>$shirt['accent'],'{{pantscolor}}'=>$o['pantscolor'][$c['pantscolor']]['hex'],'{{shoecolor}}'=>$shoe['hex'],'{{shoeaccent}}'=>$shoe['accent'],'{{bagcolor}}'=>$bag['hex'],'{{bagaccent}}'=>$bag['accent'],'{{hatcolor}}'=>$hat['hex'],'{{hataccent}}'=>$hat['accent']];
  $headcfg=$c;if($c['hat']!=='none'&&in_array($c['accessory'],['cap','beanie','crown'],true))$headcfg['accessory']='none';$head=game_identity::memoji_head_svg($headcfg,$tone);
  $head=preg_replace('~^<svg[^>]*>|</svg>$~','',$head);$head=preg_replace('~^<rect width="120"[^>]*/><circle cx="60" cy="68"[^>]*/><circle cx="36" cy="28"[^>]*/>~','',$head);$head=preg_replace('~<path d="M22 120[^"]*"[^>]*/>|<path d="M46 89L60 102L74 89"[^>]*/>~','',$head);
  $arms='<path d="M77 120q-12-8-17 13l-9 77q-2 15 8 18 10 0 12-14l9-69m63-25q12-8 17 13l9 77q2 15-8 18-10 0-12-14l-9-69" fill="{{skin}}"/><path d="m54 217 8 1m96-1 8-1" stroke="{{shade}}" opacity=".45" stroke-width="2" stroke-linecap="round"/>';
  $sleeves=in_array($c['top'],['hoodie','jacket','shirt'],true)?'<path d="M78 111q-16 0-20 25l-7 66 19 4 11-65m61-30q16 0 20 25l7 66-19 4-11-65" fill="{{outfit}}"/><path d="m51 198 20 4m78 0 20-4" stroke="{{outfitaccent}}" stroke-width="7"/>':'';
  $straps=$c['bag']==='backpack'?'<path d="m82 113 9 62m47-62-9 62" fill="none" stroke="{{bagaccent}}" stroke-width="7" stroke-linecap="round"/>':($c['bag']==='sling'?'<path d="m84 113 54 102" stroke="{{bagcolor}}" stroke-width="8"/><rect x="110" y="165" width="10" height="14" rx="2" fill="#B6C6D8" transform="rotate(-28 115 172)"/>':'');
  $art=$p['bag'][$c['bag']].$p['pants'][$c['pants']].$p['shoes'][$c['shoes']].$arms.$sleeves.$p['top'][$c['top']].$straps.'<g transform="translate(50 12)">'.$head.'</g>'.$p['hat'][$c['hat']].$p['jewelry'][$c['jewelry']];
  $box=$view==='full'?'0 0 220 370':'43 0 134 134';return '<svg class="portal-memoji-svg portal-character-svg" data-avatar-view="'.($view==='full'?'full':'portrait').'" viewBox="'.$box.'" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"><rect width="220" height="370" rx="28" fill="'.$bg[0].'"/><circle cx="110" cy="160" r="105" fill="'.$bg[1].'" opacity=".25"/><ellipse cx="110" cy="352" rx="53" ry="8" fill="#1D3552" opacity=".12"/>'.strtr($art,$colors).'</svg>';
 }
}
