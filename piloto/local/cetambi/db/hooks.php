<?php
defined('MOODLE_INTERNAL') || die();
$callbacks = [[
    'hook' => \core\hook\output\before_http_headers::class,
    'callback' => [\local_cetambi\tracking::class, 'browser'],
], [
    'hook' => \core\hook\output\before_standard_head_html_generation::class,
    'callback' => [\local_cetambi\hooks::class, 'course_styles'],
], [
    'hook' => \core\hook\output\before_standard_top_of_body_html_generation::class,
    'callback' => [\local_cetambi\hooks::class, 'course_indicators'],
]];
