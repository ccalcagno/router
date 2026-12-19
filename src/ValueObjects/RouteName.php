<?php

declare(strict_types=1);

namespace CoffeeCode\Router\ValueObjects;

use InvalidArgumentException;
use Stringable;

/**
 * Letras, números, ".", "_" e "-" (ex.: "admin.users.edit").
 */
final readonly class RouteName implements Stringable
{
    private const PATTERN = '/\A[A-Za-z0-9]+(?:[._-][A-Za-z0-9]+)*\z/';
    private const MAX_LENGTH = 128;

    private function __construct(
        public string $value
    ) {}

    public static function from(string $name): self
    {
        if ($name === '') {
            throw new InvalidArgumentException(
                'O nome da rota não pode ser vazio.'
            );
        }

        if (strlen($name) > self::MAX_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'O nome da rota não pode exceder %s caracteres.',
                self::MAX_LENGTH
            ));
        }

        if (preg_match(self::PATTERN, $name) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'Nome de rota inválido: "%s". Use letras, números, ".", "_" ou "-".',
                $name
            ));
        }

        return new self($name);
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
