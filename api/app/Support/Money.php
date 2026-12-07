<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public function __construct(
        public readonly int $cents,
        public readonly string $currency = 'EUR',
    ) {
        if ($this->currency !== 'EUR') {
            throw new InvalidArgumentException('Only EUR is supported in v1.');
        }
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public static function fromEuros(float|string $euros): self
    {
        return new self((int) round(((float) $euros) * 100));
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents + $other->cents, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents - $other->cents, $this->currency);
    }

    public function multiply(float $factor): self
    {
        return new self((int) round($this->cents * $factor), $this->currency);
    }

    public function applyVat(float $rate): self
    {
        return $this->multiply(1 + $rate);
    }

    public function toEuros(): float
    {
        return $this->cents / 100;
    }

    public function formatDe(): string
    {
        return number_format($this->toEuros(), 2, ',', '.').' €';
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new InvalidArgumentException('Currency mismatch.');
        }
    }
}
