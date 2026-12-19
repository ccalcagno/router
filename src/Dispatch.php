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
    /** @var string */
    protected string $projectUrl;

    /** @var string */
    protected string $httpMethod;

    /** @var string */
    protected string $path;

    /** @var Route|null */
    protected ?Route $route = null;

    /** @var RouteCollection */
    protected RouteCollection $routes;

    /** @var string */
    protected string $separator;

    /** @var string|null */
    protected ?string $namespace = null;

    /** @var string|null */
    protected ?string $group = null;

    /** @var array|null */
    protected ?array $middleware = null;

    /** @var array|null */
    protected ?array $data = null;

    /** @var int */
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
        $this->projectUrl = substr($projectUrl, -1) == "/" ? substr($projectUrl, 0, -1) : $projectUrl;
        $this->path = rtrim((filter_input(INPUT_GET, "route", FILTER_DEFAULT) ?? "/"), "/");
        $this->separator = ($separator ?? ":");
        $this->httpMethod = $_SERVER['REQUEST_METHOD'] ?? "GET";
        $this->routes = new RouteCollection();
    }

    /**
     * @return array
     */
    public function __debugInfo()
    {
        return $this->routes;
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
        $this->middleware = $middleware ? [$this->group => $middleware] : null;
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
                "path" => $this->path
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
        if ($name = $this->route($route, $data)) {
            header("Location: {$name}");
            exit;
        }

        if (filter_var($route, FILTER_VALIDATE_URL)) {
            header("Location: {$route}");
            exit;
        }

        $route = (substr($route, 0, 1) == "/" ? $route : "/{$route}");
        header("Location: {$this->projectUrl}{$route}");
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
        if ($this->routes->isEmpty() || !$this->routes->hasMethod($this->httpMethod)) {
            $this->error = self::NOT_IMPLEMENTED;
            return false;
        }

        $this->route = null;
        foreach ($this->routes->findByMethod($this->httpMethod) as $route) {
            if (preg_match("~^" . $route->pattern . "$~", $this->path, $found)) {
                $this->route = $route;
            }
        }

        return $this->execute();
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
        $path = rtrim($path, "/");

        $removeGroupFromPath = $this->group ? str_replace($this->group, "", $this->path) : $this->path;
        $pathAssoc = trim($removeGroupFromPath, "/");
        $routeAssoc = trim($path, "/");

        preg_match_all("~\{\s* ([a-zA-Z_][a-zA-Z0-9_-]*) \}~x", $routeAssoc, $keys, PREG_SET_ORDER);
        $routeDiff = array_values(array_diff_assoc(explode("/", $pathAssoc), explode("/", $routeAssoc)));

        $this->formSpoofing();
        $offset = 0;
        foreach ($keys as $key) {
            $this->data[$key[1]] = ($routeDiff[$offset++] ?? null);
        }

        $path = (!$this->group ? $path : "/{$this->group}{$path}");
        $data = $this->data;
        $namespace = $this->namespace;
        $middleware = $middleware ?? (
            !empty($this->middleware[$this->group])
            ? $this->middleware[$this->group]
            : null
        );

        $route = new Route(
            path: $path,
            name: $name,
            method: $method,
            middlewares: $middleware,
            handler: $this->handler($handler, $namespace),
            action: $this->action($handler),
            data: $data,
        );

        $this->routes->add($route);
    }

    /**
     * httpMethod form spoofing
     */
    private function formSpoofing(): void
    {
        $post = filter_input_array(INPUT_POST, FILTER_DEFAULT);

        if (!empty($post['_method']) && in_array($post['_method'], ["PUT", "PATCH", "DELETE"])) {
            $this->httpMethod = $post['_method'];
            $this->data = $post;

            unset($this->data["_method"]);
            return;
        }

        if ($this->httpMethod == "POST") {
            $this->data = filter_input_array(INPUT_POST, FILTER_DEFAULT);

            unset($this->data["_method"]);
            return;
        }

        if (in_array($this->httpMethod, ["PUT", "PATCH", "DELETE"]) && !empty($_SERVER['CONTENT_LENGTH'])) {
            parse_str(file_get_contents('php://input', false, null, 0, $_SERVER['CONTENT_LENGTH']), $putPatch);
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
        if ($this->route === null) {
            $this->error = self::NOT_FOUND;
            return false;
        }

        if (!$this->middleware()) {
            return false;
        }

        if (is_callable($this->route->handler)) {
            call_user_func($this->route->handler, ($this->route->data ?? []), $this);
            return true;
        }

        $controller = $this->route->handler;
        $method = $this->route->action;

        if (!class_exists($controller)) {
            $this->error = self::BAD_REQUEST;
            return false;
        }

        if (!is_subclass_of($controller, ControllerInterface::class)) {
            $this->error = self::BAD_REQUEST;
            return false;
        }

        $instance = new $controller($this);
        if (!method_exists($controller, $method)) {
            $this->error = self::METHOD_NOT_ALLOWED;
            return false;
        }

        $instance->$method(($this->route->data ?? []));
        return true;
    }

    /**
     * @return bool
     */
    private function middleware(): bool
    {
        if (empty($this->route->middlewares)) {
            return true;
        }

        $middlewares = is_array(
            $this->route->middlewares
        ) ? $this->route->middlewares : [$this->route->middlewares];

        foreach ($middlewares as $middleware) {
            if (!class_exists($middleware)) {
                $this->error = self::NOT_IMPLEMENTED;
                return false;
            }

            if (!is_subclass_of($middleware, MiddlewareInterface::class)) {
                $this->error = self::NOT_IMPLEMENTED;
                return false;
            }

            $instance = new $middleware;
            if (!method_exists($instance, "handle")) {
                $this->error = self::METHOD_NOT_ALLOWED;
                return false;
            }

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
     * @param Route $route_item
     * @param array|null $data
     * @return string|null
     */
    private function treat(Route $route_item, ?array $data = null): ?string
    {
        $route = $route_item->path;
        if (!empty($data)) {
            $arguments = [];
            $params = [];
            foreach ($data as $key => $value) {
                if (!strstr($route, "{{$key}}")) {
                    $params[$key] = $value;
                }
                $arguments["{{$key}}"] = $value;
            }
            $route = $this->process($route, $arguments, $params);
        }

        return "{$this->projectUrl}{$route}";
    }

    /**
     * @param string $route
     * @param array $arguments
     * @param array|null $params
     * @return string
     */
    private function process(string $route, array $arguments, ?array $params = null): string
    {
        $params = (!empty($params) ? "?" . http_build_query($params) : null);
        return str_replace(array_keys($arguments), array_values($arguments), $route) . "{$params}";
    }
}
