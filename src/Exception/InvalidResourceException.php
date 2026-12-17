<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: InvalidResourceException ──────────────────────────────
// A resource, a collection or a page built wrong.
// ─────────────────────────────────────────────────────────────────────

/**
 * Thrown when a resource or a collection is built with state JSON cannot
 * encode as it is, links that are not `Link`, embedded resources that are
 * not `Resource`, or an identity out of the rules, and when a page is
 * built with numbers out of range. The mistake is in the code that builds
 * the representation.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new Resource(['placed' => new DateTimeImmutable()]); // InvalidResourceException 4420
 *
 * References: ADR-001; ADR-005; RFC 8259.
 *
 * @api
 */
final class InvalidResourceException extends ValidationException implements HateoasException
{
    private function __construct(HateoasCode $code, string $message)
    {
        parent::__construct(errorCode: $code, message: $message);
    }

    public static function invalidState(string $rule): self
    {
        return new self(HateoasCode::InvalidState, "The state of a resource {$rule}.");
    }

    public static function invalidEmbedded(string $rule): self
    {
        return new self(HateoasCode::InvalidEmbedded, "The embedded resources {$rule}.");
    }

    public static function invalidIdentity(string $rule): self
    {
        return new self(HateoasCode::InvalidIdentity, "The identity of a resource {$rule}.");
    }

    public static function invalidPage(string $rule): self
    {
        return new self(HateoasCode::InvalidPage, "The page {$rule}.");
    }

    public static function invalidLinks(string $rule): self
    {
        return new self(HateoasCode::InvalidLinks, "The links {$rule}.");
    }
}
