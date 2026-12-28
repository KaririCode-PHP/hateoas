<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidStateException ─────────────────────────────────
// The state of a resource JSON cannot encode as it is (code 4420).
// ─────────────────────────────────────────────────────────────────────

/**
 * The state of a resource that JSON cannot encode as it is: a property
 * name that is empty, an integer or not UTF-8, arrays nested too deep, or
 * a value other than null, a boolean, a number, a text or an array.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4420
 * (HateoasCode::InvalidState). Its private constructor fixes the code;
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
 * use KaririCode\Hateoas\Exception\InvalidStateException;
 *
 * try {
 *     new Resource(['price' => NAN]);
 * } catch (InvalidStateException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidState);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidStateException;
 *
 * try {
 *     new Resource(['price' => NAN]);
 * } catch (InvalidStateException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidState);
 * ```
 *
 * References: ADR-001; RFC 8259; KaririCode Specification 4.8.1 §8.4;
 * ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidStateException extends ConfigurationBase implements InvalidResourceException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidState, message: $message);
    }

    public static function invalidPropertyName(): self
    {
        return new self('The state of a resource names each property with a non-empty UTF-8 text that is not an integer.');
    }

    public static function nestedTooDeep(): self
    {
        return new self('The state of a resource nests arrays at most 64 levels deep.');
    }

    public static function memberNameNotUtf8(): self
    {
        return new self('The state of a resource names its members in UTF-8.');
    }

    public static function notAJsonValue(): self
    {
        return new self('The state of a resource holds only null, booleans, integers, finite numbers, UTF-8 texts and arrays of them.');
    }
}
