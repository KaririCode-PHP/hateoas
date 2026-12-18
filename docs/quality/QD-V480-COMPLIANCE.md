# QD-V480-COMPLIANCE: kariricode/hateoas

Quality record against KaririCode Specification 4.8.1 (§29.4), written from
measured runs: the CI run of `main` at `174c8d9870bc87e4809d9427d834db5d912abdb2`
(2026-12-18), [run 50246878227](https://github.com/KaririCode-PHP/hateoas/actions/runs/50246878227), on PHP 8.4.29 with
KaririCode Devkit 1.9.0 (`kcode.phar`, SHA-256
`a60e91f4e53086d371afae19967cfca9de83092665de304c2cfe7f8d24176d4b`) and the
tools locked in `devkit.lock`. The component version is 3.0.0, released from this revision.

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.8.1; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 59 files to fix | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors | pass |
| Complexity | `composer complexity` | §13 budgets | 155 methods within the §13 budgets of the Specification 4.8.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 39 file(s) in 45 ms, 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `composer perf-cachegrind` | every lane within 1% of the baseline (§13.4) | hateoas-hal 498,129,432 (opcache) and 413,453,825 (jit), hateoas-jsonapi 349,319,472 (opcache) and 291,950,167 (jit) instructions per steady pass, PHP 8.4.28, with `opcache.file_update_protection=0`; a pass serves 100 requests for a page of 20 orders (local run; ADR-007) | pass |
| Tests | `composer test` | every suite passes, none skipped; failOn* set | 588 tests, 1434 assertions (unit, with the 270 cases of uritemplate-test, and conformance) | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | covered-code MSI 100%, mutation code coverage 100%, 0 escaped | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory, secret-scan: 0 finding(s) | pass |
| Specification | `kcode spec:check` | 0 failed | passed (7 passed, 1 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 8 examples: 8 passed, 0 failed, 0 illustrative not run. | pass |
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
kariricode/contract 2.14.1 and kariricode/router 6.0.0; the suites pass on
them (588 tests, 1435 assertions, a local run on PHP 8.4.28). CI repeats it
on PHP 8.5 in the job `lowest`.

## Reproduction

CI repeats every row above on each push to `main` and on each pull request,
except the instruction counts, which need Valgrind and the PHP build of the
baseline: `composer perf-cachegrind` repeats them locally (ADR-007).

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
