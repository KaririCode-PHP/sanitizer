# QD-V4110-COMPLIANCE: kariricode/sanitizer

Quality record of version 3.3.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`7c19b9c66`](https://github.com/KaririCode-PHP/sanitizer/commit/7c19b9c66d5ef118c583eb7c49a6b2d6afa35550),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 86 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 222 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 61 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | sanitizer-sanitize: 178,020,843 opcache (-3.19%), 146,710,166 jit (-3.29%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 543 tests, 4,768 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 100.00% (595 of 595), domain 100.00% (430 of 430); branches: 97.19% (622 of 640), domain 97.33% (546 of 561) (a lower bound: 3 tests with texts of up to millions of bytes left out of the branch count) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 98%, 849 mutants, 9 not detected | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 41 tests, 3,720 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 79 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 33 run, 3 illustrative | pass |

## Reproduction

[CI run 52389843488](https://github.com/KaririCode-PHP/sanitizer/actions/runs/52389843488) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`7c19b9c66d5ef118c583eb7c49a6b2d6afa35550`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | An earlier review read the README, SECURITY.md, the specifications and the changelog against the code, and its corrections about clamp are in place. This review read every change since then and the whole 3.3.0 section of the changelog; the version, the supported versions and the required kariricode/exception ^3.0 agree in all documents, and the sentence on who has to change code for Exception 3 was corrected. |
| G3: a manual review for P0 issues | Accepted, no P0 | An earlier review gave to_int about 3,800 hostile texts with a memory limit of 128 MB, compared 300,000 ordinary numbers with 3.2.1 and found no critical defect. No code under src/ has changed since then. This review found no use of the exception classes that Exception 3.0 replaced, ran the 68 exception tests with Exception 3.0.1, and cleaned 23 kinds of hostile text of 200 and 800 KB with strip_tags and html_purify: the time grew in step with the size, to 31 ms at most. |
| G4: the declared levels have evidence | Accepted | An earlier review checked the ASVS 5.0 level 2 table of SECURITY.md against code and tests; neither the table nor the code has changed since. This review ran the 41 conformance tests, which check the ARFA 1.3 level 1 rules and the declarations in composer.json: all passed. |

The decision covers the commits after that revision as well: they add 4 corrections of documents in the reviewer's own words and this record,
and change nothing else.

The review does not cover the figures of the quality gates, which the quality record states separately. clamp still reads text with a fraction, an exponent or a leading zero, or beyond the integer range, through a float; the README and SECURITY.md say so. to_int leaves the last few hundred integers below the maximum as text when they are written with a point or an exponent, so no digit is lost. Text such as '1e-400', which 3.2.1 turned into 0, now stays unchanged.
