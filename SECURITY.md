# Security Policy — kariricode/sanitizer

Part of the KaririCode Framework. Security baseline: OWASP ASVS 5.0, target
level 2 (`extra.kariricode.asvs` in `composer.json`), KaririCode
Specification V4.11.0 §20–§24 and §32.

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Reporting a vulnerability

E-mail [security@kariricode.org](mailto:security@kariricode.org) with a description, the affected
version and a minimal reproduction. Do not open a public issue for
vulnerabilities.

## Risk-based remediation targets

For supported releases, a confirmed vulnerability in this package, in a runtime
dependency or in the tools that build a release is corrected within these
calendar days, counted from the day its severity is confirmed (ASVS 5.0 V15.1.1):

| Priority | Remediation target |
|---|---|
| Critical or actively exploited | Immediate triage; within 7 days |
| High | Within 30 days |
| Medium | Within 90 days |
| Low | Within 180 days |

They are targets, not guarantees. Specification §24.6 applies as well: a report is
acknowledged within 7 days and triaged within 14, in private, and disclosure is
coordinated. A stricter deadline of another policy comes first. An exception
records its reason, the mitigation, an owner and an expiry date.

## Supported Versions

| Version | Status |
|---|---|
| 3.x | Supported |
| < 3.0 | Not supported |
| 1.2.3 and earlier | Not supported; `html_purify` in 1.x turns entity-encoded markup into markup (see CHANGELOG, Fixed) |

## Threat Model

The package cleans data an application received before the application
uses it. The rules, the rule maps, the attributes and the configuration
are trusted; the data is not: its values, types, sizes and the presence
of each field come from whoever sent it. The threats are a sanitizer
that produces dangerous output from harmless-looking input, one that
silently changes what a value means, one that silently stops cleaning
because it was written down wrongly, input that makes a rule do
unbounded work, and an application that mistakes sanitized for valid
or safe in every context.

```
client ─► data ─► SanitizerEngine ─► rules (pure functions of value and parameters)
                      │                 └── misconfiguration ─► InvalidRuleException (the application's)
                      └── SanitizationResult: original, sanitized, modifications ─► validator ─► encoding at output
```

| Threat | Control in this package | Residual risk | ASVS 5.0 |
|---|---|---|---|
| Encoded markup turned into markup | `html_purify` decodes once, first, then removes `script`/`style` elements and every tag; nothing is decoded afterwards | Its output is text that may hold `<` and `&`: encode it for the output context | V1.1.1, V1.1.2 |
| Script content kept as text | `strip_tags` and `html_purify` remove `script` and `style` elements with their content | The content of an element that is never closed stays as text; tags `strip_tags` is told to allow keep their attributes (`onclick`, `javascript:`); rich text needs an HTML sanitizer library | V1.3.1 |
| Text that reads differently from what it holds | `strip_non_printable` removes C0/C1 controls, zero-width spaces, BOM and the bidirectional marks, embeddings, overrides and isolates (CVE-2021-42574) | Homoglyphs and confusable characters are not handled | V1.3.3 |
| Values whose meaning changes | Conversions only without loss (`to_int`, `to_float` for whole numbers, dates read strictly, `clamp` keeps its bounds); a value a rule cannot use passes untouched | `clamp` reads text with a fraction, an exponent or a leading zero, or beyond the integer range, through a float, and `round` reads every number through one, so `9007199254740993.0` becomes 9007199254740992: keep long identifiers as strings. A value left untouched is not validated: run the validator after the sanitizer | V2.2.1 |
| A rule that stops cleaning because of a typo | Missing or mistyped parameters, unknown aliases and charsets, patterns that do not compile and malformed definitions throw with a SAN code, whatever the input; every definition is checked before the data is read | A rule left out of the map is not detected | V2.2.1 |
| Unbounded work | Built-in patterns are linear, and `strip_tags` and `html_purify` remove `script` and `style` elements with one forward scan (`ScriptAndStyleTest::repeatedElementsDoNotRepeatTheWork`, ADR-011); when PCRE hits its backtracking limit, `regex_replace` returns the empty string instead of the input | A pattern the application gives `regex_replace` can still be slow up to that limit; bound input size at the transport | V1.3.12 |
| Long input reaching storage or other systems | `truncate` (characters, not bytes), `digits_only`, `alpha_only`, `alphanumeric_only`, `email_filter` | Limits are the application's choice | V1.3.3 |
| Values leaking through logs | Exception messages name fields, aliases and types, never values, quoted through kariricode/exception (control characters neutralized); `SanitizationStartedEvent` carries field paths only | `SanitizationCompletedEvent` and `FieldModification` hold values by design: redact before logging | V16.2.5 |
| Shared state between requests | Rules, contexts, results and the engine are immutable; objects are sanitized into copies; no static state | A registry is mutable until shared: register at boot | V15.4 |

