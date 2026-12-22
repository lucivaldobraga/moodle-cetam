<?php
namespace local_cetambi;
defined('MOODLE_INTERNAL') || die();

/** Course-scoped pseudonyms and customizable local SVG Memoji avatars. Public ranking never returns Moodle identity fields. */
final class game_identity {
    const EMOTES = [
        'nice' => 'Retrato personalizado',
        'memoji' => 'Memoji personalizado',
        'fox' => 'Órbita',
        'owl' => 'Bússola',
        'panda' => 'Escudo',
        'cat' => 'Gato',
        'frog' => 'Folha',
        'lion' => 'Coroa',
        'whale' => 'Ondas',
        'octopus' => 'Abertura',
        'robot' => 'Robô',
        'alien' => 'Brilho',
        'rocket' => 'Foguete',
        'planet' => 'Eclipse',
    ];

    const AVATAR_ICONS = [
        'fox' => 'orbit',
        'owl' => 'compass',
        'panda' => 'shield',
        'cat' => 'cat',
        'frog' => 'leaf',
        'lion' => 'crown',
        'whale' => 'waves',
        'octopus' => 'aperture',
        'robot' => 'bot',
        'alien' => 'sparkles',
        'rocket' => 'rocket',
        'planet' => 'eclipse',
    ];

    const COLORS = [
        'mint' => 'Verde',
        'sky' => 'Azul',
        'violet' => 'Violeta',
        'amber' => 'Âmbar',
        'rose' => 'Rosa',
    ];

    const MEMOJI_DEFAULTS = [
        'skin' => 'warm',
        'hair' => 'short',
        'haircolor' => 'espresso',
        'eyes' => 'classic',
        'mouth' => 'smile',
        'glasses' => 'none',
        'accessory' => 'none',
        'outfit' => 'emerald',
        'top' => 'tshirt',
        'pants' => 'jeans',
        'pantscolor' => 'denim',
        'shoes' => 'sneakers',
        'shoecolor' => 'white',
        'bag' => 'none',
        'bagcolor' => 'navy',
        'hat' => 'none',
        'hatcolor' => 'navy',
        'jewelry' => 'none',
    ];

