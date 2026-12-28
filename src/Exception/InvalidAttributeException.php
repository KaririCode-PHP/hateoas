<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidAttributeException ─────────────────────────────
// An attribute of a link out of its rule (code 4402).
// ─────────────────────────────────────────────────────────────────────

/**
 * A type, title, hreflang, name, profile or deprecation of a link out of
 * its rule.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4402
 * (HateoasCode::InvalidAttribute). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
 * InvalidLinkException, so a catch of that name takes it with the other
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
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidAttributeException;
 *
 * try {
 *     new Link('self', '/orders/7', hreflang: 'pt_BR');
 * } catch (InvalidAttributeException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidAttribute);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidAttributeException;
 *
 * try {
 *     new Link('self', '/orders/7', hreflang: 'pt_BR');
 * } catch (InvalidAttributeException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidAttribute);
 * ```
 *
 * References: ADR-002; RFC 8288 §3.4; RFC 5646; KaririCode Specification
 * 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidAttributeException extends ConfigurationBase implements InvalidLinkException
{
    /** The attribute of the link, as Link names it: type, title, hreflang, name, profile or deprecation. */
    public private(set) string $attribute = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidAttribute, message: $message);
    }

    public static function notAMediaType(): self
    {
        $failure = new self('The type of a link is a media type, such as "application/json".');
        $failure->attribute = 'type';

        return $failure;
    }

    public static function notATitle(): self
    {
        $failure = new self('The title of a link is UTF-8 text of 1 to 512 characters without control characters.');
        $failure->attribute = 'title';

        return $failure;
    }

    public static function notALanguageTag(): self
    {
        $failure = new self('The hreflang of a link is a language tag, such as "pt-BR".');
        $failure->attribute = 'hreflang';

        return $failure;
    }

    public static function notAName(): self
    {
        $failure = new self('The name of a link is 1 to 128 letters, digits and ". _ ~ : -".');
        $failure->attribute = 'name';

        return $failure;
    }

    public static function profileNotAbsolute(): self
    {
        $failure = new self('The profile of a link is an absolute URI, not of the "javascript", "vbscript" or "data" scheme.');
        $failure->attribute = 'profile';

        return $failure;
    }

    public static function deprecationNotAbsolute(): self
    {
        $failure = new self('The deprecation of a link is an absolute URI, not of the "javascript", "vbscript" or "data" scheme.');
        $failure->attribute = 'deprecation';

        return $failure;
    }
}
