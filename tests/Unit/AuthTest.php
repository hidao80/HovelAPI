<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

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

    public function testReturnsUserNameForValidCredentials(): void
    {
        $_SERVER['PHP_AUTH_USER'] = 'test';
        $_SERVER['PHP_AUTH_PW'] = 'test';

        $this->assertSame('test', requireBasicAuth());
    }
}
