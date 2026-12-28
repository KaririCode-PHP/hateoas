<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidHrefException ──────────────────────────────────
// The target of a link out of its rules (code 4400).
// ─────────────────────────────────────────────────────────────────────

/**
 * The target of a link that is no URI reference, an empty URI template, a
 * scheme a client would run, or a page path with a query.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4400
 * (HateoasCode::InvalidHref). Its private constructor fixes the code; each
 * named constructor states one rule. It implements InvalidLinkException,
 * so a catch of that name takes it with the other failures of its block.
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
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidHrefException;
 *
 * try {
 *     new Link('self', 'javascript:alert(1)');
 * } catch (InvalidHrefException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidHref);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidHrefException;
 *
 * try {
 *     new Link('self', 'javascript:alert(1)');
 * } catch (InvalidHrefException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidHref);
 * ```
 *
 * References: ADR-002; RFC 3986 §4.1; RFC 8288 §3.1; KaririCode
 * Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidHrefException extends ConfigurationBase implements InvalidLinkException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidHref, message: $message);
    }

    public static function activeScheme(): self
    {
        return new self('The href of a link names no "javascript", "vbscript" or "data" scheme, which a client would run.');
    }

    public static function emptyTemplate(): self
    {
        return new self('The href of a templated link is a URI template that is not empty.');
    }

    public static function notAUriReference(): self
    {
        return new self('The href of a link is a URI reference: not empty, without whitespace, control characters, quotes, braces or "<>\\^`|".');
    }

    public static function notAPagePath(): self
    {
        return new self('The path of page links is a path without a query or fragment.');
    }
}
