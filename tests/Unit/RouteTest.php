<?php

declare(strict_types=1);

namespace Tests\Unit;

use CoffeeCode\Router\Route;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Route::class)]
final class RouteTest extends TestCase
{
    private function make(
        string $path = '/x',
        string $method = 'GET',
        ?string $name = null,
        array|string|null $middlewares = null,
        callable|string $handler = 'Controller',
        ?string $action = null,
    ): Route {
        return new Route($method, $path, $name, $middlewares, $handler, $action);
    }

    /** @return iterable<string, array{string, string}> */
    public static function metodosValidos(): iterable
    {
        yield 'minúsculo' => ['get', 'GET'];
        yield 'com espaços' => [' post ', 'POST'];
        yield 'já normalizado' => ['DELETE', 'DELETE'];
    }

    #[DataProvider('metodosValidos')]
    public function testNormalizaOMetodoHttp(string $entrada, string $esperado): void
    {
        $this->assertSame($esperado, $this->make(method: $entrada)->method);
    }

    public function testMetodoInvalidoLancaExcecao(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->make(method: 'HEAD');
    }

    public function testPathVazioEPermitidoParaARaiz(): void
    {
        $this->assertSame('', $this->make(path: '')->path);
    }

    public function testPathSemBarraInicialLancaExcecao(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->make(path: 'users');
    }

    public function testPathComCaractereDeControleLancaExcecao(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->make(path: "/x\n");
    }

    /** @return iterable<string, array{string}> */
    public static function nomesInvalidos(): iterable
    {
        yield 'vazio' => [''];
        yield 'com espaço' => ['a b'];
        yield 'começa com símbolo' => ['-x'];
        yield 'símbolos seguidos' => ['a..b'];
        yield 'maior que 128' => [str_repeat('a', 129)];
    }

    #[DataProvider('nomesInvalidos')]
    public function testNomeInvalidoLancaExcecao(string $nome): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->make(name: $nome);
    }

    /** @return iterable<string, array{string}> */
    public static function nomesValidos(): iterable
    {
        yield 'simples' => ['users'];
        yield 'com ponto' => ['users.show'];
        yield 'com underline' => ['user_list'];
        yield 'com hífen' => ['user-list'];
    }

    #[DataProvider('nomesValidos')]
    public function testNomeValidoEAceito(string $nome): void
    {
        $this->assertSame($nome, $this->make(name: $nome)->name);
    }

    public function testNomeEOpcional(): void
    {
        $this->assertNull($this->make()->name);
    }

    public function testMiddlewareEmStringViraArray(): void
    {
        $this->assertSame(['A'], $this->make(middlewares: 'A')->middlewares);
    }

    public function testSemMiddlewareViraArrayVazio(): void
    {
        $this->assertSame([], $this->make()->middlewares);
    }

    /** @return iterable<string, array{array<int, mixed>}> */
    public static function middlewaresInvalidos(): iterable
    {
        yield 'string vazia' => [['']];
        yield 'não é string' => [[123]];
    }

    #[DataProvider('middlewaresInvalidos')]
    public function testMiddlewareInvalidoLancaExcecao(array $middlewares): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->make(middlewares: $middlewares);
    }

    public function testPatternEscapaOTextoLiteral(): void
    {
        $this->assertSame('/file\.json', $this->make(path: '/file.json')->pattern);
    }

    public function testPatternSubstituiParametrosPorGruposDeCaptura(): void
    {
        $route = $this->make(path: '/u/{id}/p/{ pid }');

        $this->assertSame('/u/([^/]+)/p/([^/]+)', $route->pattern);
        $this->assertSame(['id', 'pid'], $route->params);
    }

    public function testRotaSemParametrosTemParamsVazio(): void
    {
        $this->assertSame([], $this->make(path: '/x')->params);
    }

    public function testHandlerStringEMantidaEClosureEPreservada(): void
    {
        $this->assertSame('Controller', $this->make()->handler);
        $this->assertInstanceOf(\Closure::class, $this->make(handler: fn() => null)->handler);
    }

    public function testToArrayExpoeOsDadosDaRota(): void
    {
        $route = $this->make('/x', 'POST', 'nome', 'Mid', 'Controller', 'index');

        $this->assertSame(
            [
                'route' => '/x',
                'name' => 'nome',
                'method' => 'POST',
                'middlewares' => ['Mid'],
                'handler' => 'Controller',
                'action' => 'index',
            ],
            $route->toArray()
        );
    }
}
