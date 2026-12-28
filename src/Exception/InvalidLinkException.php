<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

// ── Exception: InvalidLinkException ──────────────────────────────────
// A link or a URI template built wrong (codes 4400–4404).
// ─────────────────────────────────────────────────────────────────────

/**
 * A link built against its rules: its target, its relation, an attribute,
 * a URI template that breaks RFC 6570, a value a template cannot expand.
 * The mistake is in the code that builds the link.
 *
 * Implemented by the final failures InvalidAttributeException (HA_4402),
 * InvalidHrefException (HA_4400), InvalidRelationException (HA_4401),
 * InvalidTemplateException (HA_4403), InvalidTemplateValueException
 * (HA_4404). Since 3.0.0 it is an interface: each failure is its own final
 * class (ADR-006), and a catch of this name keeps working.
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
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidLinkException;
 *
 * try {
 *     new Link('Self', '/orders/7');
 * } catch (InvalidLinkException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidRelation);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidLinkException;
 *
 * try {
 *     new Link('Self', '/orders/7');
 * } catch (InvalidLinkException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidRelation);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @api
 */
interface InvalidLinkException extends HateoasException {}
