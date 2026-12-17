<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Tests\Unit\Core\Rule;

use ArrayObject;
use KaririCode\Sanitizer\Contract\DeclaresParameters;
use KaririCode\Sanitizer\Core\InMemoryRuleRegistry;
use KaririCode\Sanitizer\Exception\SanitizerException;
use KaririCode\Sanitizer\Tests\Support\RecordingContext;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Unit: DeclaredParametersTest ─────────────────────────────────────
// Each built-in rule declares exactly the parameter names it reads.
// ─────────────────────────────────────────────────────────────────────

final class DeclaredParametersTest extends TestCase
{
    /** Values that reach every branch where a rule reads a parameter. */
    private const array SAMPLES = [' Hello <b>World</b> 12/03/2024 ', '12/03/2024', 1_700_000_000, 2.5, -3, true, null, ['a' => 1]];

    /** Answers the rules check, so none stops before reading the rest. */
    private const array VALUES = ['pattern' => '/o/', 'search' => 'o', 'length' => 40];

    /**
     * @return iterable<string, array{string}>
     */
    public static function aliases(): iterable
    {
        foreach (InMemoryRuleRegistry::withDefaults()->aliases() as $alias) {
            yield $alias => [$alias];
        }
    }

    #[Test]
    #[DataProvider('aliases')]
    public function aRuleDeclaresTheParametersItReads(string $alias): void
    {
        $rule = InMemoryRuleRegistry::withDefaults()->resolve($alias);
        self::assertInstanceOf(DeclaresParameters::class, $rule);

        /** @var ArrayObject<string, true> $read */
        $read = new ArrayObject();

        foreach (self::SAMPLES as $value) {
            try {
                $rule->sanitize($value, new RecordingContext(names: $read, values: self::VALUES));
            } catch (SanitizerException) {
                // A refused answer still shows which names the rule asked for.
            }
        }

        $declared = $rule->parameterNames();
        $asked = array_keys($read->getArrayCopy());
        sort($declared);
        sort($asked);

        self::assertSame($asked, $declared);
        self::assertSame($rule->parameterNames(), array_values(array_unique($rule->parameterNames())));
    }
}
