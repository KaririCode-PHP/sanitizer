<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Contract;

// ── Contract: DeclaresParameters ─────────────────────────────────────
// Names the parameters a rule reads, so a misspelled one is refused.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lists every parameter name a rule reads. While the engine resolves a
 * rule map, before it reads the data, it refuses a definition that
 * passes any other name with an InvalidRuleException (SAN_3307), so
 * ['truncate', ['maxLength' => 10]] fails at once instead of cutting at
 * the default length. Every built-in rule implements it. A custom rule
 * opts in by implementing it too; a rule that does not receives its
 * parameters unchecked, as before.
 *
 * Preconditions: parameterNames() returns the same list on every call,
 * one entry per name the rule reads; an empty list when it reads none.
 *
 * Thread-safety: implementations must be stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Core\SanitizerEngine;
 * use KaririCode\Sanitizer\Exception\InvalidRuleException;
 * use KaririCode\Sanitizer\Exception\SanitizerCode;
 *
 * $engine = new SanitizerEngine();
 *
 * try {
 *     $engine->sanitize(['bio' => 'Ana'], ['bio' => [['truncate', ['maxLength' => 10]]]]);
 * } catch (InvalidRuleException $refused) {
 *     assert($refused->errorCode === SanitizerCode::UnknownRuleParameter);
 *     assert(in_array('max', $refused->known, true));
 * }
 *
 * assert(isset($refused));
 * ```
 *
 * References: ADR-009; SPEC-001 §3, §5.
 *
 * @api
 */
interface DeclaresParameters
{
    /**
     * @return list<string>
     */
    public function parameterNames(): array;
}
