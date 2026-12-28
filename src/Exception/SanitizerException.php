<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Exception;

use KaririCode\Exception\ErrorCode;
use Throwable;

// ── Exception: SanitizerException ────────────────────────────────────
// Marks every exception kariricode/sanitizer throws.
// ─────────────────────────────────────────────────────────────────────

/**
 * Lets a caller catch whatever this package throws with one type, while
 * each concrete exception also belongs to one kariricode/contract family
 * (Configuration or Validation) through its kariricode/exception base.
 *
 * Preconditions: none.
 *
 * Thread-safety: implementations are exceptions, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Core\SanitizerEngine;
 * use KaririCode\Sanitizer\Exception\SanitizerCode;
 * use KaririCode\Sanitizer\Exception\SanitizerException;
 *
 * try {
 *     new SanitizerEngine()->sanitize(['name' => ' Ana '], ['name' => 'trim']);
 * } catch (SanitizerException $refused) {
 *     // the rules of a field are a list, even when there is only one
 *     assert($refused->errorCode === SanitizerCode::InvalidRuleDefinition);
 * }
 *
 * assert(isset($refused));
 * ```
 *
 * References: ADR-004.
 *
 * @api
 */
interface SanitizerException extends Throwable
{
    public ErrorCode $errorCode { get; }
}
