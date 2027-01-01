<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core\Rule\Numeric;

use KaririCode\Sanitizer\Contract\DeclaresParameters;
use KaririCode\Sanitizer\Contract\SanitizationContext;
use KaririCode\Sanitizer\Contract\SanitizationRule;
use KaririCode\Sanitizer\Core\NumericText;
use KaririCode\Sanitizer\Core\NumericValue;

// ── Rule: ToFloatRule ────────────────────────────────────────────────
// Converts a number to a float when no whole number changes.
// ─────────────────────────────────────────────────────────────────────

/**
 * Converts integers, finite floats and numeric strings to float. A whole
 * number that a float cannot hold (9007199254740993, one past 2^53) is
 * returned unchanged, so an identifier does not turn into another one;
 * text with a fraction or an exponent takes the nearest float. Booleans,
 * INF, NAN and non-numbers are returned unchanged.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['price' => ['to_float']]
 *
 * References: ADR-008; SPEC-002 §3.
 *
 * @internal
 */
final readonly class ToFloatRule implements SanitizationRule, DeclaresParameters
{
    #[\Override]
    public function sanitize(mixed $value, SanitizationContext $context): mixed
    {
        $number = NumericValue::of($value);

        if ($number === null) {
            return $value;
        }

        $float = (float) $number;

        return NumericText::isHeldBy($float, is_string($value) ? $value : $number) ? $float : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'numeric.to_float';
    }

    #[\Override]
    public function parameterNames(): array
    {
        return [];
    }
}
