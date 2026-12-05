<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Feature tests that call the API through PHP's built-in web server.
 */
final class UserApiTest extends TestCase
{
    private const HOST = '127.0.0.1';

    /** @var resource|null */
    private static $server = null;

    private static int $port = 0;

    public static function setUpBeforeClass(): void
    {
        // Pass the test credentials set in tests/bootstrap.php to the server.
        [self::$server, self::$port] = self::startServer(array_merge(getenv(), \TEST_AUTH_ENV));
    }

    public static function tearDownAfterClass(): void
    {
        self::stopServer(self::$server);
        self::$server = null;
    }

    public function testReturnsUserJsonWithValidCredentials(): void
    {
        $response = $this->get('/api/v1/users/7', ['Authorization: Basic ' . base64_encode('test:test')]);

        $this->assertSame(200, $response['status']);
        $this->assertSame('{"id":7,"name":"Morgan"}', $response['body']);
    }

    public function testReturnsUndefinedForUnknownUserId(): void
    {
        $response = $this->get('/api/v1/users/999', ['Authorization: Basic ' . base64_encode('test:test')]);

        $this->assertSame(200, $response['status']);
        $this->assertSame('{"id":999,"name":"Undefined"}', $response['body']);
    }

    public function testReturnsNotFoundForNonNumericUserId(): void
    {
        $response = $this->get('/api/v1/users/abc', ['Authorization: Basic ' . base64_encode('test:test')]);

        $this->assertSame(404, $response['status']);
        $this->assertSame('', $response['body']);
    }

    public function testReturnsNotFoundForUnknownRoute(): void
    {
        $response = $this->get('/api/v1/unknown', ['Authorization: Basic ' . base64_encode('test:test')]);

        $this->assertSame(404, $response['status']);
        $this->assertSame('', $response['body']);
    }

    public function testRejectsRequestWithoutCredentials(): void
    {
        $response = $this->get('/api/v1/users/7');

        $this->assertSame(401, $response['status']);
        $this->assertStringContainsString('WWW-Authenticate: Basic', $response['headers']);
        $this->assertStringContainsString('Content-Type: text/plain', $response['headers']);
        $this->assertSame('You must be logged in to view this page.', $response['body']);
    }

    public function testRejectsRequestWithWrongPassword(): void
    {
        $response = $this->get('/api/v1/users/7', ['Authorization: Basic ' . base64_encode('test:wrong')]);

        $this->assertSame(401, $response['status']);
        $this->assertSame('You must be logged in to view this page.', $response['body']);
    }

    public function testRejectsRequestWithUnknownUser(): void
    {
        $response = $this->get('/api/v1/users/7', ['Authorization: Basic ' . base64_encode('nobody:test')]);

        $this->assertSame(401, $response['status']);
        $this->assertSame('You must be logged in to view this page.', $response['body']);
    }

    public function testReturnsJapaneseMessageForJapaneseAcceptLanguage(): void
    {
        $response = $this->get('/api/v1/users/7', ['Accept-Language: ja,en;q=0.8']);

        $this->assertSame(401, $response['status']);
        $this->assertSame('このページを見るにはログインが必要です。', $response['body']);
    }

    public function testUsesPrimaryLanguageOfRegionalTag(): void
    {
        $response = $this->get('/api/v1/users/7', ['Accept-Language: ja-JP']);

        $this->assertSame(401, $response['status']);
        $this->assertSame('このページを見るにはログインが必要です。', $response['body']);
    }

    public function testUnregisteredLanguageFallsBackToEnglish(): void
    {
        $response = $this->get('/api/v1/users/7', ['Accept-Language: fr-FR,ja;q=0.8']);

        $this->assertSame(401, $response['status']);
        $this->assertSame('You must be logged in to view this page.', $response['body']);
    }

    public function testRefusesEveryRequestWhenAuthEnvIsInvalid(): void
    {
        // Only one of the two variables is set, so the configuration is invalid.
        $env = array_merge(getenv(), ['HOVELAPI_AUTH_USER' => 'alice']);
        unset($env['HOVELAPI_AUTH_PASSWORD_HASH']);
        [$server, $port] = self::startServer($env);

        try {
            $response = $this->get('/api/v1/users/7', ['Authorization: Basic ' . base64_encode('test:test')], $port);
        } finally {
            self::stopServer($server);
        }

        $this->assertSame(500, $response['status']);
        $this->assertSame('Server configuration error.', $response['body']);
    }

    /**
     * Start PHP's built-in web server serving public/.
     *
     * @param array<string, string> $env Environment variables for the server
     *
     * @return array{resource, int} Server process and port
     */
    private static function startServer(array $env): array
    {
        $port = self::findFreePort();

        $command = [
            PHP_BINARY,
            '-S', self::HOST . ':' . $port,
            '-t', dirname(__DIR__, 2) . '/public',
        ];
        $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $descriptors = [0 => ['pipe', 'r'], 1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']];

        $process = proc_open($command, $descriptors, $pipes, null, $env);
        if (!is_resource($process)) {
            throw new RuntimeException('Failed to start the built-in web server.');
        }

        // Wait until the server accepts connections.
        $deadline = microtime(true) + 10;
        while (microtime(true) < $deadline) {
            $socket = @fsockopen(self::HOST, $port, $errno, $errstr, 0.1);
            if ($socket !== false) {
                fclose($socket);
                return [$process, $port];
            }
            usleep(100_000);
        }

        self::stopServer($process);
        throw new RuntimeException('The built-in web server did not start in time.');
    }

    /**
     * Stop a server started by startServer().
     *
     * @param resource|null $server Server process
     */
    private static function stopServer($server): void
    {
        if (is_resource($server)) {
            proc_terminate($server);
            proc_close($server);
        }
    }

    /**
     * Send a GET request to the built-in server.
     *
     * @param string   $path    Request path
     * @param string[] $headers Request headers
     * @param int|null $port    Server port (defaults to the shared server)
     *
     * @return array{status: int, headers: string, body: string}
     */
    private function get(string $path, array $headers = [], ?int $port = null): array
    {
        $curl = curl_init('http://' . self::HOST . ':' . ($port ?? self::$port) . $path);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 10,
        ]);
        $raw = curl_exec($curl);
        $this->assertIsString($raw, curl_error($curl));

        $headerSize = curl_getinfo($curl, CURLINFO_HEADER_SIZE);

        return [
            'status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE),
            'headers' => substr($raw, 0, $headerSize),
            'body' => substr($raw, $headerSize),
        ];
    }

    private static function findFreePort(): int
    {
        $socket = stream_socket_server('tcp://' . self::HOST . ':0', $errno, $errstr);
        if ($socket === false) {
            throw new RuntimeException("Failed to find a free port: $errstr");
        }
        $name = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr((string) $name, strrpos((string) $name, ':') + 1);
    }
}
