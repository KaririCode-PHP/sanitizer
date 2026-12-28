<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core;

use KaririCode\Contract\Inspection\PropertyAttributeHandler;
use KaririCode\Sanitizer\Attribute\Sanitize;

// ── Core: AttributeRules ─────────────────────────────────────────────
// Collects #[Sanitize] attributes from an inspected object.
// ─────────────────────────────────────────────────────────────────────

/**
 * Receives, from a kariricode/contract PropertyInspector, every
 * #[Sanitize] attribute of an object with the value of its property, and
 * turns them into the data and rule map the engine sanitizes.
 *
 * Preconditions: one instance per sanitized object; attributes of other
 * classes are ignored.
 *
 * Thread-safety: mutable while the inspector fills it; not shared.
 *
 * Side effects: handleAttribute() records what it receives.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Attribute\Sanitize;
 * use KaririCode\Sanitizer\Core\AttributeRules;
 * use KaririCode\Sanitizer\Core\SanitizerEngine;
 *
 * $rules = new AttributeRules();
 * // a PropertyInspector makes this call for each #[Sanitize] it finds
 * $rules->handleAttribute('email', new Sanitize('trim'), ' ana@example.com ');
 *
 * $result = new SanitizerEngine()->sanitize($rules->values(), $rules->fieldRules());
 *
 * assert($result->get('email') === 'ana@example.com');
 * ```
 *
 * References: kariricode/contract ADR-007 (Inspection); ADR-003.
 *
 * @api
 */
final class AttributeRules implements PropertyAttributeHandler
{
    /** @var array<string, mixed> */
    private array $values = [];

    /** @var array<string, list<mixed>> */
    private array $rules = [];

    #[\Override]
    public function handleAttribute(string $propertyName, object $attribute, mixed $value): void
    {
        if ($attribute instanceof Sanitize) {
            $this->values += [$propertyName => $value];
            $this->rules[$propertyName] = [...$this->rules[$propertyName] ?? [], ...$attribute->rules];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function values(): array
    {
        return $this->values;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function fieldRules(): array
    {
        return $this->rules;
    }
}
