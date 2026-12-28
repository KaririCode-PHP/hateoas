<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\CodeBlock;
use KaririCode\Exception\ErrorCode;
use Override;

// ── Exception: HateoasCode ───────────────────────────────────────────
// The codes of block HA 4400–4499 in kariricode/exception's registry.
// ─────────────────────────────────────────────────────────────────────

/**
 * Every code the package throws. 4400–4419 are a link or a URI template
 * built wrong; 4420–4439 a resource, a collection or a page built wrong,
 * and also a query of the request that page links cannot carry (4425,
 * since 3.0.0) and a form built wrong (4426, since 3.1.0); 4440–4469 what
 * a representation cannot carry, and also a document that does not read
 * as one (4445, since 3.1.0); 4470–4499 a setting of a renderer or of page
 * links. A code is stable: a case is never renumbered or reused (registry
 * rule 4). Each code has its own final class (ADR-006).
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Exception\HateoasCode;
 *
 * assert(HateoasCode::from(4403) === HateoasCode::InvalidTemplate);
 * assert(HateoasCode::prefix() === 'HA');
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Exception\HateoasCode;
 *
 * assert(HateoasCode::from(4403) === HateoasCode::InvalidTemplate);
 * assert(HateoasCode::prefix() === 'HA');
 * ```
 *
 * References: ADR-005, ADR-006, ADR-008, ADR-009; kariricode/exception,
 * CODE-BLOCKS.md.
 *
 * @api
 */
enum HateoasCode: int implements ErrorCode
{
    case InvalidHref = 4400;
    case InvalidRelation = 4401;
    case InvalidAttribute = 4402;
    case InvalidTemplate = 4403;
    case InvalidTemplateValue = 4404;
    case InvalidState = 4420;
    case InvalidEmbedded = 4421;
    case InvalidIdentity = 4422;
    case InvalidPage = 4423;
    case InvalidLinks = 4424;
    case InvalidPageQuery = 4425;
    case InvalidForm = 4426;
    case UnrenderableLink = 4440;
    case MissingIdentity = 4441;
    case InvalidMemberName = 4442;
    case ConflictingResource = 4443;
    case UnrenderableResource = 4444;
    case MalformedDocument = 4445;
    case InvalidSetting = 4470;

    #[Override]
    public static function prefix(): string
    {
        return 'HA';
    }

    #[Override]
    public static function block(): CodeBlock
    {
        return new CodeBlock(4400, 4499);
    }
}
