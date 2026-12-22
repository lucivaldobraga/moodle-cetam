<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();
final class category_icons {
    public const LABELS = ['auto'=>'Automático','book'=>'Livro','education'=>'Educação','computer'=>'Tecnologia','health'=>'Saúde','business'=>'Gestão','math'=>'Matemática','language'=>'Comunicação','environment'=>'Meio ambiente','law'=>'Direito','science'=>'Ciência','art'=>'Arte e cultura'];
    private const PATHS = [
      'book'=>'<path d="M3 5c4-1 6 0 9 2 3-2 5-3 9-2v14c-4-1-6 0-9 2-3-2-5-3-9-2zM12 7v14"/>',
      'education'=>'<path d="m2 8 10-5 10 5-10 5zM6 10v7c4 3 8 3 12 0v-7M22 8v8"/>',
      'computer'=>'<rect x="4" y="3" width="16" height="13" rx="2"/><path d="M2 20h20M9 16v4m6-4v4"/>',
      'health'=>'<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/><path d="M4 12h4l2-4 3 8 2-4h5"/>',
      'business'=>'<path d="M4 20V10m5 10V4m5 16v-7m5 7V7M2 21h20"/>',
      'math'=>'<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M8 6h8M8 11h2m4 0h2m-8 4h2m4 0h2m-8 4h2m4 0h2"/>',
      'language'=>'<path d="M4 3h16v14H9l-5 4zM8 7h8M8 11h6"/>',
      'environment'=>'<path d="M20 3C8 2 3 8 6 15s15 5 14-12Z"/><path d="M4 21 16 9"/>',
      'law'=>'<path d="M12 3v18M6 21h12M3 7h18M6 7l-4 8h8Zm12 0-4 8h8Z"/>',
      'science'=>'<path d="M9 3h6M10 3v7l-6 10a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1l-6-10V3M7 15h10"/>',
      'art'=>'<path d="M12 3a9 9 0 1 0 0 18h1a2 2 0 0 0 1-4c-2-1-1-3 1-3h2a4 4 0 0 0 4-4c0-4-4-7-9-7Z"/><circle cx="7" cy="10" r="1"/><circle cx="11" cy="7" r="1"/><circle cx="16" cy="8" r="1"/>',
    ];
    public static function automatic(string $name): string {
        foreach (self::rules() as $icon=>$pattern) { if (preg_match('~'.$pattern.'~iu',$name)) { return $icon; } }
        return 'book';
    }
    public static function rules(): array { return ['computer'=>'tecnolog|inform[aá]tica|digital|programa[cç][aã]o|planilha','health'=>'sa[uú]de|enferm|medicina|nutri[cç]|farm[aá]cia','business'=>'gest[aã]o|finan[cç]|administra[cç]|neg[oó]cio|empreended','math'=>'matem[aá]tica|c[aá]lculo|estat[ií]stica','language'=>'comunica[cç]|portugu[eê]s|texto|idioma|ingl[eê]s|espanhol','environment'=>'ambiente|ambiental|sustent|ecologia|reciclagem','law'=>'direito|jur[ií]d|legisla[cç]','science'=>'ci[eê]ncia|qu[ií]mica|f[ií]sica|biologia','art'=>'arte|cultura|m[uú]sica|design','education'=>'educa[cç]|pedag[oó]g|estudo|doc[eê]ncia']; }
    public static function selected(int $categoryid): string {
        $value=(string)get_config('local_cetambi','category_icon_'.$categoryid);
        return isset(self::LABELS[$value]) ? $value : 'auto';
    }
    public static function svg(string $key): string {
        $path=self::PATHS[$key] ?? self::PATHS['book'];
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$path.'</svg>';
    }
    public static function for_category(int $categoryid,string $name): string {
        $key=self::selected($categoryid);return self::svg($key==='auto' ? self::automatic($name) : $key);
    }
    public static function save(int $categoryid,string $key): void {
        global $DB;
        if (!isset(self::LABELS[$key]) || !$DB->record_exists('course_categories',['id'=>$categoryid])) { throw new \invalid_parameter_exception('Ícone ou categoria inválidos.'); }
        if ($key==='auto') { unset_config('category_icon_'.$categoryid,'local_cetambi'); }
        else { set_config('category_icon_'.$categoryid,$key,'local_cetambi'); }
    }
    public static function changed(\core\event\base $event): void {
        global $PAGE;
        // The native form validates category data and permissions before emitting this event.
        if ((defined('CLI_SCRIPT') && CLI_SCRIPT) || ($_SERVER['REQUEST_METHOD'] ?? '')!=='POST'
                || !isset($_POST['portalcategoryicon']) || !confirm_sesskey()
                || parse_url($PAGE->url->out(false),PHP_URL_PATH)!=='/course/editcategory.php') { return; }
        $key=optional_param('portalcategoryicon','auto',PARAM_ALPHANUMEXT);
        if (!isset(self::LABELS[$key]) || !has_capability('moodle/category:manage',\context_coursecat::instance($event->objectid))) { return; }
        self::save((int)$event->objectid,$key);
    }
    public static function deleted(\core\event\base $event): void { unset_config('category_icon_'.$event->objectid,'local_cetambi'); }
    public static function form_assets(\core\hook\output\before_standard_head_html_generation $hook): void {
        global $PAGE,$DB;
        if (parse_url($PAGE->url->out(false),PHP_URL_PATH)!=='/course/editcategory.php'
                || !has_capability('moodle/category:manage',$PAGE->context)) { return; }
        $categoryid=optional_param('id',0,PARAM_INT);$selected=self::selected($categoryid);
        $posted=optional_param('portalcategoryicon','',PARAM_ALPHANUMEXT);if(isset(self::LABELS[$posted])){$selected=$posted;}
        $options=[];foreach(self::LABELS as $key=>$label){$options[]=['value'=>$key,'label'=>$label,'svg'=>self::svg($key==='auto'?'book':$key)];}
        $json=json_encode(['selected'=>$selected,'options'=>$options,'rules'=>self::rules()],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR);
        $hook->add_html(\html_writer::tag('script',$json,['type'=>'application/json','id'=>'portal-category-icons-data']));
        $PAGE->requires->css(new \moodle_url('/portal-assets/category-icons.css',['v'=>2026120101]));
        $PAGE->requires->js(new \moodle_url('/portal-assets/category-icons.js',['v'=>2026120101]));
    }
}
