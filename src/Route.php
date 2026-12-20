<?php

declare(strict_types=1);

namespace CoffeeCode\Router;

final class Route
{
    public const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

    public readonly string $method;
    public readonly string $path;
    public readonly ?string $name;
    public readonly array $middlewares;
    public readonly \Closure|string $handler;
    public readonly ?string $action;
    public readonly string $pattern;
    public readonly array $params;

    public function __construct(
        string $method,
        string $path,
        ?string $name,
        array|string|null $middlewares,
        callable|string $handler,
        ?string $action,
    ) {
        $this->method = $this->normalizeMethod($method);
        $this->path = $this->normalizePath($path);
        $this->name = $this->normalizeName($name);
        $this->middlewares = $this->normalizeMiddlewares($middlewares);
        $this->handler = is_string($handler) ? $handler : \Closure::fromCallable($handler);
        $this->action = $action;
        $this->pattern = $this->buildPattern($this->path);

        preg_match_all('~{([^}]*)}~', $path, $names);
        $this->params = array_map('trim', $names[1]);
    }

    /** Formato array usado por Dispatch::current(). */
    public function toArray(): array
    {
        return [
            'route' => $this->path,
            'name' => $this->name,
            'method' => $this->method,
            'middlewares' => $this->middlewares,
            'handler' => $this->handler,
            'action' => $this->action,
        ];
    }

    private function normalizeMethod(string $method): string
    {
        $method = strtoupper(trim($method));

        if (!in_array($method, self::METHODS, true)) {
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
        if ($path !== '' && $path[0] !== '/') {
            throw new \InvalidArgumentException(
                sprintf('O caminho da rota "%s" deve começar com "/".', $path)
            );
        }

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

    /** Escapa o texto literal e troca cada {param} por um grupo de captura. */
    private function buildPattern(string $path): string
    {
        $parts = preg_split('~({[^}]*})~', $path, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $pattern = '';

        foreach ($parts as $part) {
            $pattern .= preg_match('~^{[^}]*}$~', $part) === 1
                ? '([^/]+)'
                : preg_quote($part, '~');
        }

        return $pattern;
    }
}
