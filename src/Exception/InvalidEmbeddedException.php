<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidEmbeddedException ──────────────────────────────
// Embedded resources out of their rules (code 4421).
// ─────────────────────────────────────────────────────────────────────

/**
 * Embedded resources that are not mapped by link relations to a Resource
 * or a list of Resource, or items of a collection that are not Resources.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4421
 * (HateoasCode::InvalidEmbedded). Its private constructor fixes the code;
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
 * use KaririCode\Hateoas\Exception\InvalidEmbeddedException;
 *
 * try {
 *     new Resource(embedded: ['Author' => new Resource(['name' => 'Ana'])]);
 * } catch (InvalidEmbeddedException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidEmbedded);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidEmbeddedException;
 *
 * try {
 *     new Resource(embedded: ['Author' => new Resource(['name' => 'Ana'])]);
 * } catch (InvalidEmbeddedException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidEmbedded);
 * ```
 *
 * References: ADR-001; ADR-003; KaririCode Specification 4.8.1 §8.4;
 * ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidEmbeddedException extends ConfigurationBase implements InvalidResourceException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidEmbedded, message: $message);
    }

    public static function notRelationsToResources(): self
    {
        return new self('The embedded resources map link relations to a Resource or a list of Resource.');
    }

    public static function itemsNotResources(): self
    {
        return new self('The items of a collection are a list of Resource, named by a link relation.');
    }
}
