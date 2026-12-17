<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Pagination;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Exception\HypermediaConfigurationException;
use KaririCode\Hateoas\Exception\InvalidLinkException;
use KaririCode\Hateoas\Exception\InvalidResourceException;

// ── Service: PageLinks ───────────────────────────────────────────────
// The self, first, prev, next and last links of a page.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes the links of a page: the request's own query parameters kept
 * (its filter and sort), the page's number and size set, the query
 * encoded as RFC 3986 asks (`page%5Bnumber%5D=2`). `prev` is left out on
 * the first page, `next` on the last, and `last` when the total is not
 * known. The parameter names default to JSON:API's `page[number]` and
 * `page[size]`, the ones kariricode/query-filter reads.
 *
 * Preconditions: the path is a URI reference without a query or fragment.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     (new PageLinks())->links('/orders', ['sort' => '-total'], new Page(number: 2, size: 20, total: 45));
 *     // self, first, prev (1), next (3) and last (3), each "/orders?sort=-total&page%5Bnumber%5D=…&page%5Bsize%5D=20"
 *
 * References: RFC 8288 §2.1.1; RFC 3986 §3.4; JSON:API 1.1,
 * "Pagination"; SPEC-001 §4.
 *
 * @api
 */
final readonly class PageLinks
{
    /** A query parameter name, with up to three bracketed keys: `page`, `page[number]`. */
    private const string PARAMETER = '/\A[A-Za-z_][A-Za-z0-9_.\-]*(?:\[[A-Za-z0-9_.\-]+\]){0,3}\z/';

    /** A path: a URI reference without whitespace, control characters, quotes, braces, `<>\^`|`, query or fragment. */
    private const string PATH = '/\A[^\x00-\x20\x7F"<>\\\\^`{|}?#]+\z/u';

    /** @var non-empty-list<string> */
    private array $numberPath;

    /** @var non-empty-list<string> */
    private array $sizePath;

    /**
     * @throws HypermediaConfigurationException 4470 for a parameter that is no query parameter name, or names that clash
     */
    public function __construct(
        public string $numberParameter = 'page[number]',
        public string $sizeParameter = 'page[size]',
    ) {
        $this->numberPath = self::path('numberParameter', $numberParameter);
        $this->sizePath = self::path('sizeParameter', $sizeParameter);
        $shorter = min(count($this->numberPath), count($this->sizePath));

        if (array_slice($this->numberPath, 0, $shorter) === array_slice($this->sizePath, 0, $shorter)) {
            throw HypermediaConfigurationException::invalidSetting('sizeParameter', 'is not numberParameter, nor a key inside it or around it');
        }
    }

    /**
     * @param array<array-key, mixed> $query the request's query parameters
     *
     * @return list<Link> self, first, prev, next and last, those the page has
     *
     * @throws InvalidLinkException 4400 for a path out of the rules
     * @throws InvalidResourceException 4423 for a query with something else than texts, numbers, booleans and arrays
     */
    public function links(string $path, array $query, Page $page): array
    {
        if (preg_match(self::PATH, $path) !== 1) {
            throw InvalidLinkException::invalidHref('of a page is a path without a query or fragment');
        }

        self::checkQuery($query, 1);
        $numbers = array_filter(
            ['self' => $page->number, 'first' => 1, 'prev' => $page->previous(), 'next' => $page->next(), 'last' => $page->last()],
            static fn(?int $number): bool => $number !== null,
        );

        return array_map(
            fn(string $rel, int $number): Link => new Link(rel: $rel, href: $path . '?' . $this->query(query: $query, number: $number, size: $page->size)),
            array_keys($numbers),
            $numbers,
        );
    }

    /** @param array<array-key, mixed> $query */
    private function query(array $query, int $number, int $size): string
    {
        $numbered = self::set(query: $query, path: $this->numberPath, value: $number);
        $paged = self::set(query: $numbered, path: $this->sizePath, value: $size);

        return http_build_query(data: $paged, numeric_prefix: '', arg_separator: '&', encoding_type: PHP_QUERY_RFC3986);
    }

    /**
     * @param array<array-key, mixed> $query
     * @param non-empty-list<string>  $path
     *
     * @return array<array-key, mixed>
     */
    private static function set(array $query, array $path, int $value): array
    {
        $rest = array_slice($path, 1);
        $query[$path[0]] = $rest === [] ? $value : self::set(query: self::nested($query[$path[0]] ?? null), path: $rest, value: $value);

        return $query;
    }

    /**
     * An array to set a key in: the value itself, or an empty one in place of a text.
     *
     * @return array<array-key, mixed>
     */
    private static function nested(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /** @param array<array-key, mixed> $query */
    private static function checkQuery(array $query, int $depth): void
    {
        foreach (array_keys($query) as $key) {
            self::checkValue($query[$key], $depth);
        }
    }

    private static function checkValue(mixed $value, int $depth): void
    {
        $fits = is_array($value) ? $depth < 8 : is_scalar($value) || $value === null;

        if (!$fits) {
            throw InvalidResourceException::invalidPage('keeps a query of texts, numbers, booleans and arrays of them, at most 8 levels deep');
        }

        if (is_array($value)) {
            self::checkQuery($value, $depth + 1);
        }
    }

    /**
     * The keys of a parameter name: `page[number]` is `page`, then `number`.
     *
     * @return non-empty-list<string>
     */
    private static function path(string $setting, string $name): array
    {
        if (preg_match(self::PARAMETER, $name) !== 1) {
            throw HypermediaConfigurationException::invalidSetting($setting, 'is a query parameter name, with up to three bracketed keys, such as "page[number]"');
        }

        return explode('[', str_replace(']', '', $name));
    }
}
