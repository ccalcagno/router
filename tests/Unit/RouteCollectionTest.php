<?php

declare(strict_types=1);

namespace Tests\Unit;

use CoffeeCode\Router\Route;
use CoffeeCode\Router\RouteCollection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(RouteCollection::class)]
final class RouteCollectionTest extends TestCase
{
    /**
     * Verifica se uma rota é adicionada corretamente à coleção.
     */
    public function testItAddsRoute(): void
    {
        $collection = new RouteCollection();
        $route = $this->createRoute();

        $collection->add($route);

        self::assertSame([$route], $collection->all());
    }

    /**
     * Verifica se rotas com o mesmo método e caminho são rejeitadas.
     */
    public function testItRejectsDuplicateMethodAndPath(): void
    {
        $collection = new RouteCollection();

        $collection->add($this->createRoute(name: 'users.index'));

        $this->expectException(\InvalidArgumentException::class);

        $collection->add($this->createRoute(name: 'users.show'));
    }

    /**
     * Verifica se o mesmo caminho pode ser registrado para métodos diferentes.
     */
    #[TestWith(['GET', 'POST'])]
    #[TestWith(['GET', 'PUT'])]
    #[TestWith(['POST', 'DELETE'])]
    public function testItAllowsSamePathWithDifferentMethods(
        string $firstMethod,
        string $secondMethod
    ): void {
        $collection = new RouteCollection();

        $first = $this->createRoute(
            method: $firstMethod,
            name: 'users.first'
        );

        $second = $this->createRoute(
            method: $secondMethod,
            name: 'users.second'
        );

        $collection->add($first);
        $collection->add($second);

        self::assertCount(2, $collection);
        self::assertSame([$first, $second], $collection->all());
    }

    /**
     * Verifica se nomes de rota duplicados são rejeitados.
     */
    public function testItRejectsDuplicateNames(): void
    {
        $collection = new RouteCollection();

        $collection->add($this->createRoute());

        $this->expectException(\InvalidArgumentException::class);

        $collection->add(
            $this->createRoute(
                path: '/users/create'
            )
        );
    }

    /**
     * Verifica se múltiplas rotas sem nome podem ser registradas.
     */
    public function testItAllowsMultipleRoutesWithoutNames(): void
    {
        $collection = new RouteCollection();

        $first = $this->createRoute(name: null);
        $second = $this->createRoute(
            path: '/users/create',
            name: null
        );

        $collection->add($first);
        $collection->add($second);

        self::assertCount(2, $collection);
    }

    /**
     * Verifica se uma rota é localizada pelo nome.
     */
    public function testItFindsRouteByName(): void
    {
        $collection = new RouteCollection();
        $route = $this->createRoute();

        $collection->add($route);

        self::assertSame(
            $route,
            $collection->findByName('users.index')
        );
    }

    /**
     * Verifica se retorna null quando o nome não é encontrado.
     */
    public function testItReturnsNullWhenNameIsNotFound(): void
    {
        $collection = new RouteCollection();

        $collection->add($this->createRoute());

        self::assertNull(
            $collection->findByName('users.create')
        );
    }

    /**
     * Verifica se identifica métodos HTTP registrados.
     */
    #[TestWith(['GET'])]
    #[TestWith(['POST'])]
    #[TestWith(['DELETE'])]
    public function testItChecksRegisteredMethod(string $method): void
    {
        $collection = new RouteCollection();

        $collection->add(
            $this->createRoute(method: $method)
        );

        self::assertTrue($collection->hasMethod($method));
    }

    /**
     * Verifica se retorna false para métodos HTTP não registrados.
     */
    public function testItReturnsFalseForUnregisteredMethod(): void
    {
        $collection = new RouteCollection();

        $collection->add($this->createRoute());

        self::assertFalse($collection->hasMethod('POST'));
    }

    /**
     * Verifica se retorna somente as rotas do método HTTP informado.
     */
    public function testItFindsRoutesByMethod(): void
    {
        $collection = new RouteCollection();

        $getRoute = $this->createRoute();
        $postRoute = $this->createRoute(
            path: '/users',
            method: 'POST',
            name: 'users.store'
        );
        $anotherGetRoute = $this->createRoute(
            path: '/users/create',
            name: 'users.create'
        );

        $collection->add($getRoute);
        $collection->add($postRoute);
        $collection->add($anotherGetRoute);

        self::assertSame(
            [$getRoute, $anotherGetRoute],
            iterator_to_array($collection->findByMethod('GET'), false)
        );
    }

    /**
     * Verifica se retorna um iterável vazio para métodos não registrados.
     */
    public function testItReturnsEmptyIterableForUnregisteredMethod(): void
    {
        $collection = new RouteCollection();

        $collection->add($this->createRoute());

        self::assertSame(
            [],
            iterator_to_array($collection->findByMethod('POST'), false)
        );
    }

    /**
     * Verifica se retorna todas as rotas na ordem de registro.
     */
    public function testItReturnsAllRoutes(): void
    {
        $collection = new RouteCollection();

        $first = $this->createRoute();
        $second = $this->createRoute(
            path: '/users/create',
            name: 'users.create'
        );

        $collection->add($first);
        $collection->add($second);

        self::assertSame([$first, $second], $collection->all());
    }

    /**
     * Verifica se a coleção inicia vazia.
     */
    public function testItStartsEmpty(): void
    {
        $collection = new RouteCollection();

        self::assertSame([], $collection->all());
        self::assertSame(0, $collection->count());
    }

    /**
     * Verifica se retorna a quantidade de rotas registradas.
     */
    public function testItCountsRoutes(): void
    {
        $collection = new RouteCollection();

        $collection->add($this->createRoute());
        $collection->add(
            $this->createRoute(
                path: '/users/create',
                name: 'users.create'
            )
        );

        self::assertSame(2, $collection->count());
        self::assertCount(2, $collection);
    }

    /**
     * Verifica se identifica uma coleção vazia.
     */
    public function testItChecksIfCollectionIsEmpty(): void
    {
        $collection = new RouteCollection();

        self::assertTrue($collection->isEmpty());
        self::assertFalse($collection->isNotEmpty());
    }

    /**
     * Verifica se identifica uma coleção que contém rotas.
     */
    public function testItChecksIfCollectionIsNotEmpty(): void
    {
        $collection = new RouteCollection();

        $collection->add($this->createRoute());

        self::assertFalse($collection->isEmpty());
        self::assertTrue($collection->isNotEmpty());
    }

    /**
     * Verifica se permite percorrer as rotas com foreach.
     */
    public function testItIteratesOverRoutes(): void
    {
        $collection = new RouteCollection();

        $first = $this->createRoute();
        $second = $this->createRoute(
            path: '/users/create',
            name: 'users.create'
        );

        $collection->add($first);
        $collection->add($second);

        $routes = [];

        foreach ($collection as $route) {
            $routes[] = $route;
        }

        self::assertSame([$first, $second], $routes);
    }

    /**
     * Cria uma rota para utilização nos testes.
     */
    private function createRoute(
        string $path = '/users',
        ?string $name = 'users.index',
        string $method = 'GET'
    ): Route {
        return new Route(
            method: $method,
            path: $path,
            name: $name,
            middlewares: [],
            handler: 'UserController',
            action: 'index',
            data: [],
        );
    }
}
