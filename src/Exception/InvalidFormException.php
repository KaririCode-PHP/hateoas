<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidFormException ──────────────────────────────────
// A form of a resource built wrong (code 4426).
// ─────────────────────────────────────────────────────────────────────

/**
 * A HAL-FORMS template or property built against its rules: a method that
 * is not an HTTP token, properties that are not a list of Property with
 * each name once, a property whose name or texts are out of the rules, a
 * range or a step out of order, or templates that are not a map of names
 * to Template. The code that builds the response fixes it.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4426
 * (HateoasCode::InvalidForm). Its private constructor fixes the code; each
 * named constructor states one rule. It implements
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
 * use KaririCode\Hateoas\Core\Form\Template;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidFormException;
 *
 * try {
 *     new Template('PO ST');
 * } catch (InvalidFormException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidForm);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Form\Template;
 * use KaririCode\Hateoas\Exception\HateoasCode;
 * use KaririCode\Hateoas\Exception\InvalidFormException;
 *
 * try {
 *     new Template('PO ST');
 * } catch (InvalidFormException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->errorCode === HateoasCode::InvalidForm);
 * ```
 *
 * References: HAL-FORMS §3.2, §3.3; RFC 9110 §9.1; ADR-008; KaririCode
 * Specification 4.8.1 §8.4; ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidFormException extends ConfigurationBase implements InvalidResourceException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidForm, message: $message);
    }

    public static function methodNotAToken(): self
    {
        return new self('The method of a form is an HTTP method: a token, such as "POST" or "PATCH".');
    }

    public static function propertiesNotProperties(): self
    {
        return new self('The properties of a form are a list of Property, each name once.');
    }

    public static function propertyNameOutOfRules(): self
    {
        return new self('The name of a form property is 1 to 256 characters of UTF-8 text without control characters.');
    }

    public static function propertyTextOutOfRules(): self
    {
        return new self('The prompt, placeholder, regex and value of a form property are UTF-8 text without control characters, and the type a lower-case word such as "text" or "email".');
    }

    public static function rangeOutOfOrder(): self
    {
        return new self('A form property has a min not above its max, lengths of 0 or more with the least not above the most, and a step above 0; numbers are finite.');
    }

    public static function templatesNotTemplates(): self
    {
        return new self('The forms of a resource map names, such as "default", to Template: letters and digits, with ".", "_", "~", ":" or "-" after the first.');
    }
}
