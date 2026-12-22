<?php
defined('MOODLE_INTERNAL') || die();
$observers = [[
 'eventname'=>'\\core\\event\\user_deleted','callback'=>'\\local_cetambi\\game_identity::user_deleted',
], [
 'eventname'=>'\\core\\event\\course_deleted','callback'=>'\\local_cetambi\\game_identity::course_deleted',
], [
 'eventname'=>'\\core\\event\\user_deleted','callback'=>'\\local_cetambi\\lesson_discussion::user_deleted',
], [
 'eventname'=>'\\core\\event\\course_deleted','callback'=>'\\local_cetambi\\lesson_discussion::course_deleted',
], [
 'eventname'=>'\\core\\event\\question_created','callback'=>'\\local_cetambi\\curation_observer::question',
], [
 'eventname'=>'\\core\\event\\question_updated','callback'=>'\\local_cetambi\\curation_observer::question',
], [
    'eventname'=>'\\core\\event\\course_module_updated',
    'callback'=>'\\local_cetambi\\curation_observer::changed',
], [
    'eventname' => '\\core\\event\\course_category_created',
    'callback' => '\\local_cetambi\\category_icons::changed',
], [
    'eventname' => '\\core\\event\\course_category_updated',
    'callback' => '\\local_cetambi\\category_icons::changed',
], [
    'eventname' => '\\core\\event\\course_category_deleted',
    'callback' => '\\local_cetambi\\category_icons::deleted',
], [
    'eventname' => '\\core\\event\\user_password_updated',
    'callback' => '\\local_cetambi\\tracking::password_used',
]];
