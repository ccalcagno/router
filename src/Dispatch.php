<?php

declare(strict_types=1);

namespace CoffeeCode\Router;

use CoffeeCode\Router\Contracts\ControllerInterface;
use CoffeeCode\Router\Contracts\MiddlewareInterface;
use CoffeeCode\Router\Contracts\RouterInterface;

/**
 * Class CoffeeCode Dispatch
 *
 * @author Robson V. Leite <https://github.com/robsonvleite>
 * @package CoffeeCode\Router
 */
abstract class Dispatch implements RouterInterface
{
    protected string $projectUrl;

    protected string $httpMethod;

    protected string $path;

    protected ?Route $route = null;

    protected RouteCollection $routes;

    protected string $separator;

    protected ?string $namespace = null;

    protected ?string $group = null;

    protected array|string|null $groupMiddleware = null;

    protected ?array $data = null;

    protected ?int $error = null;
    /** @const int Bad Request */
    public const BAD_REQUEST = 400;

    /** @const int Not Found */
    public const NOT_FOUND = 404;

    /** @const int Method Not Allowed */
    public const METHOD_NOT_ALLOWED = 405;

    /** @const int Not Implemented */
    public const NOT_IMPLEMENTED = 501;

    /**
     * Dispatch constructor.
     *
     * @param string $projectUrl
     * @param null|string $separator
     */
    public function __construct(string $projectUrl, ?string $separator = ":")
    {
        $route = filter_input(INPUT_GET, "route", FILTER_DEFAULT);

        $this->projectUrl = rtrim($projectUrl, "/");
        $this->path = rtrim(is_string($route) ? $route : "/", "/");
        $this->separator = ($separator ?? ":");
        $this->httpMethod = $_SERVER['REQUEST_METHOD'] ?? "GET";
        $this->routes = new RouteCollection();
    }

    /**
     * @return array
     */
    public function __debugInfo()
    {
        return ['routes' => $this->routes->all()];
    }

    /**
     * @param string $name
     * @param array|null $data
     * @return string|null
     */
    public function route(string $name, ?array $data = null): ?string
    {
        $route = $this->routes->findByName($name);

        if ($route === null) {
            return null;
        }

        return $this->treat($route, $data);
    }

    /**
     * @param null|string $namespace
     * @return Dispatch
     */
    public function namespace(?string $namespace): Dispatch
    {
        $this->namespace = ($namespace ? ucwords($namespace) : null);
        return $this;
    }

    /**
     * @param null|string $group
     * @return Dispatch
     */
    public function group(?string $group, array|string|null $middleware = null): Dispatch
    {
        $this->group = ($group ? trim($group, "/") : null);
        $this->groupMiddleware = $middleware ?: null;
        return $this;
    }

    /**
     * @return null|array
     */
    public function data(): ?array
    {
        return $this->data;
    }

    /**
     * @return object|null
     */
    public function current(): ?object
    {
        return (object)array_merge(
            [
                "namespace" => $this->namespace,
                "group" => $this->group,
                "path" => $this->path,
                "data" => $this->data ?? [],
            ],
            $this->route?->toArray() ?? []
        );
    }

    /**
     * @return string
     */
    public function home(): string
    {
        return $this->projectUrl;
    }

    /**
     * @param string $route
     * @param array|null $data
     */
    public function redirect(
        string $route,
        ?array $data = null,
        int $status = 302,
        bool $allowExternal = false
    ): never {
        if ($status < 300 || $status > 399) {
            throw new \InvalidArgumentException(
                sprintf('Status de redirecionamento inválido: %d.', $status)
            );
        }

        $url = $this->route($route, $data);

        if ($url === null) {
            $isAbsolute = preg_match('~^https?://~i', $route) === 1
                && filter_var($route, FILTER_VALIDATE_URL) !== false;

            if ($isAbsolute) {
                if (!$allowExternal && !str_starts_with($route, $this->projectUrl)) {
                    throw new \InvalidArgumentException(
                        'Redirecionamento para URL externa não permitido.'
                    );
                }

                $url = $route;
            } else {
                $url = $this->projectUrl . "/" . ltrim($route, "/");
            }
        }

        header("Location: {$url}", true, $status);
        exit;
    }

    /**
     * @return null|int
     */
    public function error(): ?int
    {
        return $this->error;
    }

    /**
     * @return bool
     */
    public function dispatch(): bool
    {
        $this->route = null;
        $this->error = null;

        $this->formSpoofing();

        if (!in_array($this->httpMethod, Route::METHODS, true)) {
            $this->error = self::NOT_IMPLEMENTED;
            return false;
        }

        $matches = [];
        foreach ($this->routes->findByMethod($this->httpMethod) as $route) {
            if (preg_match($this->regex($route), $this->path, $matches) === 1) {
                $this->route = $route;
                break;
            }
        }

        if ($this->route === null) {
            $this->error = $this->existsForOtherMethod()
                ? self::METHOD_NOT_ALLOWED
                : self::NOT_FOUND;
            return false;
        }

        $this->data = $this->buildData($this->route, $matches);

        return $this->execute();
    }

