<?php

/**
 * PHPUnit bootstrap.
 *
 * The framework files rely on global variables ($hashes, $lang), so they are
 * loaded here and the globals are re-exported explicitly.
 */

require_once __DIR__ . '/../vendor/autoload.php';

require_once __DIR__ . '/../app/framework/requires.php';
require_once __DIR__ . '/../app/api/v1/functions.php';

// requires.php is loaded inside this file's scope, so promote the globals.
$GLOBALS['hashes'] = $hashes;
$GLOBALS['lang'] = $lang;
