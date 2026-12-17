<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: RepresentationException ───────────────────────────────
// What a representation cannot carry.
// ─────────────────────────────────────────────────────────────────────

/**
 * Thrown when a renderer is given what its format cannot express: a URI
 * template in a Link header or a JSON:API links object, two links of one
 * relation in a JSON:API links object, a resource without a type and an id
 * in a JSON:API document, a member name JSON:API does not allow, two
 * different resources with one identity, a property or relation HAL
 * reserves, or a HAL resource with nothing to write.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     (new LinkHeader())->render([new Link('search', '/orders{?q}', templated: true)]); // RepresentationException 4440
 *
 * References: ADR-003; ADR-005; JSON:API 1.1; draft-kelly-json-hal; RFC 8288.
 *
 * @api
 */
final class RepresentationException extends ValidationException implements HateoasException
{
    private function __construct(HateoasCode $code, string $message)
    {
        parent::__construct(errorCode: $code, message: $message);
    }

    public static function unrenderableLink(string $format, string $rule): self
    {
        return new self(HateoasCode::UnrenderableLink, "{$format} {$rule}.");
    }

    public static function missingIdentity(string $format): self
    {
        return new self(HateoasCode::MissingIdentity, "{$format} needs a type and an id on every resource.");
    }

    public static function invalidMemberName(string $where, string $rule): self
    {
        return new self(HateoasCode::InvalidMemberName, "A member name of the {$where} {$rule}.");
    }

    public static function unrenderableResource(string $format, string $rule): self
    {
        return new self(HateoasCode::UnrenderableResource, "{$format} {$rule}.");
    }

    public static function conflictingResource(): self
    {
        return new self(HateoasCode::ConflictingResource, 'The JSON:API document holds two different resources with one type and id.');
    }
}
