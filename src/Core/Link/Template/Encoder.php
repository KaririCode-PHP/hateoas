<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Link\Template;

// ── Service: Encoder ─────────────────────────────────────────────────
// Percent-encoding for template expansion (RFC 6570 §1.6, §3.2.1).
// ─────────────────────────────────────────────────────────────────────

/**
 * Encodes a value as its expansion needs: every character but the
 * unreserved ones (`A–Z a–z 0–9 - . _ ~`) as percent-encoded UTF-8 bytes,
 * or, for `+` and `#` expansions and for literals, reserved characters and
 * percent-encoded triplets kept as they are.
 *
 * Preconditions: the text is UTF-8.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     Encoder::encode('Hello World!', reserved: false); // "Hello%20World%21"
 *
 * References: RFC 6570 §1.6 and §3.2.1; RFC 3986 §2.
 *
 * @internal
 */
final readonly class Encoder
{
    /** A percent-encoded triplet, kept, or one byte outside the unreserved and reserved sets, encoded. */
    private const string OUTSIDE_RESERVED = '/%[0-9A-Fa-f]{2}|[^A-Za-z0-9\-._~:\/?#\[\]@!$&\'()*+,;=]/';

    public static function encode(string $text, bool $reserved): string
    {
        return $reserved ? self::reserved($text) : rawurlencode($text);
    }

    /** Unreserved and reserved characters and percent-encoded triplets kept; every other byte encoded. */
    public static function reserved(string $text): string
    {
        return (string) preg_replace_callback(
            pattern: self::OUTSIDE_RESERVED,
            callback: static fn(array $match): string => strlen($match[0]) === 3 ? $match[0] : rawurlencode($match[0]),
            subject: $text,
        );
    }
}