    const MEMOJI_OPTIONS = [
        'skin' => [
            'porcelain' => ['label' => 'Claro', 'hex' => '#FCE0CC', 'shade' => '#E9C1A4'],
            'peach' => ['label' => 'Pêssego', 'hex' => '#F4C49F', 'shade' => '#DFA479'],
            'warm' => ['label' => 'Dourado', 'hex' => '#E2A678', 'shade' => '#C68557'],
            'caramel' => ['label' => 'Caramelo', 'hex' => '#C4814E', 'shade' => '#A46435'],
            'chestnut' => ['label' => 'Castanho', 'hex' => '#8E552E', 'shade' => '#713F1F'],
            'deep' => ['label' => 'Ébano', 'hex' => '#5C351E', 'shade' => '#422413'],
        ],
        'hair' => [
            'short' => ['label' => 'Curto'],
            'curly' => ['label' => 'Cacheado'],
            'afro' => ['label' => 'Crespo'],
            'long' => ['label' => 'Longo'],
            'wavy' => ['label' => 'Ondulado'],
            'bun' => ['label' => 'Coque'],
            'ponytail' => ['label' => 'Rabo'],
            'bob' => ['label' => 'Chanel'],
            'spiky' => ['label' => 'Topete'],
            'none' => ['label' => 'Sem cabelo'],
        ],
        'haircolor' => [
            'noir' => ['label' => 'Preto', 'hex' => '#1D2130', 'hi' => '#383F58'],
            'espresso' => ['label' => 'Castanho escuro', 'hex' => '#3D251B', 'hi' => '#5E3B2B'],
            'chestnut' => ['label' => 'Castanho', 'hex' => '#734427', 'hi' => '#975D38'],
            'honey' => ['label' => 'Loiro', 'hex' => '#C99244', 'hi' => '#E3B469'],
            'auburn' => ['label' => 'Ruivo', 'hex' => '#A8422B', 'hi' => '#CA5D43'],
            'silver' => ['label' => 'Grisalho', 'hex' => '#98A4B8', 'hi' => '#BAC5D6'],
            'cobalt' => ['label' => 'Azul', 'hex' => '#295EC2', 'hi' => '#4E82E2'],
            'plum' => ['label' => 'Roxo', 'hex' => '#7A3EB1', 'hi' => '#9E62D4'],
        ],
        'eyes' => [
            'classic' => ['label' => 'Padrão'],
            'happy' => ['label' => 'Sorridentes'],
            'focused' => ['label' => 'Determinados'],
            'wink' => ['label' => 'Piscando'],
            'bright' => ['label' => 'Brilhantes'],
        ],
        'mouth' => [
            'smile' => ['label' => 'Sorriso'],
            'grin' => ['label' => 'Alegre'],
            'calm' => ['label' => 'Tranquilo'],
            'smirk' => ['label' => 'Confiante'],
            'wow' => ['label' => 'Animado'],
        ],
        'glasses' => [
            'none' => ['label' => 'Nenhum'],
            'round' => ['label' => 'Redondos'],
            'square' => ['label' => 'Retangulares'],
            'shades' => ['label' => 'Escuros'],
            'cat' => ['label' => 'Gatinho'],
        ],
        'accessory' => [
            'none' => ['label' => 'Nenhum'],
            'headphones' => ['label' => 'Fone'],
            'cap' => ['label' => 'Boné'],
            'beanie' => ['label' => 'Touca'],
            'crown' => ['label' => 'Coroa'],
            'star' => ['label' => 'Estrela'],
            'earrings' => ['label' => 'Brincos'],
        ],
        'outfit' => [
            'navy' => ['label' => 'Marinho', 'hex' => '#1A305C', 'accent' => '#3B5C9B'],
            'emerald' => ['label' => 'Verde', 'hex' => '#007F6C', 'accent' => '#2CB39B'],
            'violet' => ['label' => 'Violeta', 'hex' => '#6740B4', 'accent' => '#9472DE'],
            'amber' => ['label' => 'Âmbar', 'hex' => '#C67714', 'accent' => '#E5A241'],
            'rose' => ['label' => 'Rosa', 'hex' => '#B73B66', 'accent' => '#DF6B93'],
            'slate' => ['label' => 'Grafite', 'hex' => '#364962', 'accent' => '#5C7494'],
        ],
        'top' => ['tshirt'=>['label'=>'Camiseta'],'hoodie'=>['label'=>'Moletom'],'polo'=>['label'=>'Polo'],'jacket'=>['label'=>'Jaqueta'],'shirt'=>['label'=>'Camisa']],
        'pants' => ['jeans'=>['label'=>'Jeans'],'jogger'=>['label'=>'Jogger'],'chino'=>['label'=>'Chino'],'shorts'=>['label'=>'Bermuda'],'skirt'=>['label'=>'Saia']],
        'pantscolor' => ['denim'=>['label'=>'Jeans azul','hex'=>'#3B5E8D'],'navy'=>['label'=>'Marinho','hex'=>'#25354F'],'graphite'=>['label'=>'Grafite','hex'=>'#454A59'],'sand'=>['label'=>'Areia','hex'=>'#B49B77'],'black'=>['label'=>'Preto','hex'=>'#252A35']],
        'shoes' => ['sneakers'=>['label'=>'Tênis esportivo'],'canvas'=>['label'=>'Tênis casual'],'boots'=>['label'=>'Botas']],
        'shoecolor' => ['white'=>['label'=>'Branco','hex'=>'#E7EBEF','accent'=>'#7B899D'],'black'=>['label'=>'Preto','hex'=>'#343945','accent'=>'#E2E9EF'],'navy'=>['label'=>'Azul','hex'=>'#315786','accent'=>'#BFD3EC'],'rose'=>['label'=>'Rosa','hex'=>'#C16D8B','accent'=>'#FAE5EF'],'mint'=>['label'=>'Verde','hex'=>'#287B6D','accent'=>'#C8EEE5']],
        'bag' => ['none'=>['label'=>'Sem mochila'],'backpack'=>['label'=>'Mochila'],'sling'=>['label'=>'Bolsa transversal']],
        'bagcolor' => ['navy'=>['label'=>'Marinho','hex'=>'#2C4269','accent'=>'#526C91'],'mint'=>['label'=>'Verde','hex'=>'#257F70','accent'=>'#58B39E'],'rose'=>['label'=>'Rosa','hex'=>'#B36080','accent'=>'#D48EA8'],'sand'=>['label'=>'Areia','hex'=>'#AF8D61','accent'=>'#D3B88F'],'black'=>['label'=>'Preto','hex'=>'#2E3444','accent'=>'#566177']],
        'hat' => ['none'=>['label'=>'Sem chapéu'],'cap'=>['label'=>'Boné'],'beanie'=>['label'=>'Gorro'],'bucket'=>['label'=>'Bucket'],'fedora'=>['label'=>'Chapéu']],
        'hatcolor' => ['navy'=>['label'=>'Marinho','hex'=>'#2C4269','accent'=>'#526C91'],'mint'=>['label'=>'Verde','hex'=>'#257F70','accent'=>'#58B39E'],'rose'=>['label'=>'Rosa','hex'=>'#B36080','accent'=>'#D48EA8'],'sand'=>['label'=>'Areia','hex'=>'#AF8D61','accent'=>'#D3B88F'],'black'=>['label'=>'Preto','hex'=>'#2E3444','accent'=>'#566177']],
        'jewelry' => ['none'=>['label'=>'Sem adorno'],'watch'=>['label'=>'Relógio'],'bracelet'=>['label'=>'Pulseira'],'necklace'=>['label'=>'Colar']],
    ];

