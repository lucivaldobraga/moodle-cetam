<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();
/** Strict local configuration for react-nice-avatar 1.5.0. No user SVG or external image service. */
final class nice_avatar {
    public static function studio(): array {static $data=null;return $data??=json_decode(file_get_contents($GLOBALS['CFG']->dirroot.'/portal-assets/vendor/nice-avatar/options.json'),true,512,JSON_THROW_ON_ERROR);}
    public static function normalize(string|array|null $raw): array {
        $data=is_array($raw)?$raw:(json_decode($raw??'',true)?:[]);if(!is_array($data))$data=[];$studio=self::studio();$clean=[];
        foreach($studio['defaults'] as $key=>$default){$value=$data[$key]??$default;$clean[$key]=is_string($value)&&isset($studio['options'][$key][$value])?$value:$default;}
        return $clean;
    }
    public static function valid(string $raw): bool {
        $data=json_decode($raw,true);if(!is_array($data)||strlen($raw)>3000)return false;$options=self::studio()['options'];
        foreach($data as $key=>$value){if(!is_string($value)||!isset($options[$key][$value]))return false;}return true;
    }
    public static function from_profile(?\stdClass $p): array {
        if(($p->emote??'')==='nice')return self::normalize($p->avatarconfig??'');
        $old=game_identity::normalize_memoji($p->avatarconfig??'');$c=self::normalize(null);
        $c['hairStyle']=['short'=>'normal','curly'=>'thick','afro'=>'thick','long'=>'womanLong','wavy'=>'womanLong','bun'=>'womanLong','ponytail'=>'womanLong','bob'=>'womanShort','spiky'=>'mohawk','bald'=>'normal'][$old['hair']]??'normal';
        $c['faceColor']=['porcelain'=>'#F9C9B6','fair'=>'#F9C9B6','warm'=>'#D49B76','tan'=>'#D49B76','brown'=>'#AC6651','deep'=>'#754D3A'][$old['skin']]??'#D49B76';
        $c['hairColor']=['espresso'=>'#593529','black'=>'#161C29','brown'=>'#593529','chestnut'=>'#AD6E38','blonde'=>'#E6C27E','silver'=>'#D8DCE3','violet'=>'#8947B6'][$old['haircolor']]??'#593529';
        $c['glassesStyle']=in_array($old['glasses'],['round','square'],true)?$old['glasses']:'none';
        $c['mouthStyle']=$old['mouth']==='grin'?'laugh':($old['mouth']==='calm'?'peace':'smile');$c['eyeStyle']=$old['eyes']==='happy'?'smile':'circle';
        $c['hatStyle']=($old['hat']==='beanie'||$old['accessory']==='beanie')?'beanie':'none';
        $c['bgColor']=['mint'=>'#D4F2E8','blue'=>'#DCE8FA','violet'=>'#EBE0F8','amber'=>'#F8EACC','rose'=>'#F5DBE4','slate'=>'#DEE5ED'][$p->color??'mint']??'#D4F2E8';
        return $c;
    }
    public static function render(?\stdClass $p): string {
        $config=self::from_profile($p);
        return '<span class="ld-game-avatar ld-game-avatar--nice" aria-hidden="true"><span class="portal-nice-avatar" data-nice-avatar="'.s(json_encode($config)).'">'.portal_icons::svg('user').'</span></span>';
    }
}
