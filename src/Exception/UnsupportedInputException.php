<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Exception;

use KaririCode\Exception\ErrorCode;
use KaririCode\Exception\ValidationException as ValidationBase;

// ── Exception: UnsupportedInputException ─────────────────────────────
// The processor received something other than an array (code 3340).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports input the SanitizationProcessor cannot sanitize: its rules name
 * fields, so the input must be an array of them. The message names the
 * type received, never the value.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Sanitizer\Core\SanitizerEngine;
 * use KaririCode\Sanitizer\Exception\UnsupportedInputException;
 * use KaririCode\Sanitizer\Integration\SanitizationProcessor;
 *
 * $processor = new SanitizationProcessor(new SanitizerEngine(), ['email' => ['trim']]);
 *
 * try {
 *     $processor->process('ana@example.com');
 * } catch (UnsupportedInputException $refused) {
 *     assert($refused->givenType === 'string');
 * }
 *
 * assert(isset($refused));
 * ```
 *
 * References: ADR-004; kariricode/contract Processor.
 *
 * @api
 */
final class UnsupportedInputException extends ValidationBase implements SanitizerException
{
    /** The debug type of the input the processor cannot take. */
    public private(set) string $givenType = '';

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-010).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function notAnArray(string $type): self
    {
        $unsupported = new self(SanitizerCode::UnsupportedInput, "The sanitization processor expects an array of fields, {$type} given.");
        $unsupported->givenType = $type;

        return $unsupported;
    }
}
