<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Core\Pagination;

use KaririCode\Hateoas\Exception\InvalidResourceException;

// ── Value: Page ──────────────────────────────────────────────────────
// Where a page stands in its collection.
// ─────────────────────────────────────────────────────────────────────

/**
 * A page number and size, with either the total of the collection or
 * whether more pages follow, for a store that does not count. From them
 * come the previous, next and last pages `PageLinks` points to; an empty
 * collection has one page, the first.
 *
 * Preconditions: none; the constructor checks every field.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     (new Page(number: 2, size: 20, total: 45))->last(); // 3
 *     (new Page(number: 2, size: 20, more: false))->next(); // null
 *
 * References: RFC 8288 §2.1.1, the first, prev, next and last relations;
 * SPEC-001 §4.
 *
 * @api
 */
final readonly class Page
{
    /**
     * @throws InvalidResourceException 4423 for a number or size below 1, a total below 0, or both or neither of total and more
     */
    public function __construct(
        public int $number,
        public int $size,
        public ?int $total = null,
        public ?bool $more = null,
    ) {
        if ($number < 1 || $size < 1 || ($total !== null && $total < 0)) {
            throw InvalidResourceException::invalidPage('has a number and a size of 1 or more, and a total of 0 or more');
        }

        if (($total === null) === ($more === null)) {
            throw InvalidResourceException::invalidPage('knows its total or whether more pages follow: one of the two');
        }
    }

    /** The last page, when the total is known: 1 for an empty collection. */
    public function last(): ?int
    {
        return $this->total === null ? null : max(1, intdiv($this->total, $this->size) + ($this->total % $this->size === 0 ? 0 : 1));
    }

    /** The page after this one; null on the last. */
    public function next(): ?int
    {
        $last = $this->last();
        $more = $last === null ? $this->more === true : $this->number < $last;

        return $more ? $this->number + 1 : null;
    }

    /** The page before this one; null on the first. */
    public function previous(): ?int
    {
        $last = $this->last() ?? $this->number;

        return $this->number > 1 ? min($this->number - 1, $last) : null;
    }
}
