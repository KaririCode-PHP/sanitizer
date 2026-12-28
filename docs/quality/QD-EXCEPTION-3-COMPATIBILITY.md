# Exception 3 compatibility evidence

Historical record. From 3.3.0 on, the package requires `kariricode/exception` ^3.0 only.

Candidate scope: dependency compatibility only; the production source,
benchmark workload, instruction baseline and tolerance are unchanged.
Base: `bb93162f0d69af4d82d276f3ee66868ba7c74390`.
The conformance assertion is updated to match the stated dependency range.

DevKit 1.14.2, PHAR SHA-256
`e327eee05cedd853e5a043468ea4ba194b322067cb03e8df3648e28e92eba637`.
Specification 4.10.3 is the current engineering reference; the package's
existing admission declaration remains unchanged pending full admission.

| Check | Locked Contract 2.16.0 / Exception 2.1.10 | Released Contract 2.17.3 / Exception 3.0.0 |
|---|---:|---:|
| PHPUnit, PHP 8.4.29, no skips | 455 tests / 4,562 assertions | 455 tests / 4,580 assertions |
| PHPStan (max) | Pass | Pass |
| Psalm (level 1) | Pass | Pass |
| Composer audit (runtime lock) | No advisories | No advisories |

The newer resolution uses the signed release sources
`164b0efea7bbc49ad2a3996403176c5dca50af55` (Contract) and
`23537b11467fea7427a03f821bc7e99fbe394862` (Exception).
The existing dependency lock is retained to exercise the older resolution.

Performance: official PHP 8.4.28, Valgrind 3.24.0, DevKit Cachegrind;
the unchanged 1% tolerance applies to both OPcache and JIT.

| Mode | Baseline | Both resolutions | Change |
|---|---:|---:|---:|
| OPcache | 183,881,092 | 177,603,085 | -3.41% |
| JIT | 151,705,413 | 147,789,416 | -2.58% |

Both lanes pass; garbage collections: zero. Style, complexity (217
methods, zero accepted breaches), performance audit (60 files, no
findings), documentation validation and three executable examples pass.
The existing Specification declaration warning is retained. Hosted CI and
full G1–G6 admission are distinct from this compatibility evidence.
