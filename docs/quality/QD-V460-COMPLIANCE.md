# QD-V460-COMPLIANCE: kariricode/hateoas

Quality record against KaririCode Specification 4.6.0 (§29.4), written from
the CI run of the pull request that became 1.0.0, on 2026-12-16: every
command below ran on PHP 8.4.28 with KaririCode Devkit 1.8.0 (`kcode.phar`, SHA-256
`ceb1ad0875cf3ddeea85d073d5339d8b768903a0b3b40a8b9b3ce059338d025d`), the
tools locked in `devkit.lock` and the runtime locked in `composer.lock`
(kariricode/exception 2.1.8, kariricode/contract 2.16.0; for the suites
kariricode/router 4.2.1). CI repeats the gates on PHP 8.4 and the suites on
PHP 8.5 with the lowest dependencies. The component version is the first
release (1.0.0).

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.6.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 38 files that can be fixed | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors | pass |
| Complexity | `composer complexity` | §13 budgets | 101 methods within the §13 budgets of the Specification 4.6.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 22 file(s), 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `kcode perf:cachegrind` | the declared benchmarks against their baseline | none declared: the README states no performance number | not applicable |
| Tests | `composer test` | every suite passes, none skipped; failOn* set | 540 tests, 1045 assertions (unit, with the 270 cases of uritemplate-test, and conformance) | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | 727 mutants: 727 killed, 0 escaped; MSI 100%, covered MSI 100%, mutation code coverage 100% | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory in the runtime or the toolchain; secret-scan: 0 finding(s); self-test ok | pass |
| Specification | `kcode spec:check` | 0 failed | passed (8 passed, 0 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 8 examples: 8 passed, 0 failed, 0 illustrative not run | pass |
| SBOM | `composer sbom` | a CycloneDX 1.5 document | 115 components (2 runtime, 1 development, 112 toolchain), 0 unresolved requirements | pass |

PHPStan and Psalm run without a baseline, and the complexity baseline
(`tools/complexity-baseline.json`) and the `perf:audit` baseline are empty.
Mutation testing runs over the unit suite. No mutant escapes: the ones
that escaped while the suite was written pointed at redundant code, which
was removed, or at missing cases, which were added.

## The formats

| Format | Edition | Checked by |
|---|---|---|
| URI Template | RFC 6570, levels 1–4 | the uritemplate-test suite at commit `4171dac22aa67fc710b3f6df308a50bd08552986`: 270 cases, the negative ones refused (`UriTemplateTest`) |
| Web Linking | RFC 8288 | relation grammar, targets and attributes (`LinkTest`); the `Link` header (`LinkHeaderTest`) |
| HAL | draft-kelly-json-hal-11 | `HalRendererTest`, `CurieTest` |
| JSON:API | 1.1 | `JsonApiRendererTest` |

## Lowest dependencies

`composer update --prefer-lowest` resolves kariricode/exception 2.1.8,
kariricode/contract 2.14.1 and kariricode/router 4.2.0; the suites pass on
them on PHP 8.5.13 (540 tests, 1045 assertions).

## Reproduction

CI repeats every row above on each push to `main` and on pull requests.
The run of pull request #1, at commit
`001b4e12653c9bbeff27f9bd65c806bbf12d567c`, passed every job:
[run 49943617867](https://github.com/KaririCode-PHP/hateoas/actions/runs/49943617867).
The first run of `main`, at commit `1b288e5460f176d0b5a60b2c87fba8d871f3501e`
(the merge of pull request #1), is
[run 49944490185](https://github.com/KaririCode-PHP/hateoas/actions/runs/49944490185).

## Not automated

Open, not scored (E-006):

- G2: the content criteria C1–C5 of the documentation, beyond the examples
  that run.
- G3: a manual review for P0 issues.
- The coverage floors of §19.5: CI does not publish a coverage report.

## Open items

| Item | Owner |
|---|---|
| Signed tag for the release (§32.2) | author |
