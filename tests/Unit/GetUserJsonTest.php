<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for getUserJson() in app/api/v1/functions.php.
 */
final class GetUserJsonTest extends TestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function knownUserProvider(): array
    {
        return [
            'first id'  => [1, 'Chris'],
            'middle id' => [7, 'Morgan'],
            'last id'   => [12, 'Tracey'],
        ];
    }

    #[DataProvider('knownUserProvider')]
    public function testReturnsNameForKnownId(int $id, string $name): void
    {
        $this->assertJsonStringEqualsJsonString(
            json_encode(['id' => $id, 'name' => $name]),
            getUserJson($id)
        );
    }

    /**
     * @return array<string, array{int}>
     */
    public static function unknownIdProvider(): array
    {
        return [
            'zero'          => [0],
            'above maximum' => [13],
            'negative'      => [-1],
        ];
    }

    #[DataProvider('unknownIdProvider')]
    public function testReturnsUndefinedForUnknownId(int $id): void
    {
        $this->assertJsonStringEqualsJsonString(
            json_encode(['id' => $id, 'name' => 'Undefined']),
            getUserJson($id)
        );
    }

    public function testReturnsIdAsInteger(): void
    {
        $this->assertSame('{"id":3,"name":"Alex"}', getUserJson(3));
    }
}
