# ADR-007 — Instruction Lanes for the Request Path

**Status:** Accepted
**Date:** 2026-12-18

## Context

KaririCode Specification 4.8.1 §13.4 (erratum E-078) asks a component on
the request path, whose code an application runs for every request it
serves, to keep its speed with instruction lanes for its hot operations,
whether or not it states a performance number; it names serialization among
them. An API built on this package builds the resources of every response,
their links and the links of the page, and renders them as HAL or JSON:API.
Hateoas 2.0.0 declared no benchmark. On a shared runner a time check raised
false alarms in 28 to 30% of its decisions and caught a 2% regression in 50
to 70% (E-078); a count of instructions under Cachegrind decides every case.

## Decision

- Two lanes, declared in `devkit.php` under `performance.benchmarks` and run
  by `composer perf-cachegrind` (`kcode perf:cachegrind`, Valgrind), in the
  `opcache` and `jit` modes, with a tolerance of 1%:
  - `hateoas-hal` (`tools/quality/lane-hal.php`): a pass serves 100 requests
    for a page of 20 orders, each with five properties, four links (one with
    a media type, one templated, one expanded from a URI template) and its
    embedded customer; the collection with the page links PageLinks writes
    from the request's query; rendered with one CURIE and encoded to JSON.
  - `hateoas-jsonapi` (`tools/quality/lane-jsonapi.php`): a pass serves 100
    requests for a page of 20 orders with their identity, attributes, a
    nested address, two links and a customer among seven, which the document
    includes once each; encoded to JSON.
- Each lane checks the totals of what it rendered and fails when they
  differ, so a change that skips work cannot pass for a faster one (E-094).
- `tools/quality/devkit-instructions.json` holds the baseline, written by one
  run on PHP 8.4.28 with `opcache.file_update_protection=0` and changed only
  by a reviewed commit; the quality record states the counts.

## Consequences

- A change that makes a representation more than 1% more expensive fails the
  gate; one that makes it cheaper moves the baseline in a reviewed commit.
- CI does not run Valgrind: the quality record states the lanes of a local
  run on the PHP build of the baseline.
- The counts are evidence for the package's own speed, not a performance
  claim: the README states no number (§17.4).

## Alternatives Considered

- **A time check.** Rejected: on a shared machine it raised false alarms and
  missed real regressions of 2 to 5% (E-078).
- **One lane for both representations.** Rejected: a regression of HAL and
  one of JSON:API would mix.

## References

- KaririCode Specification 4.8.1 §13.4; errata E-078, E-094.
- KaririCode Devkit 1.9.0, `perf:cachegrind`.
- ADR-002, ADR-003.
