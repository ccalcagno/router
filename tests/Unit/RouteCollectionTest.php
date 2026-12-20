<?php

declare(strict_types=1);

namespace Tests\Unit;

use CoffeeCode\Router\Route;
use CoffeeCode\Router\RouteCollection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(RouteCollection::class)]
#[UsesClass(Route::class)]
final class RouteCollectionTest extends TestCase
{
    private function route(string $method, string $path, ?string $name = null): Route
    {
        return new Route($method, $path, $name, null, 'Controller', null);
    }

    public function testNasceVazia(): void
    {
        $routes = new RouteCollection();

        $this->assertTrue($routes->isEmpty());
        $this->assertFalse($routes->isNotEmpty());
        $this->assertSame(0, $routes->count());
        $this->assertSame([], $routes->all());
    }

    public function testAddRegistraERotaAparecemNaContagemENaIteracao(): void
    {
        $routes = new RouteCollection();
        $a = $this->route('GET', '/a');
        $b = $this->route('POST', '/b');

        $routes->add($a);
        $routes->add($b);

        $this->assertCount(2, $routes);
        $this->assertTrue($routes->isNotEmpty());
        $this->assertSame([$a, $b], $routes->all());
        $this->assertSame([$a, $b], iterator_to_array($routes));
    }

    public function testHasMethod(): void
    {
        $routes = new RouteCollection();
        $routes->add($this->route('GET', '/a'));

        $this->assertTrue($routes->hasMethod('GET'));
        $this->assertFalse($routes->hasMethod('POST'));
    }

    public function testFindByName(): void
    {
        $routes = new RouteCollection();
        $a = $this->route('GET', '/a', 'rota.a');
        $routes->add($a);

        $this->assertSame($a, $routes->findByName('rota.a'));
        $this->assertNull($routes->findByName('outra'));
    }

    public function testFindByMethodRetornaSoRotasDoMetodo(): void
    {
        $routes = new RouteCollection();
        $get = $this->route('GET', '/a');
        $routes->add($get);
        $routes->add($this->route('POST', '/b'));

        $this->assertSame([$get], iterator_to_array($routes->findByMethod('GET'), false));
        $this->assertSame([], iterator_to_array($routes->findByMethod('DELETE'), false));
    }

    public function testMesmoPathEmMetodosDiferentesEPermitido(): void
    {
        $routes = new RouteCollection();
        $routes->add($this->route('GET', '/a'));
        $routes->add($this->route('POST', '/a'));

        $this->assertCount(2, $routes);
    }

    public function testMesmoMetodoEPathLancaExcecao(): void
    {
        $routes = new RouteCollection();
        $routes->add($this->route('GET', '/a'));

        $this->expectException(\InvalidArgumentException::class);
        $routes->add($this->route('GET', '/a'));
    }

    public function testPathsEquivalentesComParametrosLancamExcecao(): void
    {
        $routes = new RouteCollection();
        $routes->add($this->route('GET', '/user/{id}'));

        $this->expectException(\InvalidArgumentException::class);
        $routes->add($this->route('GET', '/user/{name}'));
    }

    public function testNomeDuplicadoLancaExcecao(): void
    {
        $routes = new RouteCollection();
        $routes->add($this->route('GET', '/a', 'mesmo'));

        $this->expectException(\InvalidArgumentException::class);
        $routes->add($this->route('GET', '/b', 'mesmo'));
    }

    public function testRotasSemNomePodemSeRepetirSemConflito(): void
    {
        $routes = new RouteCollection();
        $routes->add($this->route('GET', '/a'));
        $routes->add($this->route('GET', '/b'));

        $this->assertCount(2, $routes);
    }
}
