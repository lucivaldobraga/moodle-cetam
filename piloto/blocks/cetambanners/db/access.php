<?php
defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'block/cetambanners:addinstance' => [
        'captype' => 'write', 'contextlevel' => CONTEXT_BLOCK, 'archetypes' => ['manager' => CAP_ALLOW],
    ],
    'block/cetambanners:myaddinstance' => [
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM, 'archetypes' => ['manager' => CAP_ALLOW],
    ],
];
