<?php

declare(strict_types=1);

namespace Tests\Unit\ValueObjects;

use CoffeeCode\Router\ValueObjects\RoutePath;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(RoutePath::class)]
final class RoutePathTest extends TestCase
{
    /**
     * Testa a criação de um caminho de rota.
     */
    public function testItCreatesRoutePath(): void
    {
        $routePath = RoutePath::from('/users');

        self::assertSame('/users', $routePath->value);
    }

    /**
     * Testa a aceitação de caminhos válidos.
     */
    #[TestWith([''], 'caminho vazio')]
    #[TestWith(['/'], 'caminho raiz')]
    #[TestWith(['/users'], 'caminho estático')]
    #[TestWith(['/users/create'], 'caminho com múltiplos segmentos')]
    #[TestWith(['/users/{id}'], 'parâmetro dinâmico')]
    #[TestWith(['/users/{id}/edit'], 'parâmetro dinâmico entre segmentos')]
    #[TestWith(['/users/{user_id}'], 'parâmetro com sublinhado')]
    #[TestWith(['/users/{id?}'], 'parâmetro opcional')]
    #[TestWith(['/users//edit'], 'barras consecutivas')]
    #[TestWith(['/users/'], 'barra no final')]
    #[TestWith(['/usuários'], 'caracteres Unicode')]
    #[TestWith(['/users?active=1'], 'query string')]
    #[TestWith(['/users#details'], 'fragmento')]
    public function testItAcceptsValidPaths(string $path): void
    {
        $routePath = RoutePath::from($path);

        self::assertSame($path, $routePath->value);
    }

    /**
     * Testa a rejeição de caminhos que contêm caracteres de controle.
     */
    #[TestWith(["\0"], 'caractere NUL')]
    #[TestWith(["\x01"], 'caractere de controle inicial')]
    #[TestWith(["\x1F"], 'caractere de controle final')]
    #[TestWith(["\x7F"], 'caractere DEL')]
    #[TestWith(["/users\tedit"], 'tabulação')]
    #[TestWith(["/users\nedit"], 'quebra de linha')]
    #[TestWith(["/users\redit"], 'retorno de carro')]
    #[TestWith(["/users/\0/edit"], 'NUL entre segmentos')]
    public function testItRejectsPathsWithControlCharacters(string $path): void
    {
        $this->expectException(InvalidArgumentException::class);

        RoutePath::from($path);
    }

    /**
     * Testa a comparação entre caminhos iguais.
     */
    public function testItConsidersEqualPathsAsEqual(): void
    {
        $first = RoutePath::from('/users');
        $second = RoutePath::from('/users');

        self::assertTrue($first->equals($second));
    }

    /**
     * Testa a comparação entre caminhos diferentes.
     */
    public function testItConsidersDifferentPathsAsDifferent(): void
    {
        $first = RoutePath::from('/users');
        $second = RoutePath::from('/users/create');

        self::assertFalse($first->equals($second));
    }

    /**
     * Testa a comparação de caminhos considerando maiúsculas e minúsculas.
     */
    public function testItComparesPathsCaseSensitively(): void
    {
        $first = RoutePath::from('/users');
        $second = RoutePath::from('/Users');

        self::assertFalse($first->equals($second));
    }

    /**
     * Testa a conversão do caminho para string.
     */
    public function testItConvertsToString(): void
    {
        $routePath = RoutePath::from('/users');

        self::assertSame('/users', (string) $routePath);
    }
}
