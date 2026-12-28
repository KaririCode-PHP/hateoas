<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidTemplateException ──────────────────────────────
// A URI template out of RFC 6570 (code 4403).
// ─────────────────────────────────────────────────────────────────────

/**
 * A URI template that breaks the grammar of RFC 6570, with the character
 * where it breaks.
 *
 * One final class per failure (KaririCode Specification 4.8.1 §8.4,
 * ADR-006): a kariricode/contract Configuration failure, code HA_4403
 * (HateoasCode::InvalidTemplate). Its private constructor fixes the code;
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
 * use KaririCode\Hateoas\Core\Link\UriTemplate;
 * use KaririCode\Hateoas\Exception\InvalidTemplateException;
 *
 * try {
 *     new UriTemplate('/orders{?page');
 * } catch (InvalidTemplateException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->offset === 7);
 * ```
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\UriTemplate;
 * use KaririCode\Hateoas\Exception\InvalidTemplateException;
 *
 * try {
 *     new UriTemplate('/orders{?page');
 * } catch (InvalidTemplateException $e) {
 *     $refused = $e;
 * }
 *
 * assert(isset($refused));
 * assert($refused->offset === 7);
 * ```
 *
 * References: ADR-002; RFC 6570 §2; KaririCode Specification 4.8.1 §8.4;
 * ADR-005, ADR-006.
 *
 * @api
 */
final class InvalidTemplateException extends ConfigurationBase implements InvalidLinkException
{
    /** The character of the template, from 0, where the grammar breaks. */
    public private(set) int $offset = 0;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: HateoasCode::InvalidTemplate, message: $message);
    }

    public static function notUtf8(): self
    {
        $failure = new self('The URI template breaks RFC 6570 at character 0: a template is UTF-8.');
        $failure->offset = 0;

        return $failure;
    }

    public static function unclosedExpression(int $offset): self
    {
        $failure = new self('The URI template breaks RFC 6570 at character ' . $offset . ': an expression ends with "}".');
        $failure->offset = $offset;

        return $failure;
    }

    public static function braceInExpression(int $offset): self
    {
        $failure = new self('The URI template breaks RFC 6570 at character ' . $offset . ': an expression holds no "{".');
        $failure->offset = $offset;

        return $failure;
    }

    public static function invalidLiteral(int $offset): self
    {
        $failure = new self('The URI template breaks RFC 6570 at character ' . $offset . ': a literal holds no space, control character, double quote, "%" outside a triplet, "<", ">", "\\", "^", "`", "|" or "}".');
        $failure->offset = $offset;

        return $failure;
    }

    public static function invalidVariable(int $offset): self
    {
        $failure = new self('The URI template breaks RFC 6570 at character ' . $offset . ': a variable is a name of letters, digits, "_" and dots, with ":1" to ":9999" or "*" after it.');
        $failure->offset = $offset;

        return $failure;
    }

    public static function reservedOperator(int $offset): self
    {
        $failure = new self('The URI template breaks RFC 6570 at character ' . $offset . ': the operators "=", ",", "!", "@" and "|" are reserved for future extensions.');
        $failure->offset = $offset;

        return $failure;
    }

    public static function emptyExpression(int $offset): self
    {
        $failure = new self('The URI template breaks RFC 6570 at character ' . $offset . ': an expression names at least one variable.');
        $failure->offset = $offset;

        return $failure;
    }
}
