<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidIdentityException ──────────────────────────────
// The type or the id of a resource out of the rules (code 4422).
// ─────────────────────────────────────────────────────────────────────

/**
 * The type or the id of a resource out of the rules of JSON:API, or an id
 * given without a type.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4422
 * (HateoasCode::InvalidIdentity). Its private constructor fixes the code;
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
 * use KaririCode\Hateoas\Exception\InvalidIdentityException;
 *
 * try {
 *     new Resource(type: 'order lines', id: '7');
 * } catch (InvalidIdentityException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidIdentity);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidIdentityException;
 *
 * try {
 *     new Resource(type: 'order lines', id: '7');
 * } catch (InvalidIdentityException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidIdentity);
 * ```
 *
 * References: ADR-003; JSON:API 1.1 §7.2.1; KaririCode Specification 4.8.1
 * §8.4; ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidIdentityException extends ConfigurationBase implements InvalidResourceException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidIdentity, message: $message);
    }

    public static function invalidType(): self
    {
        return new self('The type of a resource is letters and digits, with "-" or "_" inside, up to 128 characters.');
    }

    public static function invalidId(): self
    {
        return new self('The id of a resource is 1 to 1024 characters without control characters.');
    }

    public static function idWithoutType(): self
    {
        return new self('A resource gives its id a type.');
    }
}
