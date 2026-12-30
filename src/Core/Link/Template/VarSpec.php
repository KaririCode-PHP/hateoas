<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Link\Template;

use KaririCode\Hateoas\Exception\InvalidLinkException;
use KaririCode\Hateoas\Exception\InvalidTemplateException;

// ── Value: VarSpec ───────────────────────────────────────────────────
// A variable of an expression, with its modifier (RFC 6570 §2.3, §2.4).
// ─────────────────────────────────────────────────────────────────────

/**
 * A variable name, made of letters, digits, `_` and percent-encoded
 * triplets with single dots between them, and at most one modifier: a
 * prefix of 1 to 9999 characters (`{var:3}`) or explode (`{list*}`).
 *
 * Preconditions: none; `parse()` refuses a varspec out of the grammar.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     VarSpec::parse('var:3', 7)->prefix; // 3
 *
 * References: RFC 6570 §2.3 and §2.4.
 *
 * @internal
 */
final readonly class VarSpec
{
    private const string GRAMMAR = '/\A(?<name>(?:[A-Za-z0-9_]|%[0-9A-Fa-f]{2})(?:\.?(?:[A-Za-z0-9_]|%[0-9A-Fa-f]{2}))*)(?:(?<explode>\*)|:(?<prefix>[1-9][0-9]{0,3}))?\z/';

    private function __construct(
        public string $name,
        public ?int $prefix,
        public bool $explode,
    ) {}

    /**
     * @throws InvalidLinkException 4403 for a varspec out of the grammar
     */
    public static function parse(string $text, int $offset): self
    {
        // The backslash is needed: without it, the tracing JIT of PHP before 8.4.29 and 8.5.14 loses $parts (php-src GH-25359).
        if (\preg_match(pattern: self::GRAMMAR, subject: $text, matches: $parts, flags: PREG_UNMATCHED_AS_NULL) !== 1) {
            throw InvalidTemplateException::invalidVariable($offset);
        }

        return new self(
            name: (string) $parts['name'],
            prefix: $parts['prefix'] === null ? null : (int) $parts['prefix'],
            explode: $parts['explode'] !== null,
        );
    }
}
