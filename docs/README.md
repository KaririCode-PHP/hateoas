# KaririCode\Hateoas — Documentation

Where each decision about `kariricode/hateoas` 3.2.1 is written down, and how to verify it. The package follows KaririCode Specification 4.11.1 and ARFA 1.3 level 1, and links to the routes of kariricode/router.

## Architecture

```text
   handler: the application's data
       │
       ▼
   ┌──────────────────────────────────────────────────────────────┐
   │ Link: relation, target, attributes, checked when built        │  ADR-002
   │   UriTemplate: RFC 6570 levels 1–4 (Expression, VarSpec…)     │
   │   RouteLinks: a named route of kariricode/router               │  ADR-004
   │   PageLinks(Page): self, first, prev, next, last               │
   └──────────────────────────────┬───────────────────────────────┘
                                  ▼
   Resource / ResourceCollection: state, links, embedded, identity    ADR-001
     and forms: Template(Property), method, target, fields            ADR-008
       │
       ├─ HalRenderer (Curie) ─▶ array for json_encode, application/hal+json
       ├─ HalFormsRenderer ────▶ the same, with _templates, application/prs.hal-forms+json
       ├─ JsonApiRenderer ─────▶ array for json_encode, application/vnd.api+json
       └─ LinkHeader ──────────▶ the value of a Link header
   a link or a name a format cannot carry is refused                  ADR-003
   left out: forms outside HAL-FORMS, HAL link attributes outside HAL
   JsonApiReader: a json_decode'd JSON:API document ─▶ Resource       ADR-009
   errors → HateoasException: one final class per code, [HA_44xx]     ADR-006
```

## Documents

| Document | Question it answers |
|---|---|
| [ADR-001](adr/ADR-001-representations-are-immutable-values.md) | Why a representation is a value the handler builds, not attributes on entities |
| [ADR-002](adr/ADR-002-links-are-checked-when-built.md) | What a link and a URI template must be, and why they are checked when built |
| [ADR-003](adr/ADR-003-one-model-three-representations.md) | How one model renders as HAL, JSON:API and a Link header, and what each refuses |
| [ADR-004](adr/ADR-004-dependencies-and-the-router-adapter.md) | Why the runtime needs kariricode/exception alone, and how routes are reached |
| [ADR-005](adr/ADR-005-exceptions-and-the-ha-code-block.md) | Which family each exception belongs to, and how the HA block is laid out |
| [ADR-006](adr/ADR-006-one-class-per-failure.md) | Why each code has its own final class, and why the mistakes of a response are Configuration |
| [ADR-007](adr/ADR-007-instruction-lanes.md) | How the speed of the representations is kept, with instruction lanes |
| [ADR-008](adr/ADR-008-forms-and-hal-forms.md) | How a resource carries its forms, and how HAL-FORMS writes them |
| [ADR-009](adr/ADR-009-reading-json-api-documents.md) | How a JSON:API document is read back into resources, and what a malformed one is |
| [SPEC-001](spec/SPEC-001-hateoas.md) | Normative behaviour: the types, the templates, the pages, the formats written and read, and the known limits |
| [QD-V4111-COMPLIANCE](quality/QD-V4111-COMPLIANCE.md) | Gate results of 3.2.1 against Specification 4.11.1 |
| [QD-V4110-COMPLIANCE](quality/QD-V4110-COMPLIANCE.md) | Gate results of 3.2.0 against Specification 4.11.0 |
| [QD-V480](quality/QD-V480-COMPLIANCE.md) | Specification 4.8.1 gate evidence, with its status |
| [QD-V460](quality/QD-V460-COMPLIANCE.md) | Specification 4.6.0 gate evidence, with its status |
| [SECURITY](../SECURITY.md) | How to report a vulnerability; the threat model and the ASVS map |

## ARFA 1.3 — declared level 1

| Principle | Status | Evidence |
|---|---|---|
| P1 Immutable State | met | every class but the exceptions is `final readonly`; links, templates, resources, pages and renderers are values, as SpecConformanceTest checks |
| P2 Reactive Flow | level 2 | not in this package: a renderer returns what the application sends |
| P3 Adaptive Context | level 2 | not in this package |
| P4 Protocol Agnosticism | met | the model knows no format; each format is a renderer over it, and the renderers return arrays and strings for any transport |
| P5 Continuous Observability | not applicable | recommended at level 1; the package exports no telemetry |

## Layout

```text
kariricode-hateoas/
├── src/                  the roles of Specification §31
│   ├── Core/
│   │   ├── Link/         Link, UriTemplate
│   │   │   └── Template/ Expression, VarSpec, Operator, Encoder (@internal)
│   │   ├── Resource/     Resource, ResourceCollection, Rules (@internal)
│   │   ├── Form/         Template, Property
│   │   ├── Pagination/   Page, PageLinks
│   │   ├── Render/       HalRenderer, Curie, HalFormsRenderer, JsonApiRenderer, LinkHeader
│   │   └── Read/         JsonApiReader
│   ├── Exception/        HateoasCode, HateoasException, three interfaces and 19 final exceptions
│   └── Integration/      RouteLinks, the adapter to kariricode/router
├── tests/
│   ├── Unit/             links and templates, resources, forms, pages, each renderer, the reader, the exceptions, RouteLinks
│   ├── Conformance/      Specification 4.11.1 rules over src/, §30 and §31, the code block registry
│   └── Fixture/          the uritemplate-test suite, with its licence
└── docs/                 ADRs, SPEC-001, the quality record
```

## Verifying

```bash
composer check                      # every gate, in CI order
kcode test --testsuite=unit         # the behaviour, the uritemplate-test suite among it
kcode test --testsuite=conformance  # Specification 4.11.1 over src/, §30, §31 and the registry
kcode docs:examples:run             # the PHP examples of the README
```
