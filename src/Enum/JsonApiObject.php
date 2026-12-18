<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Enum;

// ── Enum: JsonApiObject ──────────────────────────────────────────────
// The objects of a JSON:API document whose member names have rules.
// ─────────────────────────────────────────────────────────────────────

/**
 * Names the object of a JSON:API document a member name belongs to: the
 * links of the document or of a resource, the meta of a collection, the
 * attributes or the relationships of a resource. A failure keeps the
 * object as typed data and words its message from it, so no caller writes
 * part of a message (Specification 4.8.1 §8.4).
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum; immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     JsonApiObject::ResourceLinks->label(); // 'resource links'
 *
 * References: JSON:API 1.1 §7 (document structure) and §9.1 (member
 * names); ADR-006.
 *
 * @api
 */
enum JsonApiObject
{
    case DocumentLinks;
    case ResourceLinks;
    case Meta;
    case Attributes;
    case Relationships;

    /** The object in lower case, as a sentence names it: 'resource links'. */
    public function label(): string
    {
        return match ($this) {
            self::DocumentLinks => 'document links',
            self::ResourceLinks => 'resource links',
            self::Meta => 'meta',
            self::Attributes => 'attributes',
            self::Relationships => 'relationships',
        };
    }
}
