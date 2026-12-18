<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Resource;

use KaririCode\Hateoas\Core\Form\Template;
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Exception\InvalidFormException;
use KaririCode\Hateoas\Exception\InvalidLinksException;
use KaririCode\Hateoas\Exception\InvalidResourceException;
use KaririCode\Hateoas\Exception\InvalidStateException;

// ── Service: Rules ───────────────────────────────────────────────────
// The checks a resource and a collection share.
// ─────────────────────────────────────────────────────────────────────

/**
 * State is what JSON encodes without a choice to make: properties named by
 * non-empty UTF-8 texts, holding null, booleans, integers, finite numbers,
 * UTF-8 texts and arrays of them, at most 64 levels deep; objects are the
 * application's to normalize first. Links are a list of `Link`; forms a
 * map of names to `Template`.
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
 * References: RFC 8259; HAL-FORMS §3.2; ADR-001; ADR-008; SPEC-001 §2.
 *
 * @internal
 */
final readonly class Rules
{
    private const int DEPTH = 64;

    /** The name of a form: letters and digits, with ".", "_", "~", ":" or "-" after the first (HAL-FORMS §3.2). */
    private const string FORM = '/\A[A-Za-z0-9][A-Za-z0-9._~:\-]{0,127}\z/';

    /**
     * @param array<array-key, mixed> $state
     *
     * @throws InvalidResourceException 4420 for state out of the rules
     */
    public static function state(array $state): void
    {
        foreach (array_keys($state) as $key) {
            if (!is_string($key) || $key === '' || preg_match('//u', $key) !== 1) {
                throw InvalidStateException::invalidPropertyName();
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
            throw InvalidLinksException::notALinkList();
        }
    }

    /**
     * @param array<array-key, mixed> $templates
     *
     * @throws InvalidResourceException 4426 for something else than a map of form names to Template
     */
    public static function templates(array $templates): void
    {
        foreach (array_keys($templates) as $name) {
            if (!is_string($name) || preg_match(self::FORM, $name) !== 1 || !$templates[$name] instanceof Template) {
                throw InvalidFormException::templatesNotTemplates();
            }
        }
    }

    /** @param array<array-key, mixed> $values */
    private static function values(array $values, int $depth): void
    {
        if ($depth > self::DEPTH) {
            throw InvalidStateException::nestedTooDeep();
        }

        foreach (array_keys($values) as $key) {
            if (is_string($key) && preg_match('//u', $key) !== 1) {
                throw InvalidStateException::memberNameNotUtf8();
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
            default => throw InvalidStateException::notAJsonValue(),
        };
    }
}