    const TONE_BACKDROPS = [
        'mint' => ['#D7F5EB', '#8BE0C5'],
        'sky' => ['#DAEBFB', '#8CC0F5'],
        'violet' => ['#E9E1FD', '#BEA7FA'],
        'amber' => ['#FCEECA', '#F3C76A'],
        'rose' => ['#FCE0EA', '#F39CBB'],
    ];

    public static function install(): void {
        global $DB;
        $m = $DB->get_manager();
        $t = new \xmldb_table('local_cetambi_game_profiles');
        if (!$m->table_exists($t)) {
            $t->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            foreach (['courseid', 'userid', 'timecreated', 'timemodified'] as $f) {
                $t->add_field($f, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            }
            foreach (['nickname' => 24, 'nicknamekey' => 64, 'emote' => 20, 'color' => 20] as $f => $len) {
                $t->add_field($f, XMLDB_TYPE_CHAR, (string)$len, null, XMLDB_NOTNULL, null, '');
            }
            $t->add_field('avatarconfig', XMLDB_TYPE_TEXT);
            $t->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $t->add_index('course_user', XMLDB_INDEX_UNIQUE, ['courseid', 'userid']);
            $t->add_index('course_nickname', XMLDB_INDEX_UNIQUE, ['courseid', 'nicknamekey']);
            $m->create_table($t);
            return;
        }
        $avatarfield = new \xmldb_field('avatarconfig', XMLDB_TYPE_TEXT);
        if (!$m->field_exists($t, $avatarfield)) {
            $m->add_field($t, $avatarfield);
        }
    }

    public static function profile(int $courseid): ?\stdClass {
        global $DB, $USER;
        return $DB->get_record('local_cetambi_game_profiles', ['courseid' => $courseid, 'userid' => $USER->id]) ?: null;
    }

    public static function participant(\stdClass $c): bool {
        global $USER, $CFG;
        require_once $CFG->libdir . '/completionlib.php';
        $ci = new \completion_info($c);
        return !isguestuser() && is_enrolled(\context_course::instance($c->id), $USER, '', true) && $ci->is_enabled() && $ci->is_tracked_user($USER->id);
    }

    public static function normalize_memoji(string|array|null $raw): array {
        $parsed = is_array($raw) ? $raw : (is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : []);
        if (!is_array($parsed)) {
            $parsed = [];
        }
        $clean = [];
        foreach (self::MEMOJI_DEFAULTS as $key => $default) {
            $val = $parsed[$key] ?? $default;
            $clean[$key] = is_string($val) && isset(self::MEMOJI_OPTIONS[$key][$val]) ? $val : $default;
        }
        return $clean;
    }

    public static function valid_memoji_json(string $raw): bool {
        if (trim($raw) === '') {
            return true;
        }
        $parsed = json_decode($raw, true);
        if (!is_array($parsed)) {
            return false;
        }
        foreach ($parsed as $key => $val) {
            if (!isset(self::MEMOJI_OPTIONS[$key]) || !is_string($val) || !isset(self::MEMOJI_OPTIONS[$key][$val])) {
                return false;
            }
        }
        return true;
    }

    public static function errors(\stdClass $c, string $nick, string $emote, string $color, string $avatarconfig = ''): array {
        global $DB, $USER;
        $e = [];
        $nick = trim($nick);
        if (!preg_match('/^[\p{L}\p{N}][\p{L}\p{N}_-]{2,19}$/u', $nick)) {
            $e['nickname'] = 'Use de 3 a 20 letras, números, hífen ou sublinhado, sem espaços.';
        }
        if (preg_match('/\d{6}/', $nick)) {
            $e['nickname'] = 'Não use telefone, CPF ou outros números pessoais.';
        }
        $key = \core_text::strtolower($nick);
        foreach ([$USER->firstname, $USER->lastname, $USER->username] as $part) {
            $part = \core_text::strtolower(trim($part));
            if (\core_text::strlen($part) >= 3 && str_contains($key, $part)) {
                $e['nickname'] = 'Escolha um apelido diferente do seu nome e usuário de acesso.';
            }
        }
        if ($DB->record_exists_select('local_cetambi_game_profiles', 'courseid=? AND nicknamekey=? AND userid<>?', [$c->id, $key, $USER->id])) {
            $e['nickname'] = 'Este apelido já está em uso nesta turma.';
        }
        if (!isset(self::EMOTES[$emote])) {
            $e['emote'] = 'Escolha um avatar.';
        }
        if (!isset(self::COLORS[$color])) {
            $e['color'] = 'Escolha uma cor.';
        }
        if ($emote === 'memoji' && !self::valid_memoji_json($avatarconfig)) {
            $e['emote'] = 'Personalização de avatar inválida. Escolha opções disponíveis.';
        }
        if ($emote === 'nice' && !nice_avatar::valid($avatarconfig)) {$e['emote']='Escolha opções válidas para o retrato.';}
        return $e;
    }

    public static function save(\stdClass $c, string $nick, string $emote, string $color, string $avatarconfig = ''): void {
        global $USER, $DB;
        if (!self::participant($c)) {
            throw new \required_capability_exception(\context_course::instance($c->id), 'moodle/course:isincompletionreports', 'nopermissions', '');
        }
        $nick = trim($nick);
        $errors = self::errors($c, $nick, $emote, $color, $avatarconfig);
        if ($errors) {
            throw new \invalid_parameter_exception(reset($errors));
        }
        $p = self::profile($c->id) ?? (object)['courseid' => $c->id, 'userid' => $USER->id, 'timecreated' => time()];
        $p->nickname = $nick;
        $p->nicknamekey = \core_text::strtolower($nick);
        $p->emote = $emote;
        $p->color = $color;
        $storedconfig = $emote === 'memoji' ? json_encode(self::normalize_memoji($avatarconfig), JSON_UNESCAPED_UNICODE) : '';
        if($emote==='nice')$storedconfig=json_encode(nice_avatar::normalize($avatarconfig),JSON_UNESCAPED_UNICODE);
        $hascol = $DB->get_manager()->field_exists(new \xmldb_table('local_cetambi_game_profiles'), new \xmldb_field('avatarconfig'));
        if ($hascol) {
            $p->avatarconfig = $storedconfig;
        }
        $p->timemodified = time();
        if (!empty($p->id)) {
            $DB->update_record('local_cetambi_game_profiles', $p);
        } else {
            $DB->insert_record('local_cetambi_game_profiles', $p);
        }
    }

    public static function require_profile(\stdClass $c): void {
        if (gamification::enabled($c->id) && self::participant($c) && !self::profile($c->id)) {
            redirect(new \moodle_url('/local/portal/game-profile.php', ['id' => $c->id, 'lesson' => optional_param('lesson', 0, PARAM_INT)]));
        }
    }

    public static function user_deleted(\core\event\user_deleted $e): void {
        global $DB;
        $DB->delete_records('local_cetambi_game_profiles', ['userid' => $e->objectid]);
    }

    public static function course_deleted(\core\event\course_deleted $e): void {
        global $DB;
        $DB->delete_records('local_cetambi_game_profiles', ['courseid' => $e->objectid]);
    }

    /** Server-side safe SVG Memoji portrait rendered exclusively from allowlisted options. */
    public static function memoji_svg(array $cfg, string $color = 'mint'): string {return avatar_art::render($cfg,$color,'portrait');}

    public static function memoji_head_svg(array $cfg, string $color = 'mint'): string {
        $c = self::normalize_memoji($cfg);
        $skin = self::MEMOJI_OPTIONS['skin'][$c['skin']]['hex'];
        $shade = self::MEMOJI_OPTIONS['skin'][$c['skin']]['shade'];
        $hc = self::MEMOJI_OPTIONS['haircolor'][$c['haircolor']]['hex'];
        $hhi = self::MEMOJI_OPTIONS['haircolor'][$c['haircolor']]['hi'];
        $outfit = self::MEMOJI_OPTIONS['outfit'][$c['outfit']]['hex'];
        $oaccent = self::MEMOJI_OPTIONS['outfit'][$c['outfit']]['accent'];
        [$bglight, $bgmid] = self::TONE_BACKDROPS[$color] ?? self::TONE_BACKDROPS['mint'];

        $backhair = match ($c['hair']) {
            'long' => '<path d="M26 52C24 72 24 92 29 108H91C96 92 96 72 94 52C92 24 77 15 60 15C43 15 28 24 26 52Z" fill="'.$hc.'"/>',
            'wavy' => '<path d="M25 53C21 66 25 78 22 92C21 98 25 106 31 108H89C95 106 99 98 98 92C95 78 99 66 95 53C92 24 77 15 60 15C43 15 28 24 25 53Z" fill="'.$hc.'"/>',
            'afro' => '<circle cx="60" cy="48" r="40" fill="'.$hc.'"/><circle cx="31" cy="40" r="14" fill="'.$hc.'"/><circle cx="89" cy="40" r="14" fill="'.$hc.'"/><circle cx="44" cy="21" r="14" fill="'.$hc.'"/><circle cx="76" cy="21" r="14" fill="'.$hc.'"/><circle cx="60" cy="17" r="14" fill="'.$hc.'"/>',
            'bun' => '<circle cx="60" cy="15" r="13" fill="'.$hc.'"/><path d="M51 23C55 21 65 21 69 23" stroke="'.$oaccent.'" stroke-width="3" stroke-linecap="round"/>',
            'ponytail' => '<path d="M84 30C98 33 105 49 101 70C99 80 94 86 89 88C91 74 91 58 84 44Z" fill="'.$hc.'"/><circle cx="84" cy="36" r="4" fill="'.$oaccent.'"/>',
            'bob' => '<path d="M26 54C25 70 28 84 35 89H85C92 84 95 70 94 54C92 26 77 16 60 16C43 16 28 26 26 54Z" fill="'.$hc.'"/>',
            default => '',
        };

        $fronthair = match ($c['hair']) {
            'short' => '<path d="M31 53C31 32 42 20 60 20C78 20 89 32 89 53C87 40 78 33 65 34C54 35 46 31 40 36C35 40 33 46 31 53Z" fill="'.$hc.'"/><path d="M44 26C53 22 67 22 76 27" stroke="'.$hhi.'" stroke-width="2.6" stroke-linecap="round" opacity=".55"/>',
            'curly' => '<g fill="'.$hc.'"><circle cx="37" cy="37" r="9"/><circle cx="46" cy="28" r="10"/><circle cx="60" cy="25" r="10.5"/><circle cx="74" cy="28" r="10"/><circle cx="83" cy="37" r="9"/><circle cx="33" cy="48" r="6"/><circle cx="87" cy="48" r="6"/></g>',
            'afro' => '<path d="M32 45C36 33 47 28 60 28C73 28 84 33 88 45C83 37 73 34 60 34C47 34 37 37 32 45Z" fill="'.$hc.'"/>',
            'long' => '<path d="M31 55C31 31 43 20 60 20C77 20 89 31 89 55C85 39 75 33 64 33C56 33 48 39 39 43C35 45 33 49 31 55Z" fill="'.$hc.'"/><path d="M48 25C57 22 67 23 75 27" stroke="'.$hhi.'" stroke-width="2.4" stroke-linecap="round" opacity=".5"/>',
            'wavy' => '<path d="M31 54C31 31 43 20 60 20C77 20 89 31 89 54C84 41 76 35 67 35C58 35 53 41 44 41C38 41 34 46 31 54Z" fill="'.$hc.'"/>',
            'bun', 'ponytail' => '<path d="M31 52C32 31 43 21 60 21C77 21 88 31 89 52C84 38 74 32 60 32C46 32 36 38 31 52Z" fill="'.$hc.'"/>',
            'bob' => '<path d="M30 53C31 31 43 20 60 20C77 20 89 31 90 53C85 40 77 36 60 36C43 36 35 40 30 53Z" fill="'.$hc.'"/>',
            'spiky' => '<path d="M31 52C31 37 36 28 43 24L47 16L54 22L61 13L68 22L77 17L79 26C86 30 89 39 89 52C84 39 75 33 60 33C45 33 36 39 31 52Z" fill="'.$hc.'"/>',
            default => '',
        };

        $eyes = match ($c['eyes']) {
            'happy' => '<path d="M42 58Q48 52 54 58" fill="none" stroke="#1E2538" stroke-width="3" stroke-linecap="round"/><path d="M66 58Q72 52 78 58" fill="none" stroke="#1E2538" stroke-width="3" stroke-linecap="round"/><path d="M41 49Q48 45 54 48" fill="none" stroke="'.$hc.'" stroke-width="2.4" stroke-linecap="round"/><path d="M66 48Q72 45 79 49" fill="none" stroke="'.$hc.'" stroke-width="2.4" stroke-linecap="round"/>',
            'focused' => '<circle cx="48" cy="57" r="4.2" fill="#1E2538"/><circle cx="72" cy="57" r="4.2" fill="#1E2538"/><circle cx="49.3" cy="55.6" r="1.4" fill="#fff"/><circle cx="73.3" cy="55.6" r="1.4" fill="#fff"/><path d="M41 48L54 51" stroke="'.$hc.'" stroke-width="2.7" stroke-linecap="round"/><path d="M79 48L66 51" stroke="'.$hc.'" stroke-width="2.7" stroke-linecap="round"/>',
            'wink' => '<circle cx="48" cy="57" r="4.3" fill="#1E2538"/><circle cx="49.4" cy="55.5" r="1.5" fill="#fff"/><path d="M66 58Q72 53 78 58" fill="none" stroke="#1E2538" stroke-width="3" stroke-linecap="round"/><path d="M41 49Q48 45 54 49" fill="none" stroke="'.$hc.'" stroke-width="2.4" stroke-linecap="round"/><path d="M66 49Q72 46 79 49" fill="none" stroke="'.$hc.'" stroke-width="2.4" stroke-linecap="round"/>',
            'bright' => '<ellipse cx="48" cy="57" rx="4.8" ry="5.4" fill="#1E2538"/><ellipse cx="72" cy="57" rx="4.8" ry="5.4" fill="#1E2538"/><circle cx="49.7" cy="55" r="1.8" fill="#fff"/><circle cx="73.7" cy="55" r="1.8" fill="#fff"/><circle cx="46.4" cy="59" r=".9" fill="#fff"/><circle cx="70.4" cy="59" r=".9" fill="#fff"/><path d="M41 48Q48 44 54 48" fill="none" stroke="'.$hc.'" stroke-width="2.3" stroke-linecap="round"/><path d="M66 48Q72 44 79 48" fill="none" stroke="'.$hc.'" stroke-width="2.3" stroke-linecap="round"/>',
            default => '<circle cx="48" cy="57" r="4.3" fill="#1E2538"/><circle cx="72" cy="57" r="4.3" fill="#1E2538"/><circle cx="49.4" cy="55.5" r="1.5" fill="#fff"/><circle cx="73.4" cy="55.5" r="1.5" fill="#fff"/><path d="M41 49Q48 45 54 49" fill="none" stroke="'.$hc.'" stroke-width="2.4" stroke-linecap="round"/><path d="M66 49Q72 45 79 49" fill="none" stroke="'.$hc.'" stroke-width="2.4" stroke-linecap="round"/>',
        };

        $mouth = match ($c['mouth']) {
            'grin' => '<path d="M48 72Q60 85 72 72Z" fill="#A63A46"/><path d="M51 73Q60 76 69 73L68 76Q60 78 52 76Z" fill="#fff"/>',
            'calm' => '<path d="M53 74Q60 77 67 74" fill="none" stroke="#8C413C" stroke-width="2.8" stroke-linecap="round"/>',
            'smirk' => '<path d="M51 74Q61 78 70 71" fill="none" stroke="#8C413C" stroke-width="2.9" stroke-linecap="round"/>',
            'wow' => '<ellipse cx="60" cy="75" rx="5.2" ry="6" fill="#A63A46"/><ellipse cx="60" cy="78" rx="3" ry="2" fill="#E36E7A"/>',
            default => '<path d="M49 72Q60 82 71 72" fill="none" stroke="#8C413C" stroke-width="3" stroke-linecap="round"/>',
        };

        $glasses = match ($c['glasses']) {
            'round' => '<g fill="#ffffff22" stroke="#1E2B44" stroke-width="2.4"><circle cx="47" cy="57" r="10"/><circle cx="73" cy="57" r="10"/><path d="M57 57H63M32 56H37M83 56H88" fill="none"/></g>',
            'square' => '<g fill="#ffffff20" stroke="#1E2B44" stroke-width="2.4"><rect x="37" y="49" width="20" height="15" rx="4"/><rect x="63" y="49" width="20" height="15" rx="4"/><path d="M57 56H63M32 55H37M83 55H88" fill="none"/></g>',
            'shades' => '<g><rect x="36" y="49" width="21" height="15" rx="5" fill="#141F35"/><rect x="63" y="49" width="21" height="15" rx="5" fill="#141F35"/><path d="M57 55H63M31 54H36M84 54H89" stroke="#141F35" stroke-width="2.6"/><path d="M40 53L46 60M67 53L73 60" stroke="#fff" stroke-width="1.6" stroke-linecap="round" opacity=".38"/></g>',
            'cat' => '<g fill="#ffffff1f" stroke="#5D2A68" stroke-width="2.4"><path d="M35 51L56 52C57 60 53 65 46 65C39 65 36 60 35 51Z"/><path d="M85 51L64 52C63 60 67 65 74 65C81 65 84 60 85 51Z"/><path d="M56 55H64" fill="none"/></g>',
            default => '',
        };

        $accessory = match ($c['accessory']) {
            'headphones' => '<path d="M27 56C27 31 41 18 60 18C79 18 93 31 93 56" fill="none" stroke="#1B2F58" stroke-width="5.5" stroke-linecap="round"/><rect x="21" y="48" width="10" height="22" rx="5" fill="#007F6C"/><rect x="89" y="48" width="10" height="22" rx="5" fill="#007F6C"/><rect x="23" y="51" width="3" height="16" rx="1.5" fill="#7CE3C5" opacity=".7"/><rect x="94" y="51" width="3" height="16" rx="1.5" fill="#7CE3C5" opacity=".7"/>',
            'cap' => '<path d="M29 41C31 22 44 15 60 15C76 15 89 22 91 41Z" fill="'.$outfit.'"/><path d="M27 40C44 35 76 35 96 42C94 46 84 46 60 44C41 43 31 44 27 40Z" fill="'.$oaccent.'"/>',
            'beanie' => '<path d="M29 43C31 21 43 14 60 14C77 14 89 21 91 43Z" fill="'.$outfit.'"/><rect x="28" y="36" width="64" height="10" rx="5" fill="'.$oaccent.'"/><circle cx="60" cy="12" r="5" fill="'.$oaccent.'"/>',
            'crown' => '<path d="M39 27L43 13L53 21L60 10L67 21L77 13L81 27Z" fill="#F2BE42" stroke="#C68C18" stroke-width="1.5" stroke-linejoin="round"/><circle cx="60" cy="21" r="2.2" fill="#007F6C"/><circle cx="48" cy="22" r="1.8" fill="#1B315E"/><circle cx="72" cy="22" r="1.8" fill="#1B315E"/>',
            'star' => '<path d="M81 28L83.4 33L89 33.7L84.9 37.5L86 43L81 40.3L76 43L77.1 37.5L73 33.7L78.6 33Z" fill="#F5C344" stroke="#B97B12" stroke-width="1.2"/>',
            'earrings' => '<circle cx="31" cy="68" r="3.4" fill="#F5C344" stroke="#B97B12" stroke-width="1"/><circle cx="89" cy="68" r="3.4" fill="#F5C344" stroke="#B97B12" stroke-width="1"/>',
            default => '',
        };

        return '<svg class="portal-memoji-svg" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">'
            . '<rect width="120" height="120" rx="34" fill="'.$bglight.'"/>'
            . '<circle cx="60" cy="68" r="48" fill="'.$bgmid.'" opacity=".36"/>'
            . '<circle cx="36" cy="28" r="18" fill="#ffffff" opacity=".45"/>'
            . $backhair
            . '<path d="M22 120C24 97 38 87 60 87C82 87 96 97 98 120Z" fill="'.$outfit.'"/>'
            . '<path d="M46 89L60 102L74 89" fill="none" stroke="'.$oaccent.'" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>'
            . '<rect x="51" y="76" width="18" height="18" rx="8" fill="'.$shade.'"/>'
            . '<circle cx="32" cy="59" r="7" fill="'.$skin.'"/><circle cx="88" cy="59" r="7" fill="'.$skin.'"/>'
            . '<circle cx="32" cy="59" r="3.5" fill="'.$shade.'" opacity=".45"/><circle cx="88" cy="59" r="3.5" fill="'.$shade.'" opacity=".45"/>'
            . '<rect x="33" y="25" width="54" height="62" rx="27" fill="'.$skin.'"/>'
            . '<ellipse cx="52" cy="37" rx="14" ry="8" fill="#ffffff" opacity=".16"/>'
            . '<ellipse cx="42" cy="66" rx="5.5" ry="3" fill="#E97E82" opacity=".32"/>'
            . '<ellipse cx="78" cy="66" rx="5.5" ry="3" fill="#E97E82" opacity=".32"/>'
            . '<path d="M58.5 62Q60 66.5 62 65" fill="none" stroke="'.$shade.'" stroke-width="2.2" stroke-linecap="round"/>'
            . $eyes
            . $mouth
            . $fronthair
            . $glasses
            . $accessory
            . '</svg>';
    }

    public static function avatar(?\stdClass $p): string {return nice_avatar::render($p);}

    public static function ranking(\stdClass $c, array $game): array {
        global $DB, $USER;
        if (!self::participant($c) && !has_capability('moodle/course:manageactivities', \context_course::instance($c->id))) {
            return [];
        }
        [$esql, $params] = get_enrolled_sql(\context_course::instance($c->id), 'moodle/course:isincompletionreports', 0, true);
        $params['course'] = $c->id;
        $group = '';
        if ((int)groups_get_course_groupmode($c) === SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups', \context_course::instance($c->id))) {
            $group = ' AND EXISTS (SELECT 1 FROM {groups_members} a JOIN {groups_members} b ON b.groupid=a.groupid JOIN {groups} gr ON gr.id=a.groupid WHERE a.userid=p.userid AND b.userid=:viewer AND gr.courseid=p.courseid)';
            $params['viewer'] = $USER->id;
        }
        $profiles = $DB->get_records_sql('SELECT p.* FROM {local_cetambi_game_profiles} p JOIN (' . $esql . ') en ON en.id=p.userid JOIN {user} u ON u.id=p.userid WHERE p.courseid=:course AND u.deleted=0 AND u.suspended=0' . $group, $params);
        if (!$profiles) {
            return [];
        }
        $byuser = [];
        foreach ($profiles as $p) {
            $byuser[$p->userid] = $p;
        }
        $scores = array_fill_keys(array_keys($byuser), 0);
        $ids = array_keys($game['items']);
        if ($ids) {
            [$insql, $inparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'cm');
            $inparams['course'] = $c->id;
            $records = $DB->get_recordset_sql('SELECT cc.id,cc.userid,cc.coursemoduleid,cc.completionstate,gi.gradepass,gg.finalgrade FROM {course_modules_completion} cc JOIN {course_modules} cm ON cm.id=cc.coursemoduleid JOIN {modules} mo ON mo.id=cm.module LEFT JOIN {grade_items} gi ON mo.name=\'quiz\' AND gi.courseid=cm.course AND gi.itemmodule=\'quiz\' AND gi.itemtype=\'mod\' AND gi.iteminstance=cm.instance AND gi.itemnumber=0 LEFT JOIN {grade_grades} gg ON gg.itemid=gi.id AND gg.userid=cc.userid WHERE cm.course=:course AND cm.id ' . $insql, $inparams);
            foreach ($records as $r) {
                if (!isset($scores[$r->userid])) {
                    continue;
                }
                $item = $game['items'][$r->coursemoduleid];
                if ($item['status'] === 'draft' || !in_array((int)$r->completionstate, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS], true)) {
                    continue;
                }
                if ($item['type'] === 'quiz' && (!($r->gradepass > 0) || $r->finalgrade === null || (float)$r->finalgrade + .00001 < (float)$r->gradepass)) {
                    continue;
                }
                $scores[$r->userid] += $item['xp'];
            }
            $records->close();
        }
        $rows = [];
        foreach ($byuser as $uid => $p) {
            $rows[] = [
                'nickname' => $p->nickname,
                'emote' => $p->emote,
                'color' => $p->color,
                'avatarconfig' => $p->avatarconfig ?? '',
                'xp' => $scores[$uid],
                'self' => (int)$uid === (int)$USER->id,
            ];
        }
        usort($rows, static fn($a, $b) => ($b['xp'] <=> $a['xp']) ?: strnatcasecmp($a['nickname'], $b['nickname']));
        $last = null;
        $position = 0;
        foreach ($rows as $i => &$row) {
            if ($last !== $row['xp']) {
                $position = $i + 1;
            }
            $last = $row['xp'];
            $row['position'] = $position;
            $row['rank'] = game_rewards::tier($c, $game['maximum'] ? (int)floor(100 * $row['xp'] / $game['maximum']) : 0)['name'];
        }
        unset($row);
        return $rows;
    }

