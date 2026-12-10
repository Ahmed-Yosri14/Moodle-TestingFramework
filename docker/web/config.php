<?php
// Moodle configuration for the Docker environments.
// Every value comes from the container environment (set in docker/compose.yaml from
// docker/env/*.env), so this file holds no secrets and is identical for every environment.

unset($CFG);
global $CFG;
$CFG = new stdClass();

/**
 * Read a required environment variable, failing loudly if it is missing.
 */
function moodle_docker_env(string $name): string {
    $value = getenv($name);
    if ($value === false || $value === '') {
        throw new RuntimeException("Required environment variable {$name} is not set");
    }
    return $value;
}

$CFG->dbtype    = 'pgsql';
$CFG->dblibrary = 'native';
$CFG->dbhost    = moodle_docker_env('MOODLE_DB_HOST');
$CFG->dbname    = moodle_docker_env('MOODLE_DB_NAME');
$CFG->dbuser    = moodle_docker_env('MOODLE_DB_USER');
$CFG->dbpass    = moodle_docker_env('MOODLE_DB_PASSWORD');
$CFG->prefix    = 'mdl_';
$CFG->dboptions = [
    'dbpersist' => false,
    'dbsocket'  => false,
    'dbport'    => 5432,
];

$CFG->wwwroot  = moodle_docker_env('MOODLE_WWWROOT');
$CFG->dataroot = '/var/www/moodledata';
$CFG->admin    = 'admin';
$CFG->directorypermissions = 02777;

// The image's Apache config already has "FallbackResource /r.php", so the router is configured.
$CFG->routerconfigured = true;

// Do not allow executable paths to be changed through the admin UI.
$CFG->preventexecpath = true;

// All outgoing mail goes to Mailpit (captured, never delivered).
$CFG->smtphosts = moodle_docker_env('MOODLE_SMTP_HOST');

require_once(__DIR__ . '/lib/setup.php');
