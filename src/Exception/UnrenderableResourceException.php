<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: UnrenderableResourceException ─────────────────────────
// A resource the format cannot write (code 4444).
// ─────────────────────────────────────────────────────────────────────

/**
 * A resource HAL cannot write: one without a property, a link or an
 * embedded resource.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4444
 * (HateoasCode::UnrenderableResource). Its private constructor fixes the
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
 * use KaririCode\Hateoas\Core\Render\HalRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\UnrenderableResourceException;
 *
 * try {
 *     (new HalRenderer())->render(new Resource());
 * } catch (UnrenderableResourceException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::UnrenderableResource);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Render\HalRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\UnrenderableResourceException;
 *
 * try {
 *     (new HalRenderer())->render(new Resource());
 * } catch (UnrenderableResourceException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::UnrenderableResource);
 * ```
 *
 * References: ADR-003; HAL §4; KaririCode Specification 4.8.1 §8.4;
 * ADR-005, ADR-006.
 *
 * @api
 */
final class UnrenderableResourceException extends ConfigurationBase implements RepresentationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::UnrenderableResource, message: $message);
    }

    public static function emptyInHal(): self
    {
        return new self('HAL writes each resource as an object: give it a property, a link or an embedded resource.');
    }
}
