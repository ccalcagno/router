<?php

declare(strict_types=1);

namespace Tests\Unit;

use CoffeeCode\Router\Dispatch;
use CoffeeCode\Router\Route;
use CoffeeCode\Router\RouteCollection;
use CoffeeCode\Router\Router;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Router::class)]
#[UsesClass(Dispatch::class)]
#[UsesClass(Route::class)]
#[UsesClass(RouteCollection::class)]
final class RouterTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function verbos(): iterable
    {
        yield 'get' => ['get', 'GET'];
        yield 'post' => ['post', 'POST'];
        yield 'put' => ['put', 'PUT'];
        yield 'patch' => ['patch', 'PATCH'];
        yield 'delete' => ['delete', 'DELETE'];
    }

    #[DataProvider('verbos')]
    public function testCadaVerboRegistraARotaComOMetodoHttpCorreto(string $verbo, string $metodo): void
    {
        $_SERVER['REQUEST_METHOD'] = $metodo;
        $router = new Router('http://site.test');
        $hit = false;

        (new \ReflectionProperty(Dispatch::class, 'path'))->setValue($router, '/x');

        $router->$verbo('/x', function () use (&$hit) {
            $hit = true;
        }, 'rota');

        $this->assertTrue($router->dispatch());
        $this->assertTrue($hit);
        $this->assertSame($metodo, $router->current()->method);
        $this->assertSame('rota', $router->current()->name);
    }

    #[DataProvider('verbos')]
    public function testVerboNaoRespondeParaOutroMetodo(string $verbo, string $metodo): void
    {
        $outro = $metodo === 'GET' ? 'POST' : 'GET';
        $_SERVER['REQUEST_METHOD'] = $outro;
        $router = new Router('http://site.test');

        (new \ReflectionProperty(Dispatch::class, 'path'))->setValue($router, '/x');
        $router->$verbo('/x', fn() => null);

        $this->assertFalse($router->dispatch());
        $this->assertSame(Dispatch::METHOD_NOT_ALLOWED, $router->error());
    }
}
