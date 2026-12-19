<?php

declare(strict_types=1);

namespace Http;

use CoffeeCode\Router\Contracts\MiddlewareInterface;
use CoffeeCode\Router\Contracts\RouterInterface;

class User implements MiddlewareInterface
{
    public function handle(RouterInterface $router): bool
    {
        echo "<p><i>O middleware <b>User</b> foi executado!</i></p>";

        $user = filter_input(INPUT_GET, "user", FILTER_VALIDATE_BOOL);
        if ($user) {
            return true;
        }

        echo "<h1>Acces Denied!</h1>";
        echo "<a href='{$router->route("coffe.denied", ["user" => true])}'>Simular Usuário</a>";
        return false;
    }
}
