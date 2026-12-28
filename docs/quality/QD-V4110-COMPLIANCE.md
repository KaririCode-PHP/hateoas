# QD-V4110-COMPLIANCE: kariricode/hateoas

Quality record of version 3.2.0 against KaririCode Specification 4.11.0 (§29.4).
The gates ran on 2026-12-28 on revision [`df2bd24cb`](https://github.com/KaririCode-PHP/hateoas/commit/df2bd24cbaf2035c7581db9621e7f1468f14f7f6),
with PHP 8.4.29, the official KaririCode DevKit 1.15.0 (`kcode.phar`, SHA-256
`27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`) and the tools locked in `devkit.lock`.
The commits after it add these results and corrections of documents, and change nothing else.

- **Status: PASS** (G1, G4 and G5)

**Standards:** Specification 4.11.0; ARFA 1.3 level 1; ASVS 5.0 level 1 (`composer.json`, `extra.kariricode`).

G6, the security gate of §24, runs on the exact commit of the release, so its result cannot be
in this file: the GitHub release carries its evidence.

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Static analysis | `composer phpstan` | level max, no error, no baseline | no error | pass |
| Code style | `composer cs-check` | no file to fix (`@PER-CS3x0`) | 0 of 68 files | pass |
| Complexity | `composer complexity` | budgets of §13, cognitive complexity included | 201 methods within the budgets, 0 accepted | pass |
| Algorithmic cost | `composer perf-audit` | no finding outside the baseline (§13.3) | 45 files, 0 findings, 0 accepted | pass |
| Instruction counts | `composer perf-cachegrind` | each lane within 1% of its baseline (§13.4) | hateoas-hal: 490,412,839 opcache (-3.17%), 407,745,298 jit (-2.44%); hateoas-jsonapi: 343,910,151 opcache (-3.14%), 287,759,976 jit (-2.39%) instructions per steady pass | pass |
| Unit tests | `composer test` | every suite passes; no failure, warning, deprecation or risky test | 685 tests, 1,849 assertions | pass |
| Coverage | `kcode test --coverage` | §19.5: 90% of the domain, 80% overall | lines: 98.82% (671 of 679), domain 100.00% (511 of 511); branches: 93.07% (819 of 880), domain 92.40% (729 of 789) | pass |
| Mutation | `composer mutation` | MSI and covered-code MSI at least 80% (§19.4) | covered-code MSI 100%, 1,142 mutants | pass |
| Conformance | `composer test-conformance` | the rules of §29.2 pass | 35 tests, 423 assertions, part of the suite above | pass |
| Type coverage | `composer psalm` | error level 1, no error, no baseline | no error | pass |
| Security | `composer security` | no advisory, no secret, the fail-closed suite passes (§24) | no advisory in the project and toolchain locks, 0 secrets, 136 fail-closed tests | pass |
| Specification | `kcode spec:check` | nothing failed | 8 checks passed, 0 warnings | pass |
| Examples (§17.3) | `kcode docs:examples:run` | every example that is not illustrative runs | 50 run, 0 illustrative | pass |

## Reproduction

[CI run 52401149898](https://github.com/KaririCode-PHP/hateoas/actions/runs/52401149898) ran every check above except coverage and the instruction counts,
which CI does not repeat. Coverage ran on the same revision in a container without network, with PCOV for lines and Xdebug for branches, PHP 8.4.27: `kcode test --coverage`, and PHPUnit with `--path-coverage`.
The instruction counts ran in a container without network, with Valgrind 3.24.0 and PHP 8.4.28, the build of the baseline.

## Not automated

An independent reviewer decided these gates on 2026-12-28, on revision
`9d42168c41b11fe98e9f40b32dd6896c968e730d`. The reviewer is an AI agent (Claude) that wrote
none of the changes. Another such agent had reviewed the library in depth before.

| Gate | Decision | What it rests on |
|---|---|---|
| G2, the content: C1–C5 of §17.1, the README rules of §17.2, and whether each document serves its kind (§17.6) | Accepted | An earlier review read the documentation against the code and had 20 texts corrected; all of them are in place. This review read every change since then, the README, SECURITY.md, CONTRIBUTING.md, SPEC-001, ADR-002, ADR-003, ADR-009 and the whole 3.2.0 section of the changelog, and tried the limits that they name: the version, the supported versions and the required kariricode/exception ^3.0 agree. It had three points corrected. ADR-002 said that no value from a request changes the structure of a URI, although the README names values that do. No document said that rendering a resource read from a client can cost far more than reading it. The changelog did not name the versions of the companion packages that accept Exception 3. |
| G3: a manual review for P0 issues | Accepted, no P0 | An earlier review refused this release for one critical defect: JsonApiReader could use up the memory or the time of a request for a small document. The reader now builds each included resource once. This review repeated that test: the document that ended the process with 3.1.0 is read in 9 ms, and one twenty times as large in 0.1 s with 5 MB of memory. Twenty-two other kinds of documents, up to 11 MB, took time and memory in proportion to their size, and 60,000 random documents gave the same resources, the same refusals and the same HAL and JSON:API output as 3.1.0. It also read and tried the correction of Page::next(), and found no use of the exception classes that Exception 3.0 replaced. No critical defect is open. |
| G4: the declared levels have evidence | Accepted | An earlier review checked the ASVS 5.0 level 1 map of SECURITY.md against the code and had three of its four rows corrected. This review read the rows again, compared the tests that the documents name with the tests of the package (all of them exist) and ran the 35 conformance tests, which cover the ARFA 1.3 level 1 rules and the declarations in composer.json, and the 136 tests that expect a refusal: all passed. |

The decision covers the commits after that revision as well: they add 7 corrections of documents in the reviewer's own words and this record,
and change nothing else.

This review did not run the complete test suite, static analysis, mutation testing or the instruction benchmark. The reader sets no limit to the size of a document: the application limits the content before it decodes it. Rendering a resource that was read from a client can take far more time than reading it, in 3.1.0 as well, so build the response from your own data. A segment `.` or `..`, an empty value and the path given to PageLinks reach a URI as they are, and the handler checks them. An application with kariricode/rest-api gets this release only together with a version of it that accepts Exception 3, which 2.3.1 does not.
