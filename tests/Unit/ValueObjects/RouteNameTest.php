<?php

declare(strict_types=1);

namespace Tests\Unit\ValueObjects;

use CoffeeCode\Router\ValueObjects\RouteName;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(RouteName::class)]
final class RouteNameTest extends TestCase
{
    /**
     * Verifica se uma instância de RouteName é criada corretamente.
     */
    public function testItCreatesRouteName(): void
    {
        $routeName = RouteName::from('admin.users.edit');

        self::assertSame('admin.users.edit', $routeName->value);
    }

    /**
     * Verifica se nomes que atendem ao formato permitido são aceitos.
     */
    #[TestWith(['a'], 'letra minúscula')]
    #[TestWith(['A'], 'letra maiúscula')]
    #[TestWith(['1'], 'dígito')]
    #[TestWith(['admin'], 'letras minúsculas')]
    #[TestWith(['ADMIN'], 'letras maiúsculas')]
    #[TestWith(['AdminUsers'], 'maiúsculas e minúsculas')]
    #[TestWith(['123456'], 'números')]
    #[TestWith(['admin123'], 'letras e números')]
    #[TestWith(['admin.users'], 'separador ponto')]
    #[TestWith(['admin_users'], 'separador sublinhado')]
    #[TestWith(['admin-users'], 'separador hífen')]
    #[TestWith(['admin.users_edit-list'], 'múltiplos separadores')]
    #[TestWith(['1admin'], 'inicia com número')]
    public function testItAcceptsValidNames(string $name): void
    {
        $routeName = RouteName::from($name);

        self::assertSame($name, $routeName->value);
    }

    /**
     * Verifica se nomes que não atendem ao formato permitido são rejeitados.
     */
    #[TestWith([''], 'texto vazio')]
    #[TestWith([' '], 'somente espaços em branco')]
    #[TestWith([' admin'], 'inicia com espaço em branco')]
    #[TestWith(['admin '], 'termina com espaço em branco')]
    #[TestWith(['.admin'], 'inicia com ponto')]
    #[TestWith(['_admin'], 'inicia com sublinhado')]
    #[TestWith(['-admin'], 'inicia com hífen')]
    #[TestWith(['admin users'], 'contém espaço em branco')]
    #[TestWith(["admin\tusers"], 'contém tabulação')]
    #[TestWith(["admin\nusers"], 'contém quebra de linha')]
    #[TestWith(["admin.users\n"], 'termina com quebra de linha')]
    #[TestWith(['admin/users'], 'contém barra')]
    #[TestWith(['admin\\users'], 'contém barra invertida')]
    #[TestWith(['admin@users'], 'contém arroba')]
    #[TestWith(['admin:users'], 'contém dois-pontos')]
    #[TestWith(['admin?users'], 'contém ponto de interrogação')]
    #[TestWith(['admin#users'], 'contém cerquilha')]
    #[TestWith(['usuário'], 'contém caractere acentuado')]
    #[TestWith(['admin.用户'], 'contém caractere Unicode')]
    #[TestWith(['admin.users🚀'], 'contém emoji')]
    #[TestWith(['...'], 'contém somente separadores')]
    #[TestWith(['admin..users'], 'pontos consecutivos')]
    #[TestWith(['admin__users'], 'sublinhados consecutivos')]
    #[TestWith(['admin--users'], 'hífens consecutivos')]
    #[TestWith(['admin._-users'], 'separadores mistos consecutivos')]
    public function testItRejectsInvalidNames(string $name): void
    {
        $this->expectException(InvalidArgumentException::class);

        RouteName::from($name);
    }

    /**
     * Verifica se nomes com o comprimento máximo permitido são aceitos.
     */
    public function testItAcceptsNameWithMaximumLength(): void
    {
        $name = 'a' . str_repeat('b', 127);

        $routeName = RouteName::from($name);

        self::assertSame($name, $routeName->value);
        self::assertSame(128, strlen($routeName->value));
    }

    /**
     * Verifica se nomes que excedem o comprimento máximo permitido são rejeitados.
     */
    public function testItRejectsNameExceedingMaximumLength(): void
    {
        $name = 'a' . str_repeat('b', 128);

        $this->expectException(InvalidArgumentException::class);

        RouteName::from($name);
    }

    /**
     * Verifica se dois objetos com o mesmo nome de rota são considerados iguais.
     */
    public function testItConsidersEqualNamesAsEqual(): void
    {
        $first = RouteName::from('admin.users');
        $second = RouteName::from('admin.users');

        self::assertTrue($first->equals($second));
    }

    /**
     * Verifica se dois objetos com nomes de rota diferentes são considerados distintos.
     */
    public function testItConsidersDifferentNamesAsDifferent(): void
    {
        $first = RouteName::from('admin.users');
        $second = RouteName::from('admin.roles');

        self::assertFalse($first->equals($second));
    }

    /**
     * Verifica se a comparação entre nomes de rota diferencia letras maiúsculas e minúsculas.
     */
    public function testItComparesNamesCaseSensitively(): void
    {
        $first = RouteName::from('admin.users');
        $second = RouteName::from('Admin.users');

        self::assertFalse($first->equals($second));
    }

    /**
     * Verifica se o objeto pode ser convertido para string com seu valor original.
     */
    public function testItConvertsToString(): void
    {
        $routeName = RouteName::from('admin.users');

        self::assertSame('admin.users', (string) $routeName);
    }
}
