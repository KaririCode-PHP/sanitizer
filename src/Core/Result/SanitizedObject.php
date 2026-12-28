<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core\Result;

// ── Result: SanitizedObject ──────────────────────────────────────────
// A sanitized copy of an object, with the result that produced it.
// ─────────────────────────────────────────────────────────────────────

/**
 * Returns what AttributeSanitizer produced: the object with its
 * #[Sanitize] properties cleaned (a copy when anything changed, the same
 * instance otherwise) and the SanitizationResult of its property values.
 *
 * Preconditions: built by AttributeSanitizer.
 *
 * Thread-safety: immutable; the object is whatever the change applier
 * returned.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Core\Result\SanitizedObject;
 * use KaririCode\Sanitizer\Core\SanitizerEngine;
 *
 * $customer = new stdClass();
 * $customer->name = '  Ana ';
 *
 * $result = new SanitizerEngine()->sanitize(['name' => $customer->name], ['name' => ['trim']]);
 * $clean = clone $customer;
 * $clean->name = $result->get('name');
 *
 * $sanitized = new SanitizedObject($clean, $result);
 *
 * assert($sanitized->object->name === 'Ana');
 * assert($sanitized->result->modifiedFields() === ['name']);
 * ```
 *
 * References: ADR-003.
 *
 * @api
 */
final readonly class SanitizedObject
{
    public function __construct(
        public object $object,
        public SanitizationResult $result,
    ) {}
}
