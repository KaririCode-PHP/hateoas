<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Link\Template;

// ── Core: PathOfTemplate ─────────────────────────────────────────────
// Whether values lead a link out of the path its template wrote.
// ─────────────────────────────────────────────────────────────────────

/**
 * RFC 6570 encodes neither "." nor an empty value. A client resolves a
 * segment "." or "..", so a value "..", encoded or not, leads the link to
 * another path, and an empty value at the start leaves "//", which names a
 * host. Both are told from what the template wrote itself, such as "../".
 *
 * Preconditions: the template parses (UriTemplate), and the reference came
 * from it.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Hateoas\Core\Link\Template\PathOfTemplate;
 *
 * assert(PathOfTemplate::isLeft('/users/{id}/orders', '/users/../orders'));
 * assert(PathOfTemplate::isLeft('/{tenant}/{slug}', '//evil.example'));
 * assert(!PathOfTemplate::isLeft('../{file}', '../report.pdf'));
 * ```
 *
 * References: RFC 3986 §3.3, §4.2 and §5.2.4; RFC 6570 §3.2; ADR-002.
 *
 * @see https://www.rfc-editor.org/rfc/rfc3986#section-5.2.4
 *
 * @internal
 */
final readonly class PathOfTemplate
{
    /** A segment a client resolves away; it reads "%2e" as "." (WHATWG URL). */
    private const string DOTS = '/\A(?:\.|%2e){1,2}\z/i';

    /** An expression of a template, with its operator. */
    private const string EXPRESSION = '/\{([+#.\/;?&]?)[^}]*\}/';

    private function __construct() {}

    public static function isLeft(string $template, string $reference): bool
    {
        $written = (string) preg_replace_callback(self::EXPRESSION, static fn(array $part): string => ($part[1] === '+' ? '' : $part[1]) . 'x', $template);

        return (str_starts_with($reference, '//') && !str_starts_with($written, '//')) || self::dotSegments($reference) > self::dotSegments($written);
    }

    /** How many segments of the path are "." or "..". */
    public static function dotSegments(string $reference): int
    {
        $segments = explode('/', substr($reference, 0, strcspn($reference, '?#')));

        return count(array_filter($segments, static fn(string $segment): bool => preg_match(self::DOTS, $segment) === 1));
    }
}