## ASVS 5.0

Level 2 is the target. The controls above map to these tests:

| Control | Test |
|---|---|
| Decode once, before stripping | `TextRulesTest` (`html_purify:` cases, the encoded script among them) |
| Script and style content removed | `ScriptAndStyleTest`, `TextRulesTest` (`strip_tags: everything`, `html_purify: tags and scripts`), `aScriptNeverComesOutHoweverItIsWritten` |
| Invisible and direction characters removed | `TextRulesTest` (`strip_non_printable:` cases) |
| Lossless conversions, strict dates | `ValueRulesTest` (`to_int:`, `to_float:`, `clamp:`, `normalize_date:`, `timestamp_to_date:` cases, `aDateWithANulByteIsLeftAsItIs`) |
| Misconfiguration throws | `misconfiguredRulesThrow` in both rule suites (with a value of another type too), `SanitizerEngineTest::malformedDefinitionsAreRefused`, `definitionsAreCheckedEvenForFieldsTheDataLacks`, `RuleContextTest` |
| Hostile input: bounded work, or the empty string | `ScriptAndStyleTest::repeatedElementsDoNotRepeatTheWork`, `TextRulesTest::theWorkOnScriptAndStyleGrowsWithTheSizeOfTheText`, `inputPcreGivesUpOnBecomesTheEmptyString` |
| Messages without values | `ExceptionsTest` |
| Originals never modified | `AttributeSanitizerTest`, `ContactFormFlowTest::aDtoIsCleanedIntoACopyThatNeedsNoMoreCleaning` |
| No static state | the conformance rule on static properties and variables |
| No secrets committed | `kcode secret:scan` and its self-test |

The tests that inject a fault or hostile input and expect a refusal form the
group `fail-closed`: run them with `kcode test --group=fail-closed`.

## Supply Chain

- Runtime dependencies are `kariricode/contract` and
  `kariricode/exception`; `kariricode/property-inspector` is suggested.
  No network, file or process access.
- `composer.lock` is committed, resolved from Packagist with a clean
  Composer home, with no path repository.
- `composer security` validates the manifest and the lock, audits the
  runtime lock and the toolchain lock (`.kcode/composer.lock`) for
  advisories, scans the tree for secrets and runs the
  fail-closed tests.
- `composer sbom` writes a CycloneDX 1.5 document; CI keeps it as a build
  artifact.
- The toolchain is pinned in `devkit.php`; CI installs kcode with a
  verified checksum, pins every action by its full commit SHA and runs
  the dependency review on pull requests.
- Release tags are created by the maintainer (Spec V4.11.0 §32).

## Hardening checklist for applications

- Sanitize, then validate the sanitized value, then encode at output for
  the context (HTML, attribute, URL, SQL parameters); none replaces the
  others.
- Use `html_purify` for text fields that arrive with markup, and an HTML
  sanitizer library for rich text that must keep it.
- Bound the size of request bodies before sanitizing them.
- Register custom rules at boot, then share the engine.
- Redact `SanitizationCompletedEvent::$result` before writing it to logs.
- Treat `SanitizerException` from the Configuration family as a bug in
  the rule map, not as bad input.
