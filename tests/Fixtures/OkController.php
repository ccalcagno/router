<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use CoffeeCode\Router\Contracts\ControllerInterface;

final class OkController implements ControllerInterface
{
    public static ?array $received = null;

    public function __construct(public readonly object $router) {}

    public function index(array $data): void
    {
        self::$received = $data;
    }

    private function secret(array $data): void {}
}
