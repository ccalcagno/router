<?php

declare(strict_types=1);

namespace Tests\Unit;

use CoffeeCode\Router\Dispatch;
use CoffeeCode\Router\Route;
use CoffeeCode\Router\RouteCollection;
use CoffeeCode\Router\Router;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\BlockMiddleware;
use Tests\Fixtures\OkController;

#[CoversClass(Dispatch::class)]
#[UsesClass(Router::class)]
#[UsesClass(Route::class)]
#[UsesClass(RouteCollection::class)]
final class DispatchTest extends TestCase
{
    protected function setUp(): void
    {
        OkController::$received = null;
    }

    /** filter_input(INPUT_GET) não enxerga $_GET alterado no CLI, então fixamos o path por reflexão. */
    private function router(string $path, string $method = 'GET'): Router
    {
        $_SERVER['REQUEST_METHOD'] = $method;
        $router = new Router('http://site.test/');

        (new \ReflectionProperty(Dispatch::class, 'path'))->setValue($router, $path);

        return $router;
    }

    public function testParametrosDaUrlChegamNoHandlerEmGrupo(): void
    {
        $router = $this->router('/app/users/42/posts/7');
        $received = null;

        $router->group('app');
        $router->get('/users/{id}/posts/{pid}', function (array $data) use (&$received) {
            $received = $data;
        });

        $this->assertTrue($router->dispatch());
        $this->assertSame(['id' => '42', 'pid' => '7'], $received);
        $this->assertSame(['id' => '42', 'pid' => '7'], $router->data());
        $this->assertSame(['id' => '42', 'pid' => '7'], $router->current()->data);
    }

    public function testDataNaoVazaEntreRotas(): void
    {
        $router = $this->router('/b');
        $received = null;

        $router->get('/a/{x}', fn() => null);
        $router->get('/b', function (array $data) use (&$received) {
            $received = $data;
        });

        $router->dispatch();
        $this->assertSame([], $received);
    }

    public function testPrimeiraRotaQueCasaVence(): void
    {
        $router = $this->router('/u/1');
        $hit = null;

        $router->get('/u/{id}', function () use (&$hit) {
            $hit = 'primeira';
        });
        $router->get('/u/1', function () use (&$hit) {
            $hit = 'segunda';
        });

        $router->dispatch();
        $this->assertSame('primeira', $hit);
    }

    public function testNaoEncontradoRetorna404(): void
    {
        $router = $this->router('/nada');
        $router->get('/x', fn() => null);

        $this->assertFalse($router->dispatch());
        $this->assertSame(Dispatch::NOT_FOUND, $router->error());
    }

    public function testMetodoNaoPermitidoRetorna405(): void
    {
        $router = $this->router('/x', 'POST');
        $router->get('/x', fn() => null);

        $this->assertFalse($router->dispatch());
        $this->assertSame(Dispatch::METHOD_NOT_ALLOWED, $router->error());
    }

    public function testMetodoDesconhecidoRetorna501(): void
    {
        $router = $this->router('/x', 'HEAD');
        $router->get('/x', fn() => null);

        $this->assertFalse($router->dispatch());
        $this->assertSame(Dispatch::NOT_IMPLEMENTED, $router->error());
    }

    public function testErroEResetadoNoProximoDispatch(): void
    {
        $router = $this->router('/nada');
        $router->get('/x', fn() => null);
        $router->dispatch();

        (new \ReflectionProperty(Dispatch::class, 'path'))->setValue($router, '/x');

        $this->assertTrue($router->dispatch());
        $this->assertNull($router->error());
    }

    public function testMiddlewareQuePrecisaBloquearImpedeOHandler(): void
    {
        $router = $this->router('/x');
        $called = false;

        $router->get('/x', function () use (&$called) {
            $called = true;
        }, null, BlockMiddleware::class);

        $this->assertFalse($router->dispatch());
        $this->assertFalse($called);
    }

    public function testControllerValidoRecebeData(): void
    {
        $router = $this->router('/x/9');
        $router->namespace('Tests\Fixtures');
        $router->get('/x/{id}', 'OkController:index');

        $this->assertTrue($router->dispatch());
        $this->assertSame(['id' => '9'], OkController::$received);
    }

    public function testActionNulaMagicaOuPrivadaRetorna405(): void
    {
        foreach (['OkController', 'OkController:__destruct', 'OkController:secret', 'OkController:naoExiste'] as $handler) {
            $router = $this->router('/x');
            $router->namespace('Tests\Fixtures');
            $router->get('/x', $handler);

            $this->assertFalse($router->dispatch(), $handler);
            $this->assertSame(Dispatch::METHOD_NOT_ALLOWED, $router->error(), $handler);
        }
    }

    public function testPathLiteralNaoViraRegex(): void
    {
        $router = $this->router('/fileXjson');
        $router->get('/file.json', fn() => null);

        $this->assertFalse($router->dispatch());
        $this->assertSame(Dispatch::NOT_FOUND, $router->error());
    }

    public function testRotasEquivalentesSaoRejeitadas(): void
    {
        $router = $this->router('/');
        $router->get('/user/{id}', fn() => null);

        $this->expectException(\InvalidArgumentException::class);
        $router->get('/user/{name}', fn() => null);
    }

    public function testPathSemBarraEhNormalizado(): void
    {
        $router = $this->router('/users');
        $router->get('users', fn() => null);

        $this->assertTrue($router->dispatch());
    }

    public function testRouteGeraUrlCodificada(): void
    {
        $router = $this->router('/');
        $router->get('/u/{id}', fn() => null, 'user');

        $this->assertSame(
            'http://site.test/u/a%2Fb?q=1',
            $router->route('user', ['id' => 'a/b', 'q' => 1])
        );
        $this->assertNull($router->route('naoExiste'));
    }

    public function testRedirectRejeitaUrlExternaEStatusInvalido(): void
    {
        $router = $this->router('/');

        try {
            $router->redirect('https://evil.test/x');
            $this->fail('Deveria lançar exceção.');
        } catch (\InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(\InvalidArgumentException::class);
        $router->redirect('/x', null, 200);
    }

    public function testVarDumpDoRouterNaoQuebra(): void
    {
        $router = $this->router('/');
        $router->get('/x', fn() => null);

        ob_start();
        var_dump($router);
        $this->assertStringContainsString('routes', (string) ob_get_clean());
    }
}
