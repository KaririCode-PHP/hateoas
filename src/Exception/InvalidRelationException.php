<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidRelationException ──────────────────────────────
// A link relation out of its grammar (code 4401).
// ─────────────────────────────────────────────────────────────────────

/**
 * A link relation that is neither a lowercase registered name nor a URI or
 * CURIE for an extension.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4401
 * (HateoasCode::InvalidRelation). Its private constructor fixes the code;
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
 * use KaririCode\Hateoas\Exception\InvalidRelationException;
 *
 * try {
 *     new Link('Self', '/orders/7');
 * } catch (InvalidRelationException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidRelation);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Link;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidRelationException;
 *
 * try {
 *     new Link('Self', '/orders/7');
 * } catch (InvalidRelationException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidRelation);
 * ```
 *
 * References: ADR-002; RFC 8288 §2.1; KaririCode Specification 4.8.1 §8.4;
 * ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidRelationException extends ConfigurationBase implements InvalidLinkException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidRelation, message: $message);
    }

    public static function notARelation(): self
    {
        return new self('A link relation is a lowercase registered name, such as "self" or "next", or a URI or CURIE for an extension.');
    }
}