    private function buildData(Route $route, array $matches): array
    {
        $params = [];
        foreach ($route->params as $i => $name) {
            $params[$name] = $matches[$i + 1] ?? null;
        }

        return array_merge($this->data ?? [], $params);
    }

    /**
     * @param string $method
     * @param string $path
     * @param callable|string $handler
     * @param string|null $name
     * @param array|string|null $middleware
     */
    protected function addRoute(
        string $method,
        string $path,
        callable|string $handler,
        ?string $name = null,
        array|string|null $middleware = null
    ): void {
        $path = rtrim("/" . ltrim($path, "/"), "/");
        $path = ($this->group === null ? $path : "/{$this->group}{$path}");

        $route = new Route(
            path: $path,
            name: $name,
            method: $method,
            middlewares: $middleware ?? $this->groupMiddleware,
            handler: $this->handler($handler, $this->namespace),
            action: $this->action($handler),
        );

        $this->routes->add($route);
    }

    private function regex(Route $route): string
    {
        return "~^" . $route->pattern . "$~D";
    }

    private function existsForOtherMethod(): bool
    {
        foreach ($this->routes as $route) {
            if (
                $route->method !== $this->httpMethod
                && preg_match($this->regex($route), $this->path) === 1
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * httpMethod form spoofing
     */
    private function formSpoofing(): void
    {
        $post = filter_input_array(INPUT_POST, FILTER_DEFAULT) ?: [];

        if (!empty($post['_method']) && in_array($post['_method'], ["PUT", "PATCH", "DELETE"], true)) {
            $this->httpMethod = $post['_method'];
            $this->data = $post;

            unset($this->data["_method"]);
            return;
        }

        if ($this->httpMethod == "POST") {
            $this->data = $post;

            unset($this->data["_method"]);
            return;
        }

        if (in_array($this->httpMethod, ["PUT", "PATCH", "DELETE"]) && !empty($_SERVER['CONTENT_LENGTH'])) {
            parse_str(file_get_contents('php://input', false, null, 0, (int) $_SERVER['CONTENT_LENGTH']), $putPatch);
            $this->data = $putPatch;

            unset($this->data["_method"]);
            return;
        }

        $this->data = [];
    }

    /**
     * @return bool
     */
    private function execute(): bool
    {
        if (!$this->middleware()) {
            return false;
        }

        if ($this->route->handler instanceof \Closure) {
            call_user_func($this->route->handler, $this->data ?? [], $this);
            return true;
        }

        $controller = $this->route->handler;
        $method = $this->route->action;

        if (!class_exists($controller) || !is_subclass_of($controller, ControllerInterface::class)) {
            $this->error = self::BAD_REQUEST;
            return false;
        }

        if ($method === null || str_starts_with($method, "__")) {
            $this->error = self::METHOD_NOT_ALLOWED;
            return false;
        }

        $instance = new $controller($this);
        if (!method_exists($controller, $method) || !is_callable([$instance, $method])) {
            $this->error = self::METHOD_NOT_ALLOWED;
            return false;
        }

        $instance->$method(($this->data ?? []));
        return true;
    }

    /**
     * @return bool
     */
    private function middleware(): bool
    {
        foreach ($this->route->middlewares as $middleware) {
            if (!class_exists($middleware) || !is_subclass_of($middleware, MiddlewareInterface::class)) {
                $this->error = self::NOT_IMPLEMENTED;
                return false;
            }

            $instance = new $middleware;
            if (!$instance->handle($this)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param callable|string $handler
     * @param string|null $namespace
     * @return callable|string
     */
    private function handler(callable|string $handler, ?string $namespace): callable|string
    {
        return (!is_string($handler) ? $handler : "{$namespace}\\" . explode($this->separator, $handler)[0]);
    }

    /**
     * @param callable|string $handler
     * @return string|null
     */
    private function action(callable|string $handler): ?string
    {
        return is_string($handler)
            ? (explode($this->separator, $handler)[1] ?? null)
            : null;
    }

    /**
     * @param Route $route
     * @param array|null $data
     * @return string|null
     */
    private function treat(Route $route, ?array $data = null): string
    {
        $path = $route->path;
        $arguments = [];
        $params = [];

        foreach ($data ?? [] as $key => $value) {
            if (str_contains($path, "{{$key}}")) {
                $arguments["{{$key}}"] = rawurlencode((string) $value);
            } else {
                $params[$key] = $value;
            }
        }

        $path = str_replace(array_keys($arguments), array_values($arguments), $path);
        $query = $params ? "?" . http_build_query($params) : "";

        return "{$this->projectUrl}{$path}{$query}";
    }
}
