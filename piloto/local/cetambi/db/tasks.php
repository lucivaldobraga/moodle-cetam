<?php
defined('MOODLE_INTERNAL') || die();
$tasks = [[
    'classname' => '\\local_cetambi\\task\\cleanup', 'blocking' => 0,
    'minute' => 'R', 'hour' => '3', 'day' => '*', 'month' => '*', 'dayofweek' => '*',
], [
    'classname' => '\\local_cetambi\\task\\sync_certificates', 'blocking' => 0,
    'minute' => '*/10', 'hour' => '*', 'day' => '*', 'month' => '*', 'dayofweek' => '*',
]];
