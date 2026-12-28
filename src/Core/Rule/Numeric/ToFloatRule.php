<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core\Rule\Numeric;

use KaririCode\Sanitizer\Contract\DeclaresParameters;
use KaririCode\Sanitizer\Contract\SanitizationContext;
use KaririCode\Sanitizer\Contract\SanitizationRule;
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
    /** 2^53: a float holds every whole number below it, and not every one above. */
    private const float EXACT_BELOW = 9007199254740992.0;

    private const string WHITESPACE = " \t\n\v\f\r";

    #[\Override]
    public function sanitize(mixed $value, SanitizationContext $context): mixed
    {
        $number = NumericValue::of($value);

        if ($number === null) {
            return $value;
        }

        $float = (float) $number;

        return abs($float) < self::EXACT_BELOW || self::holds($float, is_string($value) ? $value : $number) ? $float : $value;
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

    /**
     * Whether the float is the whole number that was given. Text with a
     * fraction or an exponent names no whole number, so its float stands.
     */
    private static function holds(float $float, int|float|string $given): bool
    {
        if (is_float($given)) {
            return true;
        }

        $text = rtrim(ltrim((string) $given, self::WHITESPACE . '+-0'), self::WHITESPACE);
        $whole = substr(string: $text, offset: 0, length: strspn($text, '0123456789'));

        return ($text !== $whole && rtrim($text, '0') !== $whole . '.') || sprintf('%.0F', abs($float)) === $whole;
    }
}
