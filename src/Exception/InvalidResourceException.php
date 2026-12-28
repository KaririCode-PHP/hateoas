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
 * ```php
 * use KaririCode\Hateoas\Core\Pagination\Page;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidResourceException;
 *
 * try {
 *     new Page(number: 1, size: 0, total: 95);
 * } catch (InvalidResourceException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidPage);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Pagination\Page;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidResourceException;
 *
 * try {
 *     new Page(number: 1, size: 0, total: 95);
 * } catch (InvalidResourceException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidPage);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @api
 */
interface InvalidResourceException extends HateoasException {}
