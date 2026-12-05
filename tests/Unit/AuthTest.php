<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Unit tests for requireBasicAuth() in app/framework/auth.php.
 *
 * Only the success path is tested here because the failure path calls exit().
 * The failure path is covered by tests/Feature/UserApiTest.php over HTTP.
 */
final class AuthTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $serverBackup;

    protected function setUp(): void
    {
        $this->serverBackup = $_SERVER;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->serverBackup;
    }

    public function testHashesAreLoadedAsGlobal(): void
    {
        $this->assertIsArray($GLOBALS['hashes']);
        $this->assertArrayHasKey('test', $GLOBALS['hashes']);
    }

    public function testAddsTestAccountWhenEnvIsUnset(): void
    {
        $hashes = addEnvAccount([], []);

        $this->assertTrue(password_verify('test', $hashes['test']));
    }

    public function testAddsAccountFromEnv(): void
    {
        $hash = password_hash('secret', PASSWORD_BCRYPT);

        $hashes = addEnvAccount([], ['HOVELAPI_AUTH_USER' => 'alice', 'HOVELAPI_AUTH_PASSWORD_HASH' => $hash]);

        $this->assertSame(['alice' => $hash], $hashes);
    }

    public function testAcceptsZeroAsUserName(): void
    {
        $hash = password_hash('secret', PASSWORD_BCRYPT);

        $hashes = addEnvAccount([], ['HOVELAPI_AUTH_USER' => '0', 'HOVELAPI_AUTH_PASSWORD_HASH' => $hash]);

        $this->assertSame(['0' => $hash], $hashes);
    }

    public function testNoDefaultAccountInProduction(): void
    {
        $hashes = ['bob' => password_hash('secret', PASSWORD_BCRYPT)];

        $this->assertSame($hashes, addEnvAccount($hashes, ['HOVELAPI_ENV' => 'production']));
    }

    /**
     * @return array<string, array{array<string, string>, array<string, string>}>
     */
    public static function invalidEnvProvider(): array
    {
        $hash = '$2y$10$tHA2iEds3ij/STXfWtWbPOE5YIkpMRJa7pJDWIwzCNY0lVALVnHQm';

        return [
            'no account in production' => [[], ['HOVELAPI_ENV' => 'production']],
            'only user'                => [[], ['HOVELAPI_AUTH_USER' => 'alice']],
            'only hash'                => [[], ['HOVELAPI_AUTH_PASSWORD_HASH' => $hash]],
            'plain text password'      => [[], ['HOVELAPI_AUTH_USER' => 'alice', 'HOVELAPI_AUTH_PASSWORD_HASH' => 'secret']],
            'expanded hash'            => [[], ['HOVELAPI_AUTH_USER' => 'alice', 'HOVELAPI_AUTH_PASSWORD_HASH' => 'tHA2iEds3ij']],
            'duplicate user'           => [['alice' => $hash], ['HOVELAPI_AUTH_USER' => 'alice', 'HOVELAPI_AUTH_PASSWORD_HASH' => $hash]],
        ];
    }

    /**
     * @param array<string, string> $hashes
     * @param array<string, string> $env
     */
    #[DataProvider('invalidEnvProvider')]
    public function testThrowsForInvalidEnv(array $hashes, array $env): void
    {
        $this->expectException(RuntimeException::class);

        addEnvAccount($hashes, $env);
    }

    public function testCliExitsNonZeroForInvalidEnv(): void
    {
        // Only one of the two variables is set, so the configuration is invalid.
        $env = array_merge(getenv(), ['HOVELAPI_AUTH_USER' => 'alice']);
        unset($env['HOVELAPI_AUTH_PASSWORD_HASH']);
        $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $command = [PHP_BINARY, dirname(__DIR__, 2) . '/app/framework/auth.php'];

        $process = proc_open($command, [1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']], $pipes, null, $env);
        if (!is_resource($process)) {
            throw new RuntimeException('Failed to start PHP.');
        }

        $this->assertSame(1, proc_close($process));
    }

    public function testReturnsUserNameForValidCredentials(): void
    {
        $_SERVER['PHP_AUTH_USER'] = 'test';
        $_SERVER['PHP_AUTH_PW'] = 'test';

        $this->assertSame('test', requireBasicAuth());
    }
}
