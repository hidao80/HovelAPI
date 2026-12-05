<?php

namespace Tests\Unit;

use AltoRouter;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Unit tests for app/framework/AltoRouter.php.
 */
final class AltoRouterTest extends TestCase
{
    private AltoRouter $router;

    protected function setUp(): void
    {
        $this->router = new AltoRouter();
    }

    public function testMatchesRouteWithIntegerParameter(): void
    {
        $target = static fn () => null;
        $this->router->map('GET', '/api/v1/users/[i:id]', $target, 'user');

        $match = $this->router->match('/api/v1/users/7', 'GET');

        $this->assertIsArray($match);
        $this->assertSame($target, $match['target']);
        $this->assertSame(['id' => '7'], $match['params']);
        $this->assertSame('user', $match['name']);
    }

    public function testDoesNotMatchNonIntegerParameter(): void
    {
        $this->router->map('GET', '/api/v1/users/[i:id]', 'target');

        $this->assertFalse($this->router->match('/api/v1/users/abc', 'GET'));
    }

    public function testDoesNotMatchDifferentMethod(): void
    {
        $this->router->map('GET', '/api/v1/users/[i:id]', 'target');

        $this->assertFalse($this->router->match('/api/v1/users/7', 'POST'));
    }

    public function testMatchesAnyOfPipeSeparatedMethods(): void
    {
        $this->router->map('GET|POST', '/items', 'target');

        $this->assertIsArray($this->router->match('/items', 'GET'));
        $this->assertIsArray($this->router->match('/items', 'POST'));
        $this->assertFalse($this->router->match('/items', 'DELETE'));
    }

    public function testIgnoresQueryString(): void
    {
        $this->router->map('GET', '/items', 'target');

        $this->assertIsArray($this->router->match('/items?page=2', 'GET'));
    }

    public function testGeneratesUrlForNamedRoute(): void
    {
        $this->router->map('GET', '/api/v1/users/[i:id]', 'target', 'user');

        $this->assertSame('/api/v1/users/5', $this->router->generate('user', ['id' => 5]));
    }

    public function testGenerateThrowsForUnknownRoute(): void
    {
        $this->expectException(RuntimeException::class);

        $this->router->generate('missing');
    }

    public function testMapThrowsForDuplicateRouteName(): void
    {
        $this->router->map('GET', '/a', 'target', 'dup');

        $this->expectException(RuntimeException::class);

        $this->router->map('GET', '/b', 'target', 'dup');
    }

    public function testBasePathIsStrippedOnMatchAndPrependedOnGenerate(): void
    {
        $this->router->setBasePath('/base');
        $this->router->map('GET', '/items/[i:id]', 'target', 'item');

        $this->assertIsArray($this->router->match('/base/items/1', 'GET'));
        $this->assertSame('/base/items/1', $this->router->generate('item', ['id' => 1]));
    }

    public function testCustomMatchType(): void
    {
        $this->router->addMatchTypes(['cId' => '[a-zA-Z]{2}[0-9](?:_[0-9]++)?']);
        $this->router->map('GET', '/codes/[cId:code]', 'target');

        $match = $this->router->match('/codes/AB1_2', 'GET');

        $this->assertIsArray($match);
        $this->assertSame(['code' => 'AB1_2'], $match['params']);
        $this->assertFalse($this->router->match('/codes/123', 'GET'));
    }

    public function testGetRoutesReturnsMappedRoutes(): void
    {
        $this->router->addRoutes([
            ['GET', '/a', 'targetA', 'a'],
            ['POST', '/b', 'targetB'],
        ]);

        $this->assertCount(2, $this->router->getRoutes());
    }
}
