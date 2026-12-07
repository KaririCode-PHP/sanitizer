<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Tests\Support;

use ArrayObject;
use KaririCode\Sanitizer\Contract\SanitizationContext;

// ── Support: RecordingContext ────────────────────────────────────────
// A context that writes down every parameter name a rule asks for.
// ─────────────────────────────────────────────────────────────────────

/**
 * Answers every parameter as present, with the value given for its name,
 * else the rule's default, else a value of the type asked for, and adds
 * each name asked for to $names.
 */
final readonly class RecordingContext implements SanitizationContext
{
    /** @var array<array-key, mixed> */
    public array $data;

    /** @var array<string, mixed> */
    public array $parameters;

    /**
     * @param ArrayObject<string, true> $names  receives each parameter name asked for
     * @param array<string, mixed>      $values the answer for a name, before the rule's default
     */
    public function __construct(
        public ArrayObject $names,
        private array $values = [],
        public string $field = 'field',
    ) {
        $this->data = [$field => null];
        $this->parameters = [];
    }

    #[\Override]
    public function withField(string $field): static
    {
        return new self(names: $this->names, values: $this->values, field: $field);
    }

    #[\Override]
    public function withParameters(array $parameters): static
    {
        return new self(names: $this->names, values: [...$this->values, ...$parameters], field: $this->field);
    }

    #[\Override]
    public function hasParameter(string $name): bool
    {
        $this->names[$name] = true;

        return true;
    }

    #[\Override]
    public function parameter(string $name, mixed $default = null): mixed
    {
        $this->names[$name] = true;

        return array_key_exists($name, $this->values) ? $this->values[$name] : $default;
    }

    #[\Override]
    public function intParameter(string $name, ?int $default = null): int
    {
        $value = $this->parameter($name, $default);

        return is_int($value) ? $value : 1;
    }

    #[\Override]
    public function numberParameter(string $name, int|float|null $default = null): int|float
    {
        $value = $this->parameter($name, $default);

        return is_int($value) || is_float($value) ? $value : 1;
    }

    #[\Override]
    public function stringParameter(string $name, ?string $default = null): string
    {
        $value = $this->parameter($name, $default);

        return is_string($value) ? $value : 'x';
    }

    #[\Override]
    public function boolParameter(string $name, ?bool $default = null): bool
    {
        return $this->parameter($name, $default) === true;
    }

    #[\Override]
    public function arrayParameter(string $name): array
    {
        $value = $this->parameter($name);

        return is_array($value) ? $value : [];
    }

    #[\Override]
    public function hasField(string $path): bool
    {
        return false;
    }

    #[\Override]
    public function fieldValue(string $path): mixed
    {
        return null;
    }
}
