<?php

declare(strict_types=1);

namespace CoffeeCode\Router\Contracts;

interface MiddlewareInterface
{
    public function handle(RouterInterface $router): bool;
}
