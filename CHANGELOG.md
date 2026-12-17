# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] — 2026-12-16

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/` and `RouteLinks` moves to
  `Integration/` (the adapter to the optional kariricode/router). Update
  the imports:

  | 1.x | 2.0 |
  |---|---|
  | `KaririCode\Hateoas\Link\RouteLinks` | `KaririCode\Hateoas\Integration\RouteLinks` |
  | `KaririCode\Hateoas\Link\` | `KaririCode\Hateoas\Core\Link\` |
  | `KaririCode\Hateoas\Pagination\` | `KaririCode\Hateoas\Core\Pagination\` |
  | `KaririCode\Hateoas\Render\` | `KaririCode\Hateoas\Core\Render\` |
  | `KaririCode\Hateoas\Resource\` | `KaririCode\Hateoas\Core\Resource\` |

- The tests mirror the new folders and `tests/` keeps only the three
  suites of §31 with the prelude of the examples and the fixtures and
  support they share (`Fixtures` becomes `Fixture`).
- The tests run against kariricode/router ^5.0, which moved its folders
  the same way.
- The lock moves to kariricode/contract 2.16.1, kariricode/exception
  2.1.12 and kariricode/router 5.0.0.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31 on every run; the §30 rule moves out of
  `SpecConformanceTest` into `NamedArgumentsTest.php`, where every
  package keeps it.

## [1.0.0] — 2026-12-16

First release, rebuilt for KaririCode Specification 4.6.0 from the 2025
design.

### Added

- `Link\Link`: a relation by RFC 8288, a target and the target attributes
  of HAL and RFC 8288, checked when built; targets of the `javascript`,
  `vbscript` and `data` schemes are refused.
- `Link\UriTemplate`: RFC 6570 at levels 1 to 4, every operator, prefix and
  explode modifiers; the uritemplate-test suite passes.
- `Link\RouteLinks`: links to the named routes of kariricode/router.
- `Resource\Resource` and `Resource\ResourceCollection`: state, links,
  embedded resources, type and id, as immutable values.
- `Pagination\Page` and `Pagination\PageLinks`: the `self`, `first`,
  `prev`, `next` and `last` links of a page, keeping the query.
- `Render\HalRenderer` with `Render\Curie`, `Render\JsonApiRenderer` for
  JSON:API 1.1, and `Render\LinkHeader` for the RFC 8288 `Link` header, each
  refusing what its format cannot carry.
- `Exception\HateoasCode` and four exceptions on the family bases of
  kariricode/exception, block 4400–4499 under the prefix HA.

[2.0.0]: https://github.com/KaririCode-PHP/hateoas/compare/v1.0.0...v2.0.0
[1.0.0]: https://github.com/KaririCode-PHP/hateoas/releases/tag/v1.0.0
