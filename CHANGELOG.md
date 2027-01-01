# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package
follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- **Breaking:** an expansion that leaves the path of its template is refused (HA_4400):
  one with a segment `.` or `..` that the template did not write, or with a `//` at the
  start. So is a parameter of a named route that adds such a segment.
- **Breaking:** `PageLinks` refuses a path that starts with `//`, which names a host
  (HA_4400).
- **Breaking:** a CURIE of the scheme `javascript`, `vbscript` or `data` is refused
  (HA_4470).
- **Breaking:** `JsonApiReader` refuses two included objects of one type and id, and an
  attribute and a relationship of one name (HA_4445). Before, the last object counted,
  and the renderer failed on such a name with an error of the server.

### Fixed

- A relation beyond ASCII is percent-encoded in the `Link` header (RFC 8288 §3.3).

## [3.2.1] — 2026-12-30

### Changed

- The package declares KaririCode Specification 4.11.1. Its erratum concerns `kariricode/contract`
  only, so no rule changes here.

### Fixed

- `UriTemplate` could ignore the prefix and the `*` of a variable, so `{number:3}` gave the whole
  number, when PHP runs with the tracing JIT and is older than 8.4.29 or 8.5.14. PHP lost what the
  pattern had found once it had compiled the method (php-src GH-25359). The JIT is off by default;
  `opcache.jit` set to `tracing`, `on` or a number such as `1255` turns the tracing JIT on. Every
  release up to 3.2.0 is affected. When measured, it began after 26 to 127 variables in one
  process, and then in every process that shares the OPcache, as the workers of a PHP-FPM pool do.
  Delete cached answers that hold links made from such templates.

## [3.2.0] — 2026-12-28

### Security

- `JsonApiReader` builds each resource of `included` once and shares it, however
  many relationships name it, so the work grows with the size of the document. In
  3.1.0 a small document could use up the time or the memory of a request: update
  if you read documents from clients.

### Fixed

- `Page::next()` is null after page `PHP_INT_MAX` of a store that does not count;
  it ended in a `TypeError`.

### Changed

- **`kariricode/exception` ^3.0 is required.** 2.x is no longer accepted, because its support ends.
  Exception 3.0 changes no class, family, code or message of the exceptions of this package. Only code that
  uses `InvalidCodeBlockException`, `InvalidErrorCodeTableException` or `InvalidFailureException` of
  `kariricode/exception` may have to change: 3.0 replaces the last two by six classes, and every one is
  built by a named constructor. See its
  [upgrade guide](https://github.com/KaririCode-PHP/exception/blob/main/UPGRADE.md#upgrading-from-2x-to-30).
  The other KaririCode packages of the application must accept Exception 3 too: `kariricode/router` does
  from 6.0.3 on, `kariricode/http` from 6.3.0 on. With `kariricode/rest-api` up to 2.3.1, Composer keeps
  hateoas 3.1, so update both packages together.
- The tests that expect a refusal are grouped as `fail-closed`, and
  `composer security` runs them.
- Development only: CI runs KaririCode DevKit 1.15.0 with its own rule for
  cognitive complexity (Specification 4.10.3, E-099); the limits stay as they
  were.
- Development only: the instruction baseline is measured again with PHP 8.4.28
  and Valgrind 3.24.0; the workload and the tolerance of 1% stay as they were.
- The package declares KaririCode Specification 4.11.0 (`extra.kariricode.spec`), and its quality
  record is [QD-V4110-COMPLIANCE](docs/quality/QD-V4110-COMPLIANCE.md). CI runs the gates with
  KaririCode DevKit 1.15.0, pinned by version and SHA-256.

### Documentation

- ADR-003 names what a format leaves out without an error: forms, and the
  `name`, `profile` and `deprecation` of a link.
- The README opens with what the library is for, its use cases and its
  feature families (Specification 4.11.0 §17.2, E-101).
- *Limits* in the README names what 3.1.0 has too: values that encoding leaves as
  they are in a path (`.`, `..` and an empty one; ADR-002), the path of `PageLinks`,
  what `JsonApiReader` leaves to the application, and why a response is built from
  your own data rather than from a resource that was read.

## [3.1.0] — 2026-12-18

Forms, written as HAL-FORMS, and JSON:API documents read back into
resources (ADR-008, ADR-009). Nothing of 3.0 changes: the new constructor
parameters are the last and optional.

### Added

- `Core\Form\Template` and `Core\Form\Property`: a form, with its HTTP
  method, target, content type, title and the properties a client fills in
  (the core attributes of HAL-FORMS and `type`, `placeholder`, `min`,
  `max`, `minLength`, `maxLength`, `step`), checked when built.
- `Resource` and `ResourceCollection` take their forms by name, as a new
  last parameter `templates`; `Resource::withTemplate()` adds or replaces
  one. `withLink()`, `withEmbedded()` and `withLinks()` keep them.
- `Core\Render\HalFormsRenderer` writes the HAL document with the forms in
  `_templates` (`application/prs.hal-forms+json`), and `mediaType()` gives
  `application/hal+json` for a resource without forms, since HAL-FORMS
  requires `_templates`.
- `Core\Read\JsonApiReader` reads a JSON:API 1.1 document, as
  `json_decode()` gives it, into resources: `resource()` and `resources()`;
  attributes become the state, links `Link`, relationships embedded
  resources, those of `included` with their attributes and links, one
  level deep.
- HA_4426 `InvalidForm` (`InvalidFormException`, Configuration) for a form
  built wrong, and HA_4445 `MalformedDocument`
  (`MalformedDocumentException`, Protocol, answered with 400) for a
  JSON:API document that does not read: the package's first `Protocol`
  failure. `InvalidMemberNameException::reservedByHalForms()` refuses a
  state that names `_templates`.

### Changed

- The constructors of `Resource` and `ResourceCollection` check forms only
  when there are any; the instruction lanes stay within 0.3% of 3.0.0 on
  PHP 8.4.29 (hateoas-hal 499,464,146 against 498,169,096 with opcache).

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

[Unreleased]: https://github.com/KaririCode-PHP/hateoas/compare/v3.2.1...HEAD
[3.2.1]: https://github.com/KaririCode-PHP/hateoas/compare/v3.2.0...v3.2.1
[3.2.0]: https://github.com/KaririCode-PHP/hateoas/compare/v3.1.0...v3.2.0
[3.1.0]: https://github.com/KaririCode-PHP/hateoas/compare/v3.0.0...v3.1.0
[3.0.0]: https://github.com/KaririCode-PHP/hateoas/compare/v2.0.0...v3.0.0
[2.0.0]: https://github.com/KaririCode-PHP/hateoas/compare/v1.0.0...v2.0.0
[1.0.0]: https://github.com/KaririCode-PHP/hateoas/releases/tag/v1.0.0
