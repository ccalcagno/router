<?php

declare(strict_types=1);

namespace CoffeeCode\Router;

use Closure;

final class Route
{
    public readonly string $method;
    public readonly string $path;
    public readonly ?string $name;
    public readonly array|string|null $middlewares;
    public readonly Closure|string $handler;
    public readonly Closure|string $action;
    public readonly array $data;
    public readonly string $pattern;

    public function __construct(
        string $method,
        string $path,
        ?string $name,
        array|string|null $middlewares,
        callable|string $handler,
        callable|string $action,
        array $data,
    ) {
        $this->method = $method;
        $this->path = $path;
        $this->name = $name;
        $this->middlewares = $middlewares;
        $this->handler = is_string($handler) ? $handler : Closure::fromCallable($handler);
        $this->action = is_string($action) ? $action : Closure::fromCallable($action);
        $this->data = $data;
        $this->pattern = preg_replace('~{([^}]*)}~', "([^/]+)", $path);
    }

    /** Formato array usado por Dispatch::current(). */
    public function toArray(array $data = []): array
    {
        return [
            'route' => $this->path,
            'name' => $this->name,
            'method' => $this->method,
            'middlewares' => $this->middlewares,
            'handler' => $this->handler,
            'action' => $this->action,
            'data' => $data,
        ];
    }
}
