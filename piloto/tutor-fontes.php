<?php
defined('MOODLE_INTERNAL') || die();

function cetam_tutor_source_metadata(stored_file $file): array {
    return json_decode($file->get_source() ?? '', true) ?: [];
}

function cetam_tutor_extract_text(string $path, string $extension): string {
    if ($extension === 'pdf') {
        $header = file_get_contents($path, false, null, 0, 5);
        if ($header !== '%PDF-') {
            throw new RuntimeException('O arquivo não é um PDF válido.');
        }
        $process = proc_open(['/usr/bin/timeout', '15s', '/usr/bin/pdftotext', '-enc', 'UTF-8', '-l', '60', $path, '-'],
            [1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'a']], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('O extrator de PDF está indisponível.');
        }
        $text = stream_get_contents($pipes[1], 250001);
        fclose($pipes[1]);
        $status = proc_close($process);
        if ($status !== 0 || strlen($text) > 250000) {
            throw new RuntimeException('Não foi possível extrair o PDF. Use um PDF pesquisável de até 60 páginas ou um arquivo de texto menor.');
        }
    } else {
        $text = file_get_contents($path, false, null, 0, 250001);
        if (strlen($text) > 250000) {
            throw new RuntimeException('O texto excede o limite de 250 KB.');
        }
        if (in_array($extension, ['html', 'htm'], true)) {
            $text = html_to_text($text, 0);
        }
    }
    if (!preg_match('//u', $text) || trim($text) === '') {
        throw new RuntimeException('O arquivo não contém texto legível em UTF-8. PDFs escaneados precisam de OCR antes do envio.');
    }
    return trim($text);
}

function cetam_tutor_chunks(string $text): array {
    $text = preg_replace('/\s+/u', ' ', trim($text));
    if (!$text) {
        return [];
    }
    preg_match_all('/.{1,1200}(?:\s|$)|.{1,1200}/u', $text, $matches);
    return array_map('trim', $matches[0]);
}

