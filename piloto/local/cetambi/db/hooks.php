<?php
defined('MOODLE_INTERNAL') || die();
$callbacks = [[
    'hook' => \core\hook\after_config::class,
    'callback' => [\local_cetambi\auth_guard::class, 'check'],
], [
    'hook' => \core\hook\output\before_http_headers::class,
    'callback' => [\local_cetambi\hooks::class, 'course_layout'],
], [
    'hook' => \core\hook\output\after_standard_main_region_html_generation::class,
    'callback' => [\local_cetambi\course_navigation::class, 'render'],
], [
    'hook' => \core\hook\output\before_http_headers::class,
    'callback' => [\local_cetambi\certificate_verification::class, 'redirect_legacy'],
], [
    'hook' => \core\hook\email\before_email_to_user::class,
    'callback' => [\local_cetambi\signup_mail::class, 'confirmation'],
], [
    'hook' => \core\hook\output\before_http_headers::class,
    'callback' => [\local_cetambi\tracking::class, 'browser'],
], [
    'hook' => \core\hook\output\before_standard_head_html_generation::class,
    'callback' => [\local_cetambi\hooks::class, 'course_styles'],
], [
    'hook' => \core\hook\output\before_standard_top_of_body_html_generation::class,
    'callback' => [\local_cetambi\hooks::class, 'course_indicators'],
]];
