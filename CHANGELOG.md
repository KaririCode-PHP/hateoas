# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [3.0.0] — 2026-12-18

Each failure is a final class of its own, the mistakes of the code that
builds a response are `Configuration` failures, and the package declares
KaririCode Specification 4.8.1 (ADR-006, ADR-007). The README's "Upgrading
from 2.x" maps every 2.x named constructor to its 3.0 replacement.

### Changed

- **Breaking:** each `HateoasCode` case has its own final class, whose
  private constructor fixes the code: 17 classes and 56 named constructors,
  one per rule, none of which takes the text of its message (§8.4, E-073,
  E-074). `InvalidLinkException`, `InvalidResourceException` and
  `RepresentationException` become the interfaces of their blocks, so a
  `catch` of them keeps working; `HypermediaConfigurationException` stays
  the class of HA_4470, with eight named constructors.
- **Breaking:** every code is `Configuration`, which kariricode/http's
  ProblemDetails answers with 500 instead of 422, as ADR-005 says of these
  mistakes (E-075, E-076).
- **Breaking:** a query of the request that page links cannot carry, nested
  deeper than 8 levels or holding something else than texts, numbers,
  booleans and null, is refused with the new code HA_4425
  `InvalidPageQuery`, a `Validation` failure, instead of HA_4423.
- What varies is typed data on the failure (`$attribute`, `$offset`,
  `$variable`, `$number`, `$size`, `$total`, `$relation`, `$object`,
  `$member`, `$setting`, `$name`); a member name and a CURIE name stay out of
  the message (E-047). Texts that joined two rules are two named
  constructors each: the type and the id of a resource, a template and a
  repeated relation in a JSON:API links object, a list of CURIEs and a CURIE
  named twice.
- `UriTemplate` appends the parts of a template in place instead of copying
  the list for each expression (KC-PERF-007).
- Declares KaririCode Specification 4.8.1; CI installs KaririCode Devkit
  1.9.0, pinned by its SHA-256.
- `RouteLinks` and its tests follow kariricode/router 6.0, which reports a
  route name nobody registered as `UnknownRouteNameException`, a
  `UrlGenerationException`; the suggested and tested router is ^6.0.

### Added

- `Enum\JsonApiObject`, the JSON:API object of a member name.
- The instruction lanes `hateoas-hal` and `hateoas-jsonapi` with their
  baseline, run by `composer perf-cachegrind` (§13.4, E-078, ADR-007).
- `tests/Conformance/ExceptionShapeTest.php` and `TestNamesTest.php`;
  `NamedConstructorsTest` checks the code, family, message and data of every
  named constructor.
- ADR-006 and ADR-007; ADR-005 carries an amendment.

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