    public static function render_ranking(\stdClass $c, array $g): string {
        $rows = self::ranking($c, $g);
        $out = '<section class="ld-ranking" id="ranking"><header><h2>Ranking da turma</h2><span>Apelidos e pontos reais</span></header>';
        if (!$rows) {
            return $out . '<p>Aguardando participantes.</p></section>';
        }
        $out .= '<ol>';
        $shown = array_slice($rows, 0, 10);
        foreach ($rows as $row) {
            if ($row['self'] && !in_array($row['nickname'], array_column($shown, 'nickname'), true)) {
                $shown[] = $row;
            }
        }
        foreach ($shown as $r) {
            $podium = $r['position'] <= 3 ? ' is-top-' . $r['position'] : '';
            $out .= '<li class="' . ($r['self'] ? 'is-you' : '') . $podium . '">'
                . '<span class="ld-rank-position">' . $r['position'] . '</span>'
                . self::avatar((object)$r)
                . '<span class="ld-rank-name"><strong>' . s($r['nickname']) . ($r['self'] ? ' <small>Você</small>' : '') . '</strong>'
                . '<small>' . s($r['rank']) . '</small></span>'
                . '<strong>' . $r['xp'] . ' <small>XP</small></strong></li>';
        }
        return $out . '</ol></section>';
    }
}
