<?php
unset($CFG);
global $CFG;
$CFG = new stdClass();
$CFG->dbtype = 'pgsql';
$CFG->dblibrary = 'native';
$CFG->dbhost = 'banco';
$CFG->dbname = 'moodle';
$CFG->dbuser = 'moodle';
$CFG->dbpass = getenv('MOODLE_DB_PASSWORD');
if (!$CFG->dbpass) {
    throw new RuntimeException('A credencial do banco não foi definida no ambiente.');
}
$CFG->prefix = 'mdl_';
$CFG->dboptions = ['dbpersist' => false, 'dbport' => 5432, 'dbsocket' => ''];
$CFG->wwwroot = 'https://' . (getenv('MOODLE_DOMAIN') ?: 'moodleead.com.br');
$CFG->sslproxy = true;
$CFG->dataroot = '/var/www/moodledata';
$CFG->admin = 'admin';
$CFG->directorypermissions = 02770;
$CFG->debug = 0;
$CFG->debugdisplay = 0;
$CFG->cookiesecure = true;
$CFG->cookiehttponly = true;
require_once __DIR__ . '/lib/setup.php';
