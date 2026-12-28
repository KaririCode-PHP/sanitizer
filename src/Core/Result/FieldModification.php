<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core\Result;

// ── Result: FieldModification ────────────────────────────────────────
// One change a rule made to one field.
// ─────────────────────────────────────────────────────────────────────

/**
 * Records that a rule changed the value of a field: the field as written
 * in the rule map, the rule's name, and the value before and after.
 * Rules that leave a value as it was record nothing.
 *
 * Preconditions: built by the engine when modification tracking is on.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; before and after hold input values, so do not log
 * them where the input itself may not go.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Core\SanitizerEngine;
 *
 * $result = new SanitizerEngine()->sanitize(['email' => ' ana@example.com '], ['email' => ['trim']]);
 * $change = $result->modificationsFor('email')[0];
 *
 * assert($change->field === 'email' && $change->ruleName === 'string.trim');
 * assert($change->before === ' ana@example.com ' && $change->after === 'ana@example.com');
 * ```
 *
 * References: ADR-002; SPEC-001 §6.
 *
 * @api
 */
final readonly class FieldModification
{
    public function __construct(
        public string $field,
        public string $ruleName,
        public mixed $before,
        public mixed $after,
    ) {}
}