function cetam_tutor_find_sources(stdClass $course, context_course $context, string $question, bool $includepages = true): array {
    global $DB;
    $tokenize = static function (string $text): array {
        $normalized = Normalizer::normalize(core_text::strtolower($text), Normalizer::FORM_D);
        $unaccented = preg_replace('/\p{M}+/u', '', $normalized);
        preg_match_all('/[\p{L}\p{N}]{3,}/u', $unaccented, $matches);
        $tokens = [];
        foreach ($matches[0] as $word) {
            // Match common Portuguese variations such as "sublinhado" and "sublinhar".
            $stem = preg_replace('/(?:amentos?|imentos?|acoes|acao|ados?|adas?|idos?|idas?|ando|endo|indo|ar|er|ir)$/u', '', $word);
            $word = core_text::strlen($stem) >= 4 ? $stem : $word;
            if (core_text::strlen($word) >= 5) {
                $word = preg_replace('/s$/u', '', $word);
            }
            if (core_text::strlen($word) >= 6) {
                $word = preg_replace('/[oae]$/u', '', $word);
            }
            $tokens[$word] = ($tokens[$word] ?? 0) + 1;
        }
        return $tokens;
    };
    $terms = array_diff_key($tokenize($question), $tokenize(
        'que qual quais como para com uma dos das sobre você são por onde posso pode explicar gostaria exemplo '
        . 'faz fazer pra colocar aplicar usar utilizar preciso quero poderia ajuda'
    ));
    if (!$terms) {
        return [];
    }
    $sources = [];
    $storage = get_file_storage();
    foreach ($storage->get_area_files($context->id, 'local_cetam', 'tutorfontes', 0, 'id', false) as $file) {
        $meta = cetam_tutor_source_metadata($file);
        if (empty($meta['active'])) {
            continue;
        }
        $text = $storage->get_file($context->id, 'local_cetam', 'tutortexto', 0, $file->get_filepath(), 'texto.txt');
        if ($text) {
            $sources[] = [$meta['title'], $text->get_content(), null];
        }
    }
    if ($includepages) {
        foreach (get_fast_modinfo($course)->get_instances_of('page') as $cm) {
            if ($cm->uservisible && has_capability('mod/page:view', context_module::instance($cm->id))) {
                $page = $DB->get_record('page', ['id' => $cm->instance], 'name, content', MUST_EXIST);
                $sources[] = [$page->name, html_to_text($page->content, 0), $cm->url];
            }
        }
    }
    $results = [];
    $frequencies = array_fill_keys(array_keys($terms), 0);
    $chunkcount = 0;
    $totallength = 0;
    $sourcechunks = [];
    foreach ($sources as $sourceid => [$title, $text, $url]) {
        $titlematches = array_intersect_key($terms, $tokenize($title));
        $sourcechunks[$sourceid] = cetam_tutor_chunks($text);
        foreach ($sourcechunks[$sourceid] as $index => $chunk) {
            $tokens = $tokenize($chunk);
            $length = array_sum($tokens);
            $chunkcount++;
            $totallength += $length;
            $bodymatches = array_intersect_key($tokens, $terms);
            if (!$bodymatches) {
                continue;
            }
            foreach ($bodymatches as $term => $count) {
                $frequencies[$term]++;
            }
            $coverage = count($titlematches + $bodymatches);
            $results[] = [
                'title' => $title, 'text' => $chunk, 'part' => $index + 1, 'url' => $url,
                'sourceid' => $sourceid, 'coverage' => $coverage,
                'length' => $length, 'matches' => $bodymatches, 'titlematches' => count($titlematches),
            ];
        }
    }
    if (!$results) {
        return [];
    }
    $averagelength = $totallength / max(1, $chunkcount);
    foreach ($results as &$result) {
        // BM25 gives repeated subject terms in lesson content more weight than a single mention in a header.
        $score = 0;
        foreach ($result['matches'] as $term => $count) {
            $idf = log(1 + ($chunkcount - $frequencies[$term] + .5) / ($frequencies[$term] + .5));
            $normalization = 1.2 * (.25 + .75 * $result['length'] / max(1, $averagelength));
            $score += $idf * $count * 2.2 / ($count + $normalization);
        }
        $score *= 1 + .15 * $result['titlematches'];
        if (preg_match('/ficha t[eé]cnica|diretor presidente|palavra do docente|sum[aá]rio|governador do estado/iu', $result['text'])) {
            $score *= .15;
        }
        $result['score'] = $score;
    }
    unset($result);
    usort($results, static fn($a, $b) => [$b['coverage'], $b['score']] <=> [$a['coverage'], $a['score']]);
    $bestcoverage = $results[0]['coverage'];
    $minimumscore = $results[0]['score'] * .75;
    $results = array_filter($results, static fn($r) => $r['coverage'] === $bestcoverage && $r['score'] >= $minimumscore);
    $selected = [];
    $seen = [];
    // Start with the strongest excerpt from up to three sources, then deepen those sources.
    foreach ($results as $index => $result) {
        if ($result['coverage'] < $bestcoverage || count($selected) === 3) {
            break;
        }
        if (!isset($seen[$result['sourceid']])) {
            $seen[$result['sourceid']] = true;
            $selected[] = $result;
            unset($results[$index]);
        }
    }
    foreach ($results as $result) {
        if ($result['coverage'] < $bestcoverage || count($selected) === 5) {
            break;
        }
        if (isset($seen[$result['sourceid']])) {
            $selected[] = $result;
        }
    }
    foreach ($selected as &$result) {
        $chunks = $sourcechunks[$result['sourceid']];
        $index = $result['part'] - 1;
        $before = $index > 0 ? core_text::substr($chunks[$index - 1], -350) . ' ' : '';
        $after = isset($chunks[$index + 1]) ? ' ' . core_text::substr($chunks[$index + 1], 0, 350) : '';
        $result['text'] = $before . $result['text'] . $after;
        unset($result['length'], $result['matches'], $result['titlematches']);
    }
    unset($result);
    return $selected;
}
