<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Link\Template;

use KaririCode\Hateoas\Exception\InvalidLinkException;

// ── Value: Expression ────────────────────────────────────────────────
// One `{…}` of a URI template and its expansion (RFC 6570 §3.2).
// ─────────────────────────────────────────────────────────────────────

/**
 * An operator and its variables, expanded by the algorithm of RFC 6570,
 * Appendix A: an undefined variable (null, or a list or map without a
 * defined member) is skipped; a text is cut to its prefix and encoded; a
 * list or a map joins its members with `,`, or with the operator's
 * separator when exploded; named operators (`;`, `?`, `&`) put the name
 * before each value.
 *
 * Preconditions: values are texts, integers or finite floats, or lists and
 * maps of them.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     Expression::parse('?x,y', 0)->expand(['x' => 1024, 'y' => 768]); // "?x=1024&y=768"
 *
 * References: RFC 6570 §2.2, §3.2 and Appendix A.
 *
 * @internal
 */
final readonly class Expression
{
    /** @param non-empty-list<VarSpec> $variables */
    private function __construct(
        public Operator $operator,
        public array $variables,
    ) {}

    /**
     * @throws InvalidLinkException 4403 for an expression out of the grammar
     */
    public static function parse(string $body, int $offset): self
    {
        $first = substr($body, 0, 1);

        if (in_array(needle: $first, haystack: ['=', ',', '!', '@', '|'], strict: true)) {
            throw InvalidLinkException::invalidTemplate($offset, 'the operators "=", ",", "!", "@" and "|" are reserved for future extensions');
        }

        $operator = $first === '' ? null : Operator::tryFrom($first);
        $list = $operator === null ? $body : substr($body, 1);

        if ($list === '') {
            throw InvalidLinkException::invalidTemplate($offset, 'an expression names at least one variable');
        }

        return new self(
            operator: $operator ?? Operator::Simple,
            variables: array_map(static fn(string $spec): VarSpec => VarSpec::parse($spec, $offset), explode(',', $list)),
        );
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @throws InvalidLinkException 4404 for a value of another type, or a prefix on a list or a map
     */
    public function expand(array $values): string
    {
        $pieces = [];

        foreach ($this->variables as $variable) {
            $piece = $this->piece($variable, $values[$variable->name] ?? null);

            if ($piece !== null) {
                $pieces[] = $piece;
            }
        }

        return $pieces === [] ? '' : $this->operator->first() . implode($this->operator->separator(), $pieces);
    }

    /** The expansion of one variable; null when it is undefined. */
    private function piece(VarSpec $variable, mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_array($value) => $this->composite($variable, $value),
            default => $this->text($variable, self::scalar($variable, $value)),
        };
    }

    private function text(VarSpec $variable, string $value): string
    {
        $cut = $variable->prefix === null ? $value : mb_substr(string: $value, start: 0, length: $variable->prefix, encoding: 'UTF-8');
        $encoded = Encoder::encode($cut, $this->operator->allowsReserved());

        if (!$this->operator->named()) {
            return $encoded;
        }

        return $variable->name . ($cut === '' ? $this->operator->ifEmpty() : '=' . $encoded);
    }

    /**
     * A list or a map; null when no member is defined.
     *
     * @param array<array-key, mixed> $value
     */
    private function composite(VarSpec $variable, array $value): ?string
    {
        if ($variable->prefix !== null) {
            throw InvalidLinkException::invalidTemplateValue($variable->name, 'takes no prefix: it is a list or a map');
        }

        $members = array_filter($value, static fn(mixed $member): bool => $member !== null);

        return match (true) {
            $members === [] => null,
            array_is_list($value) => $this->list($variable, $members),
            default => $this->map($variable, $members),
        };
    }

    /** @param array<array-key, mixed> $items the defined members, in order */
    private function list(VarSpec $variable, array $items): string
    {
        $reserved = $this->operator->allowsReserved();

        if (!$variable->explode) {
            $joined = implode(',', array_map(static fn(mixed $item): string => Encoder::encode(self::scalar($variable, $item), $reserved), $items));

            return $this->operator->named() ? $variable->name . '=' . $joined : $joined;
        }

        return implode($this->operator->separator(), array_map(fn(mixed $item): string => $this->text($variable, self::scalar($variable, $item)), $items));
    }

    /** @param array<array-key, mixed> $pairs */
    private function map(VarSpec $variable, array $pairs): string
    {
        $reserved = $this->operator->allowsReserved();
        $pieces = [];

        foreach (array_keys($pairs) as $key) {
            $name = Encoder::encode((string) $key, $reserved);
            $text = self::scalar($variable, $pairs[$key]);
            $pieces[] = $variable->explode ? $this->exploded($name, $text) : $name . ',' . Encoder::encode($text, $reserved);
        }

        if ($variable->explode) {
            return implode($this->operator->separator(), $pieces);
        }

        return ($this->operator->named() ? $variable->name . '=' : '') . implode(',', $pieces);
    }

    /** One pair of an exploded map: `key=value`, or the key alone, or with `=`, for an empty value of a named operator. */
    private function exploded(string $name, string $text): string
    {
        if ($text === '' && $this->operator->named()) {
            return $name . $this->operator->ifEmpty();
        }

        return $name . '=' . Encoder::encode($text, $this->operator->allowsReserved());
    }

    /** A member as text: a UTF-8 text, an integer or a finite float. */
    private static function scalar(VarSpec $variable, mixed $value): string
    {
        return match (true) {
            is_string($value) && preg_match('//u', $value) === 1 => $value,
            is_int($value) => (string) $value,
            is_float($value) && is_finite($value) => (string) $value,
            default => throw InvalidLinkException::invalidTemplateValue($variable->name, 'is a UTF-8 text, an integer or a finite number, or a list or a map of them'),
        };
    }
}
