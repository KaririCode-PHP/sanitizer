<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Core\Rule\String;

use KaririCode\Sanitizer\Contract\DeclaresParameters;
use KaririCode\Sanitizer\Contract\SanitizationContext;
use KaririCode\Sanitizer\Contract\SanitizationRule;

// ── Rule: NormalizeLineEndingsRule ───────────────────────────────────
// Converts line endings to LF.
// ─────────────────────────────────────────────────────────────────────

/**
 * Turns Windows (CRLF) and old Mac (CR) line endings into LF.
 *
 * Preconditions: none; other types are returned unchanged.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     ['message' => ['normalize_line_endings']]
 *
 * References: SPEC-002 §1.
 *
 * @internal
 */
final readonly class NormalizeLineEndingsRule implements SanitizationRule, DeclaresParameters
{
    #[\Override]
    public function sanitize(mixed $value, SanitizationContext $context): mixed
    {
        return is_string($value) ? str_replace(search: ["\r\n", "\r"], replace: "\n", subject: $value) : $value;
    }

    #[\Override]
    public function name(): string
    {
        return 'string.normalize_line_endings';
    }

    #[\Override]
    public function parameterNames(): array
    {
        return [];
    }
}
