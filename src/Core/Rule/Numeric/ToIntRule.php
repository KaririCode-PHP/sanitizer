<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core\Rule\Numeric;

use KaririCode\Sanitizer\Contract\DeclaresParameters;
use KaririCode\Sanitizer\Contract\SanitizationContext;
use KaririCode\Sanitizer\Contract\SanitizationRule;
use KaririCode\Sanitizer\Core\NumericText;
use KaririCode\Sanitizer\Core\NumericValue;

// ── Rule: ToIntRule ──────────────────────────────────────────────────
// Converts a number to an integer when nothing is lost.
// ─────────────────────────────────────────────────────────────────────

/**
 * Converts integral numbers ("42", 42.0, "1e3") to int; text keeps every
 * digit, past 2^53 too ("9007199254740993.0"). Fractions ("12.5"), values
 * beyond the integer range and non-numbers are returned unchanged, so a
 * validation rule can still reject them instead of the sanitizer rounding
 * them silently.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['quantity' => ['trim', 'to_int']]
 *
 * References: ADR-008; SPEC-002 §3.
 *
 * @internal
 */
final readonly class ToIntRule implements SanitizationRule, DeclaresParameters
{
    #[\Override]
    public function sanitize(mixed $value, SanitizationContext $context): mixed
    {
        $number = NumericValue::of($value);

        if (is_string($value) && is_float($number)) {
            return NumericText::integer($value) ?? $value;
        }

        if (is_float($number) && fmod($number, 1.0) === 0.0 && $number >= -9.2233720368547758E18 && $number < 9.2233720368547758E18) {
            return (int) $number;
        }

        return is_int($number) ? $number : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'numeric.to_int';
    }

    #[\Override]
    public function parameterNames(): array
    {
        return [];
    }
}
