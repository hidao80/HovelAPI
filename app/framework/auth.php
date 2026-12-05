<?php

require_once __DIR__ . '/../../config/auth.php';

/**
 * Add the default account given by environment variables to the account list.
 *
 * Uses HOVELAPI_AUTH_USER and HOVELAPI_AUTH_PASSWORD_HASH.
 * When neither is set, the test:test account is used,
 * except in production (HOVELAPI_ENV=production) where no default account is added.
 *
 * @param array<string, string> $hashes Accounts from config/auth.php (user name => bcrypt hash)
 * @param array<string, string> $env    Environment variables, as returned by getenv()
 *
 * @return array<string, string> Accounts including the default account
 *
 * @throws RuntimeException When the environment variables are invalid
 */
function addEnvAccount(array $hashes, array $env): array
{
    $user = $env['HOVELAPI_AUTH_USER'] ?? '';
    $hash = $env['HOVELAPI_AUTH_PASSWORD_HASH'] ?? '';

    if ($user === '' && $hash === '') {
        // Never fall back to the well-known test:test account in production
        if (($env['HOVELAPI_ENV'] ?? '') === 'production') {
            if ($hashes === []) {
                throw new RuntimeException('No account is configured. Set HOVELAPI_AUTH_USER and HOVELAPI_AUTH_PASSWORD_HASH.');
            }
            return $hashes;
        }
        $user = 'test';
        $hash = '$2y$10$tHA2iEds3ij/STXfWtWbPOE5YIkpMRJa7pJDWIwzCNY0lVALVnHQm';
    } elseif ($user === '' || $hash === '') {
        // Setting only one of them would silently combine it with the default account
        throw new RuntimeException('Set both HOVELAPI_AUTH_USER and HOVELAPI_AUTH_PASSWORD_HASH.');
    }

    if (password_get_info($hash)['algo'] !== PASSWORD_BCRYPT) {
        throw new RuntimeException('HOVELAPI_AUTH_PASSWORD_HASH is not a valid bcrypt hash.');
    }

    if (isset($hashes[$user])) {
        throw new RuntimeException("The user '{$user}' is already defined in config/auth.php.");
    }

    $hashes[$user] = $hash;

    return $hashes;
}

try {
    $hashes = addEnvAccount($hashes ?? [], getenv());
} catch (RuntimeException $e) {
    // Fail closed: log the reason and refuse every request without exposing details
    error_log($e->getMessage());
    if (PHP_SAPI === 'cli') {
        // Exit non-zero so that CLI runs such as PHPUnit do not pass silently
        fwrite(STDERR, 'Server configuration error.' . PHP_EOL);
        exit(1);
    }
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Server configuration error.');
}

/**
 * Function to use at the top of a page that requires Basic authentication.
 * 
 * Send header and exit on first time or failure.
 *
 * @return string Logged-in user name
 */
function requireBasicAuth(): string
{
    global $hashes;

    if (!isset($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) 
        || !password_verify(
            $_SERVER['PHP_AUTH_PW'],
            isset($hashes[$_SERVER['PHP_AUTH_USER']])
                ? $hashes[$_SERVER['PHP_AUTH_USER']]
                // Valid bcrypt hash so that unknown user names take as long as known ones
                : '$2y$10$mehR93HYBtD4zebjQV21TOqDWgK0djDipbYKcQANc5RNBW0yatUfi'
        )
    ) {
        // First time or when authentication fails
        header('WWW-Authenticate: Basic realm="Enter username and password."');
        header('Content-Type: text/plain; charset=utf-8');
        exit(__('You must be logged in to view this page'));
    }

    // 認証が成功したときはユーザ名を返す
    return $_SERVER['PHP_AUTH_USER'];
}
