<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use CoffeeCode\Router\Contracts\MiddlewareInterface;
use CoffeeCode\Router\Contracts\RouterInterface;

final class BlockMiddleware implements MiddlewareInterface
{
    public function handle(RouterInterface $router): bool
    {
        return false;
    }
}
