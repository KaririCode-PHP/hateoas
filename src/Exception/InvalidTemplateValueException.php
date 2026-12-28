<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidTemplateValueException ─────────────────────────
// A value a URI template cannot expand (code 4404).
// ─────────────────────────────────────────────────────────────────────

/**
 * A value given to a URI template that the template cannot expand: a
 * prefix on a list or a map, or a value of another type.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4404
 * (HateoasCode::InvalidTemplateValue). Its private constructor fixes the
 * code; each named constructor states one rule. It implements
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
 * use KaririCode\Hateoas\Core\Link\UriTemplate;
 * use KaririCode\Hateoas\Exception\InvalidTemplateValueException;
 *
 * try {
 *     (new UriTemplate('/search{?q:3}'))->expand(['q' => ['a', 'b']]);
 * } catch (InvalidTemplateValueException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->variable === 'q');
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\UriTemplate;
 * use KaririCode\Hateoas\Exception\InvalidTemplateValueException;
 *
 * try {
 *     (new UriTemplate('/search{?q:3}'))->expand(['q' => ['a', 'b']]);
 * } catch (InvalidTemplateValueException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->variable === 'q');
 * ```
 *
 * References: ADR-002; RFC 6570 §3.2.1; KaririCode Specification 4.8.1
 * §8.4; ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidTemplateValueException extends ConfigurationBase implements InvalidLinkException
{
    /** The name of the template variable, as the template writes it. */
    public private(set) string $variable = '';

    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidTemplateValue, message: $message);
    }

    public static function prefixOnComposite(string $variable): self
    {
        $failure = new self('The value of the template variable ' . self::quote($variable) . ' takes no prefix: it is a list or a map.');
        $failure->variable = $variable;

        return $failure;
    }

    public static function notExpandable(string $variable): self
    {
        $failure = new self('The value of the template variable ' . self::quote($variable) . ' is a UTF-8 text, an integer or a finite number, or a list or a map of them.');
        $failure->variable = $variable;

        return $failure;
    }
}
