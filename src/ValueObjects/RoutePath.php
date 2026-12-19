<?php

declare(strict_types=1);

namespace CoffeeCode\Router\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * Representa o caminho de uma rota.
 */
final readonly class RoutePath implements Stringable
{
    private const PATTERN = '/[\x00-\x1F\x7F]/';

    private function __construct(
        public string $value
    ) {}

    public static function from(string $path): self
    {
        if (preg_match(self::PATTERN, $path) !== 0) {
            throw new InvalidArgumentException(
                'O caminho da rota é inválido.'
            );
        }

        return new self($path);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
