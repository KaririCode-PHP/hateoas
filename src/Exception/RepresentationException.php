<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

// ── Exception: RepresentationException ───────────────────────────────
// A resource a representation cannot render (codes 4440–4444).
// ─────────────────────────────────────────────────────────────────────

/**
 * A resource or a link that a representation cannot render: a link it
 * cannot carry, a missing identity, a member name it forbids or reserves,
 * two resources with one identity, a HAL resource with nothing to write.
 *
 * Implemented by the final failures ConflictingResourceException
 * (HA_4443), InvalidMemberNameException (HA_4442),
 * MissingIdentityException (HA_4441), UnrenderableLinkException (HA_4440),
 * UnrenderableResourceException (HA_4444). Since 3.0.0 it is an interface:
 * each failure is its own final class (ADR-006), and a catch of this name
 * keeps working.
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
 * use KaririCode\Hateoas\Core\Render\HalRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\RepresentationException;
 *
 * try {
 *     (new HalRenderer())->render(new Resource());
 * } catch (RepresentationException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::UnrenderableResource);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Render\HalRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\RepresentationException;
 *
 * try {
 *     (new HalRenderer())->render(new Resource());
 * } catch (RepresentationException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::UnrenderableResource);
 * ```
 *
 * References: KaririCode Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @api
 */
interface RepresentationException extends HateoasException {}
