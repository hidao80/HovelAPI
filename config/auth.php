<?php

// Pre-generated array of per-user password hashes.
// e.g.) php -r 'echo password_hash("test", PASSWORD_BCRYPT), PHP_EOL;'
/** @var array<string, string> $hashes User name => bcrypt password hash */
$hashes = [
    // 'user_name' => 'hashed_password',
];

// Default account, taken from environment variables (falls back to test:test when unset).
// e.g.) HOVELAPI_AUTH_USER=alice HOVELAPI_AUTH_PASSWORD_HASH='$2y$10$...'
$hashes[getenv('HOVELAPI_AUTH_USER') ?: 'test']
    = getenv('HOVELAPI_AUTH_PASSWORD_HASH') ?: '$2y$10$tHA2iEds3ij/STXfWtWbPOE5YIkpMRJa7pJDWIwzCNY0lVALVnHQm';
