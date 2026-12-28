<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: MissingIdentityException ──────────────────────────────
// A resource without type and id in JSON:API (code 4441).
// ─────────────────────────────────────────────────────────────────────

/**
 * A resource without a type and an id in a JSON:API document, which
 * identifies every resource.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4441
 * (HateoasCode::MissingIdentity). Its private constructor fixes the code;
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
 * use KaririCode\Hateoas\Core\Render\JsonApiRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\MissingIdentityException;
 *
 * try {
 *     (new JsonApiRenderer())->render(new Resource(['total' => 3]));
 * } catch (MissingIdentityException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::MissingIdentity);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Render\JsonApiRenderer;
 * use KaririCode\Hateoas\Core\Resource\Resource;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\MissingIdentityException;
 *
 * try {
 *     (new JsonApiRenderer())->render(new Resource(['total' => 3]));
 * } catch (MissingIdentityException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::MissingIdentity);
 * ```
 *
 * References: ADR-003; JSON:API 1.1 §7.2; KaririCode Specification 4.8.1
 * §8.4; ADR-005, ADR-006.
 *
 * @api
 */
final class MissingIdentityException extends ConfigurationBase implements RepresentationException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::MissingIdentity, message: $message);
    }

    public static function inJsonApi(): self
    {
        return new self('A JSON:API document needs a type and an id on every resource.');
    }
}
