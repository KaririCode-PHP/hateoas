<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Resource;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Exception\InvalidResourceException;

// ── Service: Rules ───────────────────────────────────────────────────
// The checks a resource and a collection share.
// ─────────────────────────────────────────────────────────────────────

/**
 * State is what JSON encodes without a choice to make: properties named by
 * non-empty UTF-8 texts, holding null, booleans, integers, finite numbers,
 * UTF-8 texts and arrays of them, at most 64 levels deep; objects are the
 * application's to normalize first. Links are a list of `Link`.
 *
 * Preconditions: none.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     Rules::state(['total' => 120.5, 'tags' => ['gift']]);
 *
 * References: RFC 8259; ADR-001; SPEC-001 §2.
 *
 * @internal
 */
final readonly class Rules
{
    private const int DEPTH = 64;

    /**
     * @param array<array-key, mixed> $state
     *
     * @throws InvalidResourceException 4420 for state out of the rules
     */
    public static function state(array $state): void
    {
        foreach (array_keys($state) as $key) {
            if (!is_string($key) || $key === '' || preg_match('//u', $key) !== 1) {
                throw InvalidResourceException::invalidState('names each property with a non-empty UTF-8 text that is not an integer');
            }
        }

        self::values($state, 1);
    }

    /**
     * @param array<array-key, mixed> $links
     *
     * @throws InvalidResourceException 4424 for something else than a list of Link
     */
    public static function links(array $links): void
    {
        if (!array_is_list($links) || array_filter($links, static fn(mixed $link): bool => !$link instanceof Link) !== []) {
            throw InvalidResourceException::invalidLinks('of a resource or a collection are a list of Link');
        }
    }

    /** @param array<array-key, mixed> $values */
    private static function values(array $values, int $depth): void
    {
        if ($depth > self::DEPTH) {
            throw InvalidResourceException::invalidState('nests arrays at most 64 levels deep');
        }

        foreach (array_keys($values) as $key) {
            if (is_string($key) && preg_match('//u', $key) !== 1) {
                throw InvalidResourceException::invalidState('names its members in UTF-8');
            }

            self::value($values[$key], $depth);
        }
    }

    private static function value(mixed $value, int $depth): void
    {
        match (true) {
            is_array($value) => self::values($value, $depth + 1),
            $value === null, is_bool($value), is_int($value) => null,
            is_float($value) && is_finite($value), is_string($value) && preg_match('//u', $value) === 1 => null,
            default => throw InvalidResourceException::invalidState('holds only null, booleans, integers, finite numbers, UTF-8 texts and arrays of them'),
        };
    }
}
