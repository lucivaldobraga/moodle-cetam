<?php
defined('MOODLE_INTERNAL') || die();
$capabilities = [
    'local/cetambi:managetickets' => [
        'captype' => 'write', 'contextlevel' => CONTEXT_SYSTEM, 'riskbitmask' => RISK_PERSONAL,
        'archetypes' => ['manager' => CAP_ALLOW],
    ],
    'local/cetambi:site' => [
        'captype' => 'read', 'contextlevel' => CONTEXT_SYSTEM, 'riskbitmask' => RISK_PERSONAL,
        'archetypes' => ['manager' => CAP_ALLOW],
    ],
    'local/cetambi:view' => [
        'captype' => 'read', 'contextlevel' => CONTEXT_COURSE, 'riskbitmask' => RISK_PERSONAL,
        'archetypes' => ['manager' => CAP_ALLOW, 'editingteacher' => CAP_ALLOW, 'teacher' => CAP_ALLOW],
    ],
    'local/cetambi:export' => [
        'captype' => 'read', 'contextlevel' => CONTEXT_COURSE, 'riskbitmask' => RISK_PERSONAL,
        'archetypes' => ['manager' => CAP_ALLOW, 'editingteacher' => CAP_ALLOW, 'teacher' => CAP_ALLOW],
    ],
];
