<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core;

use KaririCode\Sanitizer\Contract\SanitizationContext;
use KaririCode\Sanitizer\Exception\InvalidRuleException;

// ── Core: RuleContext ────────────────────────────────────────────────
// The SanitizationContext the engine hands to each rule.
// ─────────────────────────────────────────────────────────────────────

/**
 * Carries the input, the field being cleaned and the parameters of the
 * rule being applied, and checks parameter types for the rules. The
 * engine builds one per sanitization and derives a copy per field and per
 * rule.
 *
 * Preconditions: data is the input as it came, before any rule ran.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; the typed readers throw InvalidRuleException for a
 * parameter that is missing or of the wrong type.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Core\RuleContext;
 *
 * $context = new RuleContext(data: ['order' => ['id' => 'A-1']])
 *     ->withField('order.id')
 *     ->withParameters(['max' => 160]);
 *
 * assert($context->intParameter('max') === 160);
 * assert($context->stringParameter('suffix', '...') === '...');
 * assert($context->fieldValue($context->field) === 'A-1');
 * ```
 *
 * References: ADR-001; SPEC-001 §4.
 *
 * @api
 */
final readonly class RuleContext implements SanitizationContext
{
    /**
     * @param array<array-key, mixed> $data
     * @param array<string, mixed>    $parameters
     */
    public function __construct(
        public array $data = [],
        public string $field = '',
        public array $parameters = [],
    ) {}

    #[\Override]
    public function withField(string $field): static
    {
        return new self(data: $this->data, field: $field, parameters: $this->parameters);
    }

    #[\Override]
    public function withParameters(array $parameters): static
    {
        return new self(data: $this->data, field: $this->field, parameters: [...$this->parameters, ...$parameters]);
    }

    #[\Override]
    public function hasParameter(string $name): bool
    {
        return array_key_exists($name, $this->parameters);
    }

    #[\Override]
    public function parameter(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->parameters) ? $this->parameters[$name] : $default;
    }

    #[\Override]
    public function intParameter(string $name, ?int $default = null): int
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, $default);

        return is_int($value) ? $value : throw InvalidRuleException::parameterNotAnInteger(field: $this->field, parameter: $name, givenType: get_debug_type($value));
    }

    #[\Override]
    public function numberParameter(string $name, int|float|null $default = null): int|float
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, $default);

        return is_int($value) || (is_float($value) && is_finite($value)) ? $value : throw InvalidRuleException::parameterNotANumber(field: $this->field, parameter: $name, givenType: get_debug_type($value));
    }

    #[\Override]
    public function stringParameter(string $name, ?string $default = null): string
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, $default);

        return is_string($value) ? $value : throw InvalidRuleException::parameterNotAString(field: $this->field, parameter: $name, givenType: get_debug_type($value));
    }

    #[\Override]
    public function boolParameter(string $name, ?bool $default = null): bool
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, $default);

        return is_bool($value) ? $value : throw InvalidRuleException::parameterNotABoolean(field: $this->field, parameter: $name, givenType: get_debug_type($value));
    }

    #[\Override]
    public function arrayParameter(string $name): array
    {
        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        $value = $this->required($name, null);

        return is_array($value) ? $value : throw InvalidRuleException::parameterNotAnArray(field: $this->field, parameter: $name, givenType: get_debug_type($value));
    }

    #[\Override]
    public function hasField(string $path): bool
    {
        return DataPath::exists($this->data, $path);
    }

    #[\Override]
    public function fieldValue(string $path): mixed
    {
        return DataPath::value($this->data, $path);
    }

    private function required(string $name, mixed $default): mixed
    {
        if (array_key_exists($name, $this->parameters)) {
            return $this->parameters[$name];
        }

        return $default ?? throw InvalidRuleException::missingParameter(field: $this->field, parameter: $name);
    }

}
