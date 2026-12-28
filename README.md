# KaririCode Sanitizer

[![CI](https://github.com/KaririCode-PHP/sanitizer/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/sanitizer/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/sanitizer)](https://packagist.org/packages/kariricode/sanitizer)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%202-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.8.1-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.8.1)

Sanitizes data with 33 rules, Brazilian documents included, per field or through attributes, recording every change.

Rule-based data sanitization for PHP 8.4: 33 built-in rules — strings,
HTML, numbers, types, dates, filters and Brazilian document formats,
the alphanumeric CNPJ included — applied to arrays by a rule map or to
readonly DTOs by `#[Sanitize]` attributes. Rules run in order, every
change is recorded, nested fields stay nested, and a value a rule cannot
use passes untouched for the validator to judge; a rule written down
wrongly is the application's mistake and throws a coded exception.

## Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Rule maps](#rule-maps)
- [The rules](#the-rules)
- [Attributes](#attributes)
- [Results](#results)
- [Integrations](#integrations)
- [Limits](#limits)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Features

- **33 rules** in seven groups: string, HTML, numeric, type, date,
  filter, Brazilian (SPEC-002).
- **Chained rules, recorded changes** — each rule receives the previous
  one's output; every change is a `FieldModification` (field, rule,
  before, after) in an immutable result (ADR-002).
- **Rule maps** — an alias (`'trim'`), a rule instance, or
  `[alias or rule, parameters]`; fields by dotted path
  (`'address.city'`), written back where they were read; absent fields
  are not created.
- **Attributes** — `#[Sanitize]` on a DTO, read through the
  kariricode/contract `PropertyInspector` and written into a **copy**
  through the `PropertyChangeApplier`, so readonly DTOs work and the
  original is never modified; kariricode/property-inspector 3
  implements both (ADR-003).
- **Safe by construction** — `html_purify` decodes before it strips, so
  encoded markup cannot come back as markup; `strip_tags` removes script
  and style content; conversions never lose information; Unicode
  direction overrides are removed (ADR-005, ADR-008).
- **Strict parameters** — a missing length, a misspelled parameter
  name or charset, a pattern that does not compile throw
  `InvalidRuleException` with a SAN code, whatever the input (ADR-004,
  ADR-009).
- **Integrations** — a kariricode/contract `Processor` and `Sanitizer`
  for pipelines, a `ServiceProvider` for containers, an observer that
  receives start and completion events (ADR-006).
- **No dependencies** beyond kariricode/contract and
  kariricode/exception.

## Requirements

PHP 8.4 or later.
The package accepts kariricode/contract ^2.13 and kariricode/exception
^2.0.3 or ^3.0. The compatibility candidate has been tested with the
locked 2.x resolution and the released Exception 3.0.0 / Contract 2.17.3
resolution; see the [compatibility record](docs/quality/QD-EXCEPTION-3-COMPATIBILITY.md).

## Installation

```bash
composer require kariricode/sanitizer
composer require kariricode/property-inspector   # only for #[Sanitize] on objects
```

## Usage

```php
<?php

declare(strict_types=1);

use KaririCode\Sanitizer\Core\SanitizerEngine;

require 'vendor/autoload.php';

$engine = new SanitizerEngine();

$result = $engine->sanitize(
    [
        'email' => '  Ana.Silva@Example.COM ',
        'name' => "  ana   maria\tsilva ",
        'bio' => '<p>Dev &lt;script&gt;alert(1)&lt;/script&gt;no Cariri</p>',
        'cnpj' => '12abc34501de35',
        'age' => '42',
        'address' => ['cep' => '63100000'],
    ],
    [
        'email' => ['email_filter'],
        'name' => ['normalize_whitespace', 'capitalize'],
        'bio' => ['html_purify', ['truncate', ['max' => 140]]],
        'cnpj' => ['format_cnpj'],
        'age' => ['to_int'],
        'address.cep' => ['format_cep'],
        'phone' => ['digits_only'],
    ],
);

echo json_encode($result->sanitized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
```

```json
{
    "email": "ana.silva@example.com",
    "name": "Ana Maria Silva",
    "bio": "Dev no Cariri",
    "cnpj": "12.ABC.345/01DE-35",
    "age": 42,
    "address": {
        "cep": "63100-000"
    }
}
```

The encoded script in `bio` is decoded and removed with its content;
`phone` is not in the input, so it is not created.
`$result->modifiedFields()` lists the six fields that changed, and
`$result->modificationsFor('name')` the two steps of `name`.

## Rule maps

A rule map lists, per field, the rule definitions to apply in order:

| Definition | Example |
|---|---|
| alias | `'trim'` |
| rule instance | `new HtmlPurifyRule()` |
| alias with parameters | `['truncate', ['max' => 140, 'suffix' => '…']]` |
| rule with parameters | `[new ClampRule(), ['min' => 1, 'max' => 99]]` |

Field names are dotted paths into nested arrays; a key that contains
dots itself is matched first. Every definition is checked before the
data is read, so a misspelled alias or parameter name throws even for a
field this input lacks:

```php
// illustrative — shows the exception a misspelled parameter throws
$engine->sanitize(['bio' => '…'], ['bio' => [['truncate', ['maxLength' => 10]]]]);
// InvalidRuleException: [SAN_3307] The rule "string.truncate" on field "bio"
// was given a parameter it does not take; it takes "max", "suffix".
```

Register your own rules under an alias:

```php
use KaririCode\Sanitizer\Contract\DeclaresParameters;
use KaririCode\Sanitizer\Contract\SanitizationContext;
use KaririCode\Sanitizer\Contract\SanitizationRule;

final readonly class CollapseDashesRule implements SanitizationRule, DeclaresParameters
{
    public function sanitize(mixed $value, SanitizationContext $context): mixed
    {
        $dash = $context->stringParameter('dash', '-');

        return is_string($value) ? preg_replace('/-{2,}/', $dash, $value) ?? '' : $value;
    }

    public function name(): string
    {
        return 'app.collapse_dashes';
    }

    public function parameterNames(): array
    {
        return ['dash'];
    }
}

$engine->registry->register('collapse_dashes', new CollapseDashesRule());
```

`DeclaresParameters` is optional: with it, the engine refuses any
parameter name but `dash` in this rule's definitions, as it does for the
built-in rules; without it, the rule receives whatever parameters the
map gives.

## The rules

| Group | Aliases |
|---|---|
| String | trim, lower_case, upper_case, capitalize, slug, truncate, normalize_whitespace, normalize_line_endings, pad, replace, regex_replace, strip_non_printable |
| Html | strip_tags, html_encode, html_decode, html_purify, url_encode |
| Numeric | to_int, to_float, clamp, round |
| Type | to_bool, to_string, to_array |
| Date | normalize_date, timestamp_to_date |
| Filter | digits_only, alpha_only, alphanumeric_only, email_filter |
| Brazilian | format_cpf, format_cnpj, format_cep |

[SPEC-002](docs/spec/SPEC-002-rule-reference.md) lists each rule's
parameters and output. Points worth knowing:

- `html_purify` makes text out of HTML; its output still needs
  `htmlspecialchars()` (or `html_encode`) where you write it into a
  page. Rich text that must keep markup needs an HTML sanitizer library
  (ADR-005).
- `to_int` converts "42", 42.0 and "1e3" and leaves "12.9" alone; round
  first if you mean to round (ADR-008).
- `normalize_date` reads strictly: 31/02/2026 and "28/11/2026 " come back
  unchanged instead of becoming another day.
- `format_cnpj` keeps letters (IN RFB nº 2.229/2024); the formatters do
  not check digits — validate with kariricode/validator.
- `email_filter` keeps ASCII only, as FILTER_SANITIZE_EMAIL does.

## Attributes

```php
// illustrative — needs kariricode/property-inspector, the suggested implementation of the Inspection ports
use KaririCode\PropertyInspector\Core\ReflectionChangeApplier;
use KaririCode\PropertyInspector\Core\ReflectionPropertyInspector;
use KaririCode\Sanitizer\Attribute\Sanitize;
use KaririCode\Sanitizer\Core\AttributeSanitizer;

final readonly class SignUp
{
    public function __construct(
        #[Sanitize('trim', 'lower_case')]
        public string $email,
        #[Sanitize('normalize_whitespace', 'capitalize')]
        public string $name,
        #[Sanitize('html_purify', ['truncate', ['max' => 160]])]
        public string $bio = '',
        #[Sanitize('format_cnpj')]
        public ?string $cnpj = null,
    ) {}
}

$sanitizer = new AttributeSanitizer($engine, new ReflectionPropertyInspector(), new ReflectionChangeApplier());

$sanitized = $sanitizer->sanitize($signUp);
$clean = $sanitized->object;      // a new SignUp; $signUp is unchanged
$sanitized->result;               // the SanitizationResult, with the record of changes
```

`#[Sanitize]` takes positional definitions only; named arguments throw.
Only properties whose value changed are written into the copy; when
nothing changed, `$sanitized->object` is the original instance. The
copy is built without running the constructor, so validate the copy.

## Results

`SanitizationResult` holds `original`, `sanitized` and `modifications`:
`get('address.cep')`, `wasModified()`, `isFieldModified()`,
`modifiedFields()`, `modificationsFor()`, `modificationCount()`.
It implements the kariricode/contract `Core\Result\SanitizationResult` (contract 2.13), so
a consumer reads `$sanitized` without depending on this package.

```php
use KaririCode\Sanitizer\Configuration\SanitizerConfiguration;
use KaririCode\Sanitizer\Core\SanitizerEngine;

$engine = new SanitizerEngine(configuration: new SanitizerConfiguration(trackModifications: false));
```

Without tracking, values are sanitized the same and no
`FieldModification` is kept — useful for bulk imports of large values.

## Integrations

```php
// illustrative — needs kariricode/processor-pipeline and the other processors of the pipeline
use KaririCode\ProcessorPipeline\Core\Pipeline\Pipeline;
use KaririCode\Validator\Integration\ValidationProcessor;

// kariricode/processor-pipeline 2, or anything that takes a contract Processor:
// clean first, then validate the clean value
$pipeline = new Pipeline([
    new SanitizationProcessor($engine, ['email' => ['trim', 'lower_case']]),
    new ValidationProcessor($validator, ['email' => ['required', 'email']]),
]);
$clean = $pipeline->process(['email' => '  Ana@Example.COM ']);   // ['email' => 'ana@example.com']

// a kariricode/contract container
(new SanitizerServiceProvider())->register($container);

// events, for logs and metrics
$engine = new SanitizerEngine(observer: static fn (object $event) => $dispatcher->dispatch($event));
```

The processor returns the sanitized array; in a processor-pipeline, a
stage that throws reaches the caller as `PipelineExecutionException`
with the stage's exception as `getPrevious()`. The provider binds the
registry, the engine and the `AttributeSanitizer` (bind a
`PropertyInspector` and a `PropertyChangeApplier` for it). The observer
receives a `SanitizationStartedEvent` (field paths) and a
`SanitizationCompletedEvent` (result, duration in ms); the result holds
the input, so redact it before logging.

kariricode/framework 6.1 boots `SanitizerServiceProvider` without being told: the
package declares it under `extra.kariricode.providers` of its
composer.json, and `PackageManifest` reads it from the installed
packages. An application that needs another configuration passes its own
instance to `PackageManifest::providers()`, which takes the place of the
declared one.

## Limits

- `html_purify` turns HTML into text: it keeps no tag, so it is not a rich-text allow-list sanitizer; output meant to stay HTML needs one ([ADR-005](docs/adr/ADR-005-html-rules-and-xss.md)).
- Rule definitions are resolved on every call; there is no compiled plan, so the cost grows with the number of rules ([ADR-001](docs/adr/ADR-001-rules-registry-and-definitions.md)).
- A typo in the rules of a field that is rarely present breaks every call, not only the calls that carry the field ([ADR-001](docs/adr/ADR-001-rules-registry-and-definitions.md)).
- Attributes need an implementation of the Inspection ports, such as kariricode/property-inspector ([ADR-003](docs/adr/ADR-003-attributes-through-the-inspection-ports.md)).

## Errors

Input never makes a rule throw. Exceptions are for mistakes in the
rules and for the processor's input type; every exception implements
`SanitizerException` and carries a code from SAN 3300–3399:

| Code | Exception | Family | Meaning |
|---|---|---|---|
| 3301–3307 | InvalidRuleException | Configuration | duplicate or unknown alias, malformed definition, missing or invalid parameter, named attribute arguments, a parameter the rule does not take |
| 3320 | ConfigurationException | Configuration | a container binding of the wrong type |
| 3340 | UnsupportedInputException | Validation | the processor received something other than an array |

Messages name fields, rules, parameters and types, never values. Each
named constructor states one rule and sets typed data that a handler
reads instead of the message: `$field`, `$parameter`, `$givenType`,
`$ruleName`, `$known`, `$alias`, `$serviceId`… (ADR-010).

## Conformance

This revision declares KaririCode Specification 4.8.1, ARFA 1.3 level 1 and ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`). Its quality record, measured on the CI run of the revision, is [QD-V480-COMPLIANCE](docs/quality/QD-V480-COMPLIANCE.md); the records of earlier versions stay in [docs/quality](docs/quality).

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.8.1 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 2 |
| Error codes | SAN 3300–3399 |

### Quality gates

| Gate | Result |
|---|---|
| Tests | unit, integration and conformance suites; 100 % of lines covered |
| Static analysis | PHPStan level max (strict and PHPUnit rules), Psalm error level 1 |
| Mutation testing | MSI recorded in [QD-V480](docs/quality/QD-V480-COMPLIANCE.md) |
| Instruction counts | the sanitization lane within 1% of its baseline (§13.4) |
| Complexity | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4, cognitive ≤ 15 |

The gates run through KaririCode Devkit (`kcode`); see
[CONTRIBUTING.md](CONTRIBUTING.md). Design decisions are in
[docs/adr](docs/adr), the specification in [docs/spec](docs/spec).

## Compatibility

The 29 public types tagged `@api` are covered: within 3.x, a release does not remove or rename a type, a public method, a public property, a constant or an enum case, and does not change a signature in a way that breaks a caller (KaririCode Specification 4.8.1 §32.3). The 31 types tagged `@internal` are implementation: other packages do not use them, and they may change in any release. Message texts, performance and cache or serialized formats are not part of the promise.

## Development

The tools come from
[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`); nothing
is in `require-dev`.

```bash
composer install   # the runtime dependencies
kcode init         # the toolchain pinned in devkit.php, into .kcode/
composer check     # every gate: style, static analysis, complexity, tests, mutation
composer test      # the test suites
composer mutation  # mutation testing
composer security  # Composer audit and the secret scan
composer perf-cachegrind  # the instructions of a sanitization, where Valgrind is installed (ADR-010)
composer sbom      # CycloneDX SBOM
```

## Documentation

- [SPEC-001: KaririCode\Sanitizer 2.1 — The Engine](docs/spec/SPEC-001-sanitization-engine.md)
- [SPEC-002: KaririCode\Sanitizer 2.1 — Rule Reference](docs/spec/SPEC-002-rule-reference.md)
- [Architecture decision records](docs/adr) (10)
- [QD-V480-COMPLIANCE: kariricode/sanitizer](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/sanitizer](docs/quality/QD-V460-COMPLIANCE.md)
- [QD-V433-COMPLIANCE: kariricode/sanitizer 2.1.0](docs/quality/QD-V433-COMPLIANCE.md)
- [KaririCode\Sanitizer — Documentation](docs/README.md)

## Security

Sanitizing is not validating: clean first, then validate the clean
value, and encode at output for the context you write into. See
[SECURITY.md](SECURITY.md) for the threat model and the ASVS 5.0
mapping.

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/sanitizer/issues); pull
requests must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
