<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ValidationException;

// ── Exception: InvalidLinkException ──────────────────────────────────
// A link or a URI template built wrong.
// ─────────────────────────────────────────────────────────────────────

/**
 * Thrown when a link is built against its rules (its relation, its target,
 * an attribute), when a URI template breaks the grammar of RFC 6570, and
 * when a value given to a template is of a type it cannot expand. The
 * mistake is in the code that builds the link; a message names the rule
 * and never repeats the value.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new Link('Self', '/orders/7'); // InvalidLinkException 4401
 *
 * References: ADR-002; ADR-005; RFC 8288; RFC 6570.
 *
 * @api
 */
final class InvalidLinkException extends ValidationException implements HateoasException
{
    private function __construct(HateoasCode $code, string $message)
    {
        parent::__construct(errorCode: $code, message: $message);
    }

    public static function invalidHref(string $rule): self
    {
        return new self(HateoasCode::InvalidHref, "The href of a link {$rule}.");
    }

    public static function invalidRelation(string $rule): self
    {
        return new self(HateoasCode::InvalidRelation, "A link relation {$rule}.");
    }

    public static function invalidAttribute(string $attribute, string $rule): self
    {
        return new self(HateoasCode::InvalidAttribute, "The {$attribute} of a link {$rule}.");
    }

    public static function invalidTemplate(int $offset, string $rule): self
    {
        return new self(HateoasCode::InvalidTemplate, "The URI template breaks RFC 6570 at character {$offset}: {$rule}.");
    }

    public static function invalidTemplateValue(string $variable, string $rule): self
    {
        return new self(HateoasCode::InvalidTemplateValue, "The value of the template variable \"{$variable}\" {$rule}.");
    }
}
