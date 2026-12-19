<?php

declare(strict_types=1);

namespace CoffeeCode\Router;

final class Route
{
    public readonly string $method;
    public readonly string $path;
    public readonly ?string $name;
    public readonly array $middlewares;
    public readonly \Closure|string $handler;
    public readonly \Closure|string $action;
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
        $this->method = $this->normalizeMethod($method);
        $this->path = $this->normalizePath($path);
        $this->name = $this->normalizeName($name);
        $this->middlewares = $this->normalizeMiddlewares($middlewares);
        $this->handler = is_string($handler) ? $handler : \Closure::fromCallable($handler);
        $this->action = is_string($action) ? $action : \Closure::fromCallable($action);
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

    public function normalizeMethod(string $method): string
    {
        $method = strtoupper(trim($method));

        if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE',], true)) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Método HTTP "%s" inválido.',
                    $method
                )
            );
        }

        return $method;
    }

    private function normalizePath(string $path): string
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $path) !== 0) {
            throw new \InvalidArgumentException(
                'O caminho da rota é inválido.'
            );
        }

        return $path;
    }

    private function normalizeName(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        if ($name === '') {
            throw new \InvalidArgumentException(
                'O nome da rota não pode ser vazio.'
            );
        }

        if (strlen($name) > 128) {
            throw new \InvalidArgumentException(sprintf(
                'O nome da rota não pode exceder %s caracteres.',
                128
            ));
        }

        if (preg_match('/\A[A-Za-z0-9]+(?:[._-][A-Za-z0-9]+)*\z/', $name) !== 1) {
            throw new \InvalidArgumentException(sprintf(
                'Nome de rota inválido: "%s". Use letras, números, ".", "_" ou "-".',
                $name
            ));
        }

        return $name;
    }

    private function normalizeMiddlewares(array|string|null $middlewares): array
    {
        if ($middlewares === null) {
            return [];
        }

        $middlewares = is_array($middlewares)
            ? array_values($middlewares)
            : [$middlewares];

        foreach ($middlewares as $middleware) {
            if (!is_string($middleware) || trim($middleware) === '') {
                throw new \InvalidArgumentException('Middleware inválido.');
            }
        }

        return $middlewares;
    }
}
