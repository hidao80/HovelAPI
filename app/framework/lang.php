<?php

/**
 * Simplified gettext
 */

// Supported languages and their dictionary files (allowlist)
const LANG_FILES = [
    'en' => 'en_US.php',
    'ja' => 'ja_JP.php',
];

// Obtaining the browser's display language (unsupported languages fall back to English)
$lang = preg_match('/^\s*([a-z]+)/i', $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', $m) ? strtolower($m[1]) : 'en';
if (!isset(LANG_FILES[$lang])) {
    $lang = 'en';
}

/**
 * Multilingual translator
 *
 * @param string $keyword index
 * 
 * @return string
 */
function __(string $keyword): string
{
    global $lang;

    $code = isset(LANG_FILES[$lang]) ? $lang : 'en';

    // Loading Dictionaries (cached per language)
    static $messages = [];
    $messages[$code] ??= include __DIR__ . '/../lang/' . LANG_FILES[$code];

    // Keywords missing from the dictionary are returned as written in the source code
    return $messages[$code][$keyword] ?? $keyword;
}
