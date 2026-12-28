<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidLinksException ─────────────────────────────────
// Links that are not a list of Link (code 4424).
// ─────────────────────────────────────────────────────────────────────

/**
 * The links of a resource, a collection or a Link header that are not a
 * list of Link.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4424
 * (HateoasCode::InvalidLinks). Its private constructor fixes the code;
 * each named constructor states one rule. It implements
 * InvalidResourceException, so a catch of that name takes it with the
 * other failures of its block.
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
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidLinksException;
 *
 * try {
 *     new Resource(links: ['self' => '/orders/7']);
 * } catch (InvalidLinksException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidLinks);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidLinksException;
 *
 * try {
 *     new Resource(links: ['self' => '/orders/7']);
 * } catch (InvalidLinksException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidLinks);
 * ```
 *
 * References: ADR-001; KaririCode Specification 4.8.1 §8.4; ADR-005,
 * ADR-006.
 *
 * @api
 */
final class InvalidLinksException extends ConfigurationBase implements InvalidResourceException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidLinks, message: $message);
    }

    public static function notALinkList(): self
    {
        return new self('The links of a resource, a collection or a Link header are a list of Link.');
    }
}
