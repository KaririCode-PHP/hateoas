# Contributing

## Gates

```bash
composer install     # from composer.lock: kariricode/exception, and kariricode/router for RouteLinksTest
kcode init           # install the toolchain pinned in devkit.php into .kcode/
composer check       # cs-check, phpstan (max), psalm (1), complexity, perf-audit, the suites, mutation
composer security    # audit of the runtime and the toolchain, secret scan, fail-closed tests
kcode test --group=fail-closed   # the tests that send hostile input or a fault and expect a refusal
composer sbom        # CycloneDX 1.5 SBOM
kcode assure --profile=fast   # while working: style, analysis, complexity, loop audit
```

[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`) installs the tools and runs this repository's configs. Install the release that `.github/workflows/ci.yml` pins by version and SHA-256. Mutation testing needs pcov or Xdebug. `kcode assure --plan` prints the controls `devkit.php` selects for `kcode assure`.

The suites need no service: the unit suite holds the uritemplate-test suite among its fixtures, and the conformance suite reads `src/` with the PHP parser that comes with the toolchain.

## Code rules (KaririCode Specification 4.11.1)

- **Files.** `declare(strict_types=1)`, one type per file, PSR-4, PER Coding Style.
- **Type docblocks.** Each states the domain role, its preconditions, thread-safety and side effects, a usage example and references (§17), and one tier of §32.3. The conformance suite checks the markers.
- **Prohibited.** Zero-argument getters, setters, `toArray()`/`fromArray()`, magic methods, static state, inheritance other than an exception's family base, error suppression with `@`, patterns anchored with `$`, positional arguments in a call of three or more.
- **Immutability.** Every class is final and readonly, but the exceptions.
- **Checked when built.** A link, a template, a resource and a page refuse a mistake in their constructors; a renderer refuses only what its format cannot carry (ADR-002, ADR-003).
- **Templates.** A change to `UriTemplate` keeps every case of `tests/Fixture/UriTemplate` passing; the fixtures are not edited.
- **Exceptions.** Thrown only through named constructors, with a code of `HateoasCode`; a new code takes the next free number of its range (ADR-005). A message never repeats a value it was given.
- **Complexity.** Cyclomatic ≤ 10, cognitive ≤ 15, nesting ≤ 3, parameters ≤ 4 (§13). `tools/complexity-baseline.json` lists accepted breaches with their reasons; it may only shrink.
- **Tests.** Every bug fix ships with a test that fails without it.

## Decisions and releases

- **ADRs** go in `docs/adr/` with Status, Date, and the sections Context, Decision, Consequences, Alternatives Considered and References, in that order.
- **Commits** follow Conventional Commits.
- **Releases** follow Semantic Versioning. Tags should be signed (`git tag -s`).
