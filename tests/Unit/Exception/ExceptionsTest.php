<?php

declare(strict_types=1);

namespace KaririCode\Sanitizer\Tests\Unit\Exception;

use Closure;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Sanitizer\Exception\ConfigurationException;
use KaririCode\Sanitizer\Exception\InvalidRuleException;
use KaririCode\Sanitizer\Exception\SanitizerCode;
use KaririCode\Sanitizer\Exception\SanitizerException;
use KaririCode\Sanitizer\Exception\UnsupportedInputException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

// ── Unit: ExceptionsTest ─────────────────────────────────────────────
// Each named constructor: its code, its family, its message, its data.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(SanitizerCode::class)]
#[CoversClass(InvalidRuleException::class)]
#[CoversClass(ConfigurationException::class)]
#[CoversClass(UnsupportedInputException::class)]
final class ExceptionsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, SanitizerCode, class-string, string}>
     */
    public static function exceptions(): iterable
    {
        yield 'duplicate alias' => [static fn(): Throwable => InvalidRuleException::duplicateAlias('trim'), SanitizerCode::DuplicateRuleAlias, Configuration::class, 'A rule is already registered under the alias "trim".'];
        yield 'unknown alias' => [static fn(): Throwable => InvalidRuleException::unknownAlias("tr\nim"), SanitizerCode::UnknownRuleAlias, Configuration::class, 'No rule is registered under the alias "tr\\nim".'];
        yield 'invalid definition' => [static fn(): Throwable => InvalidRuleException::invalidDefinition('name', 'a reason'), SanitizerCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "name": a reason.'];
        yield 'empty alias' => [static fn(): Throwable => InvalidRuleException::emptyAlias(), SanitizerCode::InvalidRuleDefinition, Configuration::class, 'A rule alias must not be empty.'];
        yield 'missing parameter' => [static fn(): Throwable => InvalidRuleException::missingParameter('code', 'length'), SanitizerCode::MissingRuleParameter, Configuration::class, 'A rule on field "code" needs the parameter "length".'];
        yield 'missing bounds' => [static fn(): Throwable => InvalidRuleException::missingBounds('age'), SanitizerCode::MissingRuleParameter, Configuration::class, 'A rule on field "age" needs the parameter "min", "max" or both.'];
        yield 'invalid parameter' => [static fn(): Throwable => InvalidRuleException::invalidParameter(field: 'age', parameter: 'min', expected: 'a finite number', given: 'string'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "min" of a rule on field "age" must be a finite number, string given.'];
        yield 'invalid parameter, nothing given' => [static fn(): Throwable => InvalidRuleException::invalidParameter(field: 'code', parameter: 'side', expected: 'left, right or both'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "side" of a rule on field "code" must be left, right or both.'];
        yield 'unknown parameter' => [static fn(): Throwable => InvalidRuleException::unknownParameter(field: 'bio', rule: 'string.truncate', parameter: 'maxLength', known: ['max', 'suffix']), SanitizerCode::UnknownRuleParameter, Configuration::class, 'The rule "string.truncate" on field "bio" has no parameter "maxLength"; it takes "max", "suffix".'];
        yield 'unknown parameter, none taken' => [static fn(): Throwable => InvalidRuleException::unknownParameter(field: 'name', rule: 'string.lower_case', parameter: "lo\ncale", known: []), SanitizerCode::UnknownRuleParameter, Configuration::class, 'The rule "string.lower_case" on field "name" has no parameter "lo\\ncale"; it takes no parameters.'];
        yield 'rulesNotAList' => [static fn(): Throwable => InvalidRuleException::rulesNotAList('a.b'), SanitizerCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": the rules of a field are a list.'];
        yield 'ruleMalformed' => [static fn(): Throwable => InvalidRuleException::ruleMalformed('a.b'), SanitizerCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": a rule is an alias, a SanitizationRule, or [alias or rule, parameters].'];
        yield 'ruleNameMissing' => [static fn(): Throwable => InvalidRuleException::ruleNameMissing('a.b'), SanitizerCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": the first item names the rule, by alias or as a SanitizationRule.'];
        yield 'ruleParametersNotAMap' => [static fn(): Throwable => InvalidRuleException::ruleParametersNotAMap('a.b'), SanitizerCode::InvalidRuleDefinition, Configuration::class, 'Invalid rule definition for field "a.b": the parameters of a rule are a map of names to values.'];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidRuleException::parameterNotAnInteger(field: 'code', parameter: 'length', givenType: 'string'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "length" of a rule on field "code" must be an integer, string given.'];
        yield 'parameterNotANumber' => [static fn(): Throwable => InvalidRuleException::parameterNotANumber(field: 'age', parameter: 'min', givenType: 'string'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "min" of a rule on field "age" must be a finite number, string given.'];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidRuleException::parameterNotAString(field: 'bio', parameter: 'suffix', givenType: 'int'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "suffix" of a rule on field "bio" must be a string, int given.'];
        yield 'parameterNotABoolean' => [static fn(): Throwable => InvalidRuleException::parameterNotABoolean(field: 'name', parameter: 'strict', givenType: 'string'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "strict" of a rule on field "name" must be a boolean, string given.'];
        yield 'parameterNotAnArray' => [static fn(): Throwable => InvalidRuleException::parameterNotAnArray(field: 'tags', parameter: 'values', givenType: 'string'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "values" of a rule on field "tags" must be an array, string given.'];
        yield 'allowedTagsInvalid' => [static fn(): Throwable => InvalidRuleException::allowedTagsInvalid(field: 'bio', givenType: 'int'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "allowed" of a rule on field "bio" must be a string or a list of tag names, int given.'];
        yield 'encodingUnsupported' => [static fn(): Throwable => InvalidRuleException::encodingUnsupported('bio'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "encoding" of a rule on field "bio" must be a charset htmlspecialchars() supports.'];
        yield 'searchEmpty' => [static fn(): Throwable => InvalidRuleException::searchEmpty('name'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "search" of a rule on field "name" must be a non-empty string.'];
        yield 'padSideInvalid' => [static fn(): Throwable => InvalidRuleException::padSideInvalid('code'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "side" of a rule on field "code" must be left, right or both.'];
        yield 'padEmpty' => [static fn(): Throwable => InvalidRuleException::padEmpty('code'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "pad" of a rule on field "code" must be a non-empty string.'];
        yield 'roundModeInvalid' => [static fn(): Throwable => InvalidRuleException::roundModeInvalid('price'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "mode" of a rule on field "price" must be round, ceil or floor.'];
        yield 'timezoneInvalid' => [static fn(): Throwable => InvalidRuleException::timezoneInvalid('createdAt'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "timezone" of a rule on field "createdAt" must be a time zone identifier.'];
        yield 'patternInvalid' => [static fn(): Throwable => InvalidRuleException::patternInvalid('slug'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "pattern" of a rule on field "slug" must be a regular expression that compiles.'];
        yield 'maxBelowSuffix' => [static fn(): Throwable => InvalidRuleException::maxBelowSuffix('bio'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "max" of a rule on field "bio" must be at least the length of the suffix.'];
        yield 'purifyKeepsNoTag' => [static fn(): Throwable => InvalidRuleException::purifyKeepsNoTag('bio'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "allowed" of a rule on field "bio" must be absent: html_purify keeps no tag; use strip_tags to keep some.'];
        yield 'minAboveMax' => [static fn(): Throwable => InvalidRuleException::minAboveMax('age'), SanitizerCode::InvalidRuleParameter, Configuration::class, 'The parameter "min" of a rule on field "age" must be at most "max".'];
        yield 'parameterNotTaken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'bio', ruleName: 'string.truncate', known: ['max', 'suffix']), SanitizerCode::UnknownRuleParameter, Configuration::class, 'The rule "string.truncate" on field "bio" was given a parameter it does not take; it takes "max", "suffix".'];
        yield 'parameterNotTaken, none taken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'name', ruleName: 'string.lower_case', known: []), SanitizerCode::UnknownRuleParameter, Configuration::class, 'The rule "string.lower_case" on field "name" was given a parameter it does not take; it takes no parameters.'];
        yield 'named arguments' => [static fn(): Throwable => InvalidRuleException::namedArguments('Sanitize', ['max']), SanitizerCode::NamedAttributeArguments, Configuration::class, "#[Sanitize] takes no named arguments (max); pass parameters as ['alias', ['parameter' => value]]."];
        yield 'invalid binding' => [static fn(): Throwable => ConfigurationException::invalidBinding('App\\Service', 'string'), SanitizerCode::InvalidBinding, Configuration::class, 'The container resolves "App\\\\Service" to string, which is not an instance of it.'];
        yield 'unsupported input' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), SanitizerCode::UnsupportedInput, Validation::class, 'The sanitization processor expects an array of fields, string given.'];
    }

    /**
     * @param Closure(): Throwable $build
     * @param class-string         $family
     */
    #[Test]
    #[DataProvider('exceptions')]
    public function eachExceptionCarriesItsCodeFamilyAndMessage(Closure $build, SanitizerCode $code, string $family, string $message): void
    {
        $exception = $build();
        self::assertInstanceOf(SanitizerException::class, $exception);
        self::assertInstanceOf($family, $exception);
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame("[SAN_{$code->value}] {$message}", $exception->getMessage());
    }

    /**
     * What a handler reads instead of the message (Specification 4.8.1 §8.4; ADR-010).
     *
     * @return iterable<string, array{Closure(): Throwable, array<string, mixed>}>
     */
    public static function failureData(): iterable
    {
        yield 'duplicateAlias' => [static fn(): Throwable => InvalidRuleException::duplicateAlias('trim'), ['alias' => 'trim']];
        yield 'unknownAlias' => [static fn(): Throwable => InvalidRuleException::unknownAlias('trim'), ['alias' => 'trim']];
        yield 'emptyAlias' => [static fn(): Throwable => InvalidRuleException::emptyAlias(), []];
        yield 'missingParameter' => [static fn(): Throwable => InvalidRuleException::missingParameter('code', 'length'), ['field' => 'code', 'parameter' => 'length']];
        yield 'missingBounds' => [static fn(): Throwable => InvalidRuleException::missingBounds('age'), ['field' => 'age']];
        yield 'rulesNotAList' => [static fn(): Throwable => InvalidRuleException::rulesNotAList('a.b'), ['field' => 'a.b']];
        yield 'ruleMalformed' => [static fn(): Throwable => InvalidRuleException::ruleMalformed('a.b'), ['field' => 'a.b']];
        yield 'ruleNameMissing' => [static fn(): Throwable => InvalidRuleException::ruleNameMissing('a.b'), ['field' => 'a.b']];
        yield 'ruleParametersNotAMap' => [static fn(): Throwable => InvalidRuleException::ruleParametersNotAMap('a.b'), ['field' => 'a.b']];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidRuleException::parameterNotAnInteger(field: 'code', parameter: 'length', givenType: 'string'), ['field' => 'code', 'parameter' => 'length', 'givenType' => 'string']];
        yield 'parameterNotANumber' => [static fn(): Throwable => InvalidRuleException::parameterNotANumber(field: 'age', parameter: 'min', givenType: 'string'), ['field' => 'age', 'parameter' => 'min', 'givenType' => 'string']];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidRuleException::parameterNotAString(field: 'bio', parameter: 'suffix', givenType: 'int'), ['field' => 'bio', 'parameter' => 'suffix', 'givenType' => 'int']];
        yield 'parameterNotABoolean' => [static fn(): Throwable => InvalidRuleException::parameterNotABoolean(field: 'name', parameter: 'strict', givenType: 'string'), ['field' => 'name', 'parameter' => 'strict', 'givenType' => 'string']];
        yield 'parameterNotAnArray' => [static fn(): Throwable => InvalidRuleException::parameterNotAnArray(field: 'tags', parameter: 'values', givenType: 'string'), ['field' => 'tags', 'parameter' => 'values', 'givenType' => 'string']];
        yield 'allowedTagsInvalid' => [static fn(): Throwable => InvalidRuleException::allowedTagsInvalid(field: 'bio', givenType: 'int'), ['field' => 'bio', 'parameter' => 'allowed', 'givenType' => 'int']];
        yield 'encodingUnsupported' => [static fn(): Throwable => InvalidRuleException::encodingUnsupported('bio'), ['field' => 'bio', 'parameter' => 'encoding']];
        yield 'searchEmpty' => [static fn(): Throwable => InvalidRuleException::searchEmpty('name'), ['field' => 'name', 'parameter' => 'search']];
        yield 'padSideInvalid' => [static fn(): Throwable => InvalidRuleException::padSideInvalid('code'), ['field' => 'code', 'parameter' => 'side']];
        yield 'padEmpty' => [static fn(): Throwable => InvalidRuleException::padEmpty('code'), ['field' => 'code', 'parameter' => 'pad']];
        yield 'roundModeInvalid' => [static fn(): Throwable => InvalidRuleException::roundModeInvalid('price'), ['field' => 'price', 'parameter' => 'mode']];
        yield 'timezoneInvalid' => [static fn(): Throwable => InvalidRuleException::timezoneInvalid('createdAt'), ['field' => 'createdAt', 'parameter' => 'timezone']];
        yield 'patternInvalid' => [static fn(): Throwable => InvalidRuleException::patternInvalid('slug'), ['field' => 'slug', 'parameter' => 'pattern']];
        yield 'maxBelowSuffix' => [static fn(): Throwable => InvalidRuleException::maxBelowSuffix('bio'), ['field' => 'bio', 'parameter' => 'max']];
        yield 'purifyKeepsNoTag' => [static fn(): Throwable => InvalidRuleException::purifyKeepsNoTag('bio'), ['field' => 'bio', 'parameter' => 'allowed']];
        yield 'minAboveMax' => [static fn(): Throwable => InvalidRuleException::minAboveMax('age'), ['field' => 'age', 'parameter' => 'min']];
        yield 'parameterNotTaken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'bio', ruleName: 'string.truncate', known: ['max', 'suffix']), ['field' => 'bio', 'ruleName' => 'string.truncate', 'known' => ['max', 'suffix']]];
        yield 'parameterNotTaken, none taken' => [static fn(): Throwable => InvalidRuleException::parameterNotTaken(field: 'name', ruleName: 'string.lower_case', known: []), ['field' => 'name', 'ruleName' => 'string.lower_case']];
        yield 'namedArguments' => [static fn(): Throwable => InvalidRuleException::namedArguments(attribute: 'Sanitize', names: ['max']), ['attribute' => 'Sanitize', 'names' => ['max']]];
        yield 'invalidBinding' => [static fn(): Throwable => ConfigurationException::invalidBinding(id: 'App\\Service', type: 'array'), ['serviceId' => 'App\\Service', 'resolvedType' => 'array']];
        yield 'notAnArray' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), ['givenType' => 'string']];
    }

    /**
     * @param Closure(): Throwable $build
     * @param array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('failureData')]
    public function eachFailureCarriesItsData(Closure $build, array $data): void
    {
        $failure = $build();
        $carried = [];

        foreach (new \ReflectionObject($failure)->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $value = $property->getValue($failure);

            if ($property->getDeclaringClass()->getName() === $failure::class && null !== $value && '' !== $value && [] !== $value) {
                $carried[$property->getName()] = $value;
            }
        }

        self::assertSame($data, $carried);
    }

    #[Test]
    public function theFactoriesThatTakeATextOrRepeatAParameterAreDeprecated(): void
    {
        foreach (['invalidDefinition', 'invalidParameter', 'unknownParameter'] as $method) {
            self::assertMatchesRegularExpression('/@deprecated 3\.1\.0 Removed in 4\.0\.0/', (string) new \ReflectionMethod(InvalidRuleException::class, $method)->getDocComment(), $method);
        }
    }

    #[Test]
    public function theInheritedConstructorsAreDeprecated(): void
    {
        foreach ([ConfigurationException::class, InvalidRuleException::class, UnsupportedInputException::class] as $class) {
            self::assertMatchesRegularExpression('/@deprecated 3\.1\.0 Private in 4\.0\.0/', (string) new \ReflectionMethod($class, '__construct')->getDocComment(), $class);
        }
    }

    #[Test]
    public function theCodeTableNamesItsPrefixAndBlock(): void
    {
        self::assertSame('SAN', SanitizerCode::prefix());
        self::assertSame([3300, 3399], [SanitizerCode::block()->first, SanitizerCode::block()->last]);
    }
}
