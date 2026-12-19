<?php

declare(strict_types=1);

namespace Http;

use CoffeeCode\Router\Contracts\MiddlewareInterface;
use CoffeeCode\Router\Contracts\RouterInterface;

class Guest implements MiddlewareInterface
{
    public function handle(RouterInterface $router): bool
    {
        echo "<p><i>O middleware <b>Guest</b> foi executado!</i></p>";

        $guest = true;
        if ($guest) {
            return true;
        }
        return false;
    }
}
