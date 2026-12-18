<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

// ── Exception: InvalidResourceException ──────────────────────────────
// A resource, a collection or a page built wrong (codes 4420–4425).
// ─────────────────────────────────────────────────────────────────────

/**
 * A resource, a collection or a page built against its rules: state JSON
 * cannot encode, embedded resources, an identity, a page out of range,
 * links that are not a list, or a query of the request that page links
 * cannot carry.
 *
 * Implemented by the final failures InvalidEmbeddedException (HA_4421),
 * InvalidIdentityException (HA_4422), InvalidLinksException (HA_4424),
 * InvalidPageException (HA_4423), InvalidPageQueryException (HA_4425),
 * InvalidStateException (HA_4420). Since 3.0.0 it is an interface: each
 * failure is its own final class (ADR-006), and a catch of this name keeps
 * working.
 *
 * Preconditions: implemented only by the final exceptions of this
 * namespace.
 *
 * Thread-safety: an interface.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     try { $resource = new Resource($state, $links); } catch (InvalidResourceException $e) { $log->error($e->getMessage()); }
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @api
 */
interface InvalidResourceException extends HateoasException {}
