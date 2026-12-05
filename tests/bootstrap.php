<?php

/**
 * PHPUnit bootstrap.
 *
 * The framework files rely on global variables ($hashes, $lang), so they are
 * loaded here and the globals are re-exported explicitly.
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Tests always use the test:test account, whatever the environment provides
// (e.g. a .env file passed to the container by docker compose).
const TEST_AUTH_ENV = [
    'HOVELAPI_AUTH_USER' => 'test',
    'HOVELAPI_AUTH_PASSWORD_HASH' => '$2y$10$tHA2iEds3ij/STXfWtWbPOE5YIkpMRJa7pJDWIwzCNY0lVALVnHQm',
];
foreach (TEST_AUTH_ENV as $name => $value) {
    putenv("{$name}={$value}");
}

require_once __DIR__ . '/../app/framework/requires.php';
require_once __DIR__ . '/../app/api/v1/functions.php';

// requires.php is loaded inside this file's scope, so promote the globals.
$GLOBALS['hashes'] = $hashes;
$GLOBALS['lang'] = $lang;
