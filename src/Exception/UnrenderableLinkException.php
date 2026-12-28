<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: UnrenderableLinkException ─────────────────────────────
// A link the format cannot carry (code 4440).
// ─────────────────────────────────────────────────────────────────────

/**
 * A link a representation cannot carry: a URI template in a Link header or
 * in JSON:API, two links of one relation in a JSON:API links object, the
 * relation "curies" in HAL.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4440
 * (HateoasCode::UnrenderableLink). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
 * RepresentationException, so a catch of that name takes it with the other
 * failures of its block.
 *
 * Preconditions: built only by its named constructors; a message states
 * the rule and never repeats a value it was given (E-047).
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Core\Render\LinkHeader;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\UnrenderableLinkException;
 *
 * try {
 *     (new LinkHeader())->render([new Link('search', '/orders{?q}', templated: true)]);
 * } catch (UnrenderableLinkException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::UnrenderableLink);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Core\Render\LinkHeader;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\UnrenderableLinkException;
 *
 * try {
 *     (new LinkHeader())->render([new Link('search', '/orders{?q}', templated: true)]);
 * } catch (UnrenderableLinkException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::UnrenderableLink);
 * ```
 *
 * References: ADR-003; RFC 8288 §3; JSON:API 1.1 §7.6; HAL §8.2;
 * KaririCode Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @api
 */
final class UnrenderableLinkException extends ConfigurationBase implements RepresentationException
{
    /** The relation that repeats; empty when the rule is not about one. */
    public private(set) string $relation = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::UnrenderableLink, message: $message);
    }

    public static function templateInLinkHeader(): self
    {
        return new self('A Link header takes no URI template.');
    }

    public static function templateInJsonApi(): self
    {
        return new self('JSON:API takes no URI template in a links object.');
    }

    public static function relationRepeatedInJsonApi(string $relation): self
    {
        $failure = new self('JSON:API takes one link per relation in a links object.');
        $failure->relation = $relation;

        return $failure;
    }

    public static function curiesRelationInHal(): self
    {
        return new self('HAL reserves the relation "curies" for the CURIEs of the renderer.');
    }
}
