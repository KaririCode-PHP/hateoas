# QD-V4111-COMPLIANCE: kariricode/hateoas

Quality record of version 3.2.1 against KaririCode Specification 4.11.1 (§29.4).
The gates ran on 2026-12-29 on revision [`48b04fe1a`](https://github.com/KaririCode-PHP/hateoas/commit/48b04fe1a46158ad5bcf79266a68335ba7fe272e),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.1; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 68 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 201 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 45 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | hateoas-hal: 487,564,839 opcache (-3.73%), 406,139,295 jit (-2.83%); hateoas-jsonapi: 343,910,151 opcache (-3.14%), 287,759,976 jit (-2.39%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 686 tests, 1,851 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 98.82% (671 of 679), domain 100.00% (511 of 511); branches: 94.55% (832 of 880), domain 94.04% (742 of 789) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 100%, 1,142 mutants | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 35 tests, 423 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 136 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 7 checks passed, 1 warning | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 50 run, 0 illustrative | pass |

The one warning of `kcode spec:check` says that this DevKit carries the rules of Specification 4.11.0. Version 4.11.1
changes no rule for this library: it adds the transition to Contract 3.0 (§32.4) and says how that package proves that
mutation does not apply to it.

## Reproduction

[CI run 52594485952](https://github.com/KaririCode-PHP/hateoas/actions/runs/52594485952) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-29, on revision
`48b04fe1a46158ad5bcf79266a68335ba7fe272e`. The reviewer is an AI agent (Claude) that wrote
none of the changes, apart from the wording of the corrections it asked for. Another such agent had
reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | Every changed sentence was compared with the code and with runs of 1.0.0, 2.0.0, 3.2.0 and this commit under the tracing JIT. The changelog said that the fault needs 127 variables, which is no safe bound, and did not name the affected releases; the decision holds with the corrected entry that this review handed in. |
| G3: a manual review for P0 issues | Accepted, no P0 | The one changed line was read. The script of its new test fails on 3.2.0 and passes on this commit, on PHP 8.4.21 with the tracing JIT, and so do processes that share the OPcache. No other call in src/ passes a result variable by name to a function without its leading backslash. |
| G4: the declared levels have evidence | Accepted | The change adds no type, no dependency and no state, so ARFA level 1 and ASVS level 1 still fit. The rows on links and templates (V1.2.1 and V1.2.2) stay true, because the change does not touch how a value is encoded. |

The decision covers the commits after that revision as well: they add one correction of documents in the reviewer's own words and this record,
and change nothing else.

The review ran on PHP 8.4.21 for Linux, in single processes and in processes that share the OPcache, as the workers of a PHP-FPM pool do; PHP-FPM itself was not started. It did not repeat the whole test suite, the mutation tests or the benchmarks. Of the affected releases, 1.0.0, 2.0.0 and 3.2.0 were run; the others hold the same line. Links that an affected PHP already made, and that a cache or a client kept, do not change with the update.
