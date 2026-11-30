<?php
defined('MOODLE_INTERNAL') || die();
$observers = [[
    'eventname' => '\\core\\event\\user_password_updated',
    'callback' => '\\local_cetambi\\tracking::password_used',
]];
