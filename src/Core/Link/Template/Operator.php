<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Link\Template;

// ── Enum: Operator ───────────────────────────────────────────────────
// The operator of a URI template expression (RFC 6570 §2.2).
// ─────────────────────────────────────────────────────────────────────

/**
 * What an expression's operator does to its values, by the table of RFC
 * 6570, Appendix A: the text that opens the expansion, the separator
 * between values, whether values are named, what follows a name with an
 * empty value, and whether reserved characters pass unencoded. The enum is
 * backed (ARFA 1.3 E-003): the template names the operator by its
 * character, and the simple expansion by none.
 *
 * Preconditions: none.
 *
 * Thread-safety: an enum.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     Operator::from('?')->separator(); // "&"
 *
 * References: RFC 6570 §2.2 and Appendix A.
 *
 * @internal
 */
enum Operator: string
{
    case Simple = '';
    case Reserved = '+';
    case Fragment = '#';
    case Label = '.';
    case Path = '/';
    case PathParameter = ';';
    case Query = '?';
    case QueryContinuation = '&';

    /** What opens a non-empty expansion. */
    public function first(): string
    {
        return $this === self::Reserved ? '' : $this->value;
    }

    /** What separates two values. */
    public function separator(): string
    {
        return match ($this) {
            self::Simple, self::Reserved, self::Fragment => ',',
            self::Query => '&',
            default => $this->value,
        };
    }

    /** Whether each value comes as `name=value`. */
    public function named(): bool
    {
        return $this === self::PathParameter || $this === self::Query || $this === self::QueryContinuation;
    }

    /** What follows the name of an empty value. */
    public function ifEmpty(): string
    {
        return $this === self::Query || $this === self::QueryContinuation ? '=' : '';
    }

    /** Whether reserved characters and percent-encoded triplets pass unencoded. */
    public function allowsReserved(): bool
    {
        return $this === self::Reserved || $this === self::Fragment;
    }
}
