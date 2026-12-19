<?php

declare(strict_types=1);

namespace Http;

use CoffeeCode\Router\Contracts\MiddlewareInterface;
use CoffeeCode\Router\Contracts\RouterInterface;

class Group implements MiddlewareInterface
{
    public function handle(RouterInterface $router): bool
    {
        echo "<p><i>O middleware <b>Group</b> foi executado!</i></p>";

        $group = true;
        if ($group) {
            return true;
        }
        return false;
    }
}
