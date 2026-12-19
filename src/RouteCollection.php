<?php

declare(strict_types=1);

namespace CoffeeCode\Router;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

final class RouteCollection implements IteratorAggregate, Countable
{
    /**
     * @var Route[]
     */
    private array $routes = [];

    /**
     * Registra uma rota na coleção.
     */
    public function add(Route $route): void
    {
        $this->assertUniquePath($route);
        $this->assertUniqueName($route);

        $this->routes[] = $route;
    }

    public function hasMethod(string $method): bool
    {
        foreach ($this->routes as $route) {
            if ($route->method === $method) {
                return true;
            }
        }

        return false;
    }

    /**
     * Retorna uma rota pelo nome.
     */
    public function findByName(string $name): ?Route
    {
        foreach ($this->routes as $route) {
            if ($route->name === $name) {
                return $route;
            }
        }

        return null;
    }

    /**
     * Retorna as rotas de determinado método HTTP.
     *
     * @return iterable<Route>
     */
    public function findByMethod(string $method): iterable
    {
        foreach ($this->routes as $route) {
            if ($route->method === $method) {
                yield $route;
            }
        }
    }

    /** @return list<Route> */
    public function all(): array
    {
        return $this->routes;
    }

    /**
     * Retorna a quantidade de rotas.
     */
    public function count(): int
    {
        return count($this->routes);
    }

    /**
     * Verifica se a coleção está vazia.
     */
    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    /**
     * Verifica se a coleção não está vazia.
     */
    public function isNotEmpty(): bool
    {
        return !$this->isEmpty();
    }

    /**
     * Retorna todas as rotas registradas.
     *
     *  @return Traversable<Route>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->routes);
    }

    /**
     * Verifica duplicidade de método e caminho.
     */
    private function assertUniquePath(Route $newRoute): void
    {
        foreach ($this->routes as $route) {
            if (
                $route->method === $newRoute->method
                && $route->path === $newRoute->path
            ) {
                throw new \InvalidArgumentException(
                    sprintf(
                        'A rota "%s" já está registrada para o método %s.',
                        $newRoute->path,
                        $newRoute->method
                    )
                );
            }
        }
    }

    /**
     * Verifica duplicidade de nome.
     */
    private function assertUniqueName(Route $newRoute): void
    {
        $name = $newRoute->name;

        if ($name === null) {
            return;
        }

        if ($this->findByName($name) !== null) {
            throw new \InvalidArgumentException(
                sprintf(
                    'O nome de rota "%s" já está registrado.',
                    $name
                )
            );
        }
    }
}
