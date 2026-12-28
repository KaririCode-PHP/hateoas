<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: ConflictingResourceException ──────────────────────────
// Two resources with one type and id (code 4443).
// ─────────────────────────────────────────────────────────────────────

/**
 * Two different resources with one type and id in one JSON:API document,
 * which JSON:API forbids.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4443
 * (HateoasCode::ConflictingResource). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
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
 * use KaririCode\Hateoas\Core\Render\JsonApiRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Core\Resource\ResourceCollection;
 * use KaririCode\Hateoas\Exception\ConflictingResourceException;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 *
 * $orders = new ResourceCollection('orders', [
 *     new Resource(['total' => 10], type: 'orders', id: '7'),
 *     new Resource(
 *         embedded: ['previous' => new Resource(['total' => 99], type: 'orders', id: '7')],
 *         type: 'orders',
 *         id: '8',
 *     ),
 * ]);
 *
 * try {
 *     (new JsonApiRenderer())->render($orders);
 * } catch (ConflictingResourceException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::ConflictingResource);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Render\JsonApiRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Core\Resource\ResourceCollection;
 * use KaririCode\Hateoas\Exception\ConflictingResourceException;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 *
 * $orders = new ResourceCollection('orders', [
 *     new Resource(['total' => 10], type: 'orders', id: '7'),
 *     new Resource(
 *         embedded: ['previous' => new Resource(['total' => 99], type: 'orders', id: '7')],
 *         type: 'orders',
 *         id: '8',
 *     ),
 * ]);
 *
 * try {
 *     (new JsonApiRenderer())->render($orders);
 * } catch (ConflictingResourceException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::ConflictingResource);
 * ```
 *
 * References: ADR-003; JSON:API 1.1 §7.1; KaririCode Specification 4.8.1
 * §8.4; ADR-005, ADR-006.
 *
 * @api
 */
final class ConflictingResourceException extends ConfigurationBase implements RepresentationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::ConflictingResource, message: $message);
    }

    public static function sameTypeAndId(): self
    {
        return new self('The JSON:API document holds two different resources with one type and id.');
    }
}
