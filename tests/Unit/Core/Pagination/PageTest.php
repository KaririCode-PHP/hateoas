<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Pagination;

use KaririCode\Hateoas\Core\Pagination\Page;
use KaririCode\Hateoas\Exception\InvalidPageException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Page::class)]
#[CoversClass(InvalidPageException::class)]
final class PageTest extends TestCase
{
    /** @return iterable<string, array{Page, ?int, ?int, ?int}> */
    public static function pages(): iterable
    {
        yield 'the first of three' => [new Page(number: 1, size: 10, total: 25), null, 2, 3];
        yield 'the middle of three' => [new Page(number: 2, size: 10, total: 25), 1, 3, 3];
        yield 'the last of three' => [new Page(number: 3, size: 10, total: 25), 2, null, 3];
        yield 'an exact division' => [new Page(number: 1, size: 10, total: 20), null, 2, 2];
        yield 'one item' => [new Page(number: 1, size: 10, total: 1), null, null, 1];
        yield 'an empty collection' => [new Page(number: 1, size: 10, total: 0), null, null, 1];
        yield 'past the end' => [new Page(number: 7, size: 10, total: 25), 3, null, 3];
        yield 'just past the end' => [new Page(number: 4, size: 10, total: 25), 3, null, 3];
        yield 'past the end of nothing' => [new Page(number: 2, size: 10, total: 0), 1, null, 1];
        yield 'more to come' => [new Page(number: 4, size: 10, more: true), 3, 5, null];
        yield 'nothing more' => [new Page(number: 4, size: 10, more: false), 3, null, null];
        yield 'the first with more' => [new Page(number: 1, size: 10, more: true), null, 2, null];
        yield 'more than an int can number' => [new Page(number: PHP_INT_MAX, size: 10, more: true), PHP_INT_MAX - 1, null, null];
        yield 'one per page' => [new Page(number: 2, size: 1, total: 3), 1, 3, 3];
    }

    #[Test]
    #[DataProvider('pages')]
    public function aPageKnowsItsNeighboursAndItsLast(Page $page, ?int $previous, ?int $next, ?int $last): void
    {
        self::assertSame([$previous, $next, $last], [$page->previous(), $page->next(), $page->last()]);
    }

    /** @return iterable<string, array{int, int, ?int, ?bool, InvalidPageException}> */
    public static function badPages(): iterable
    {
        yield 'page zero' => [0, 10, 5, null, InvalidPageException::numberBelowOne(0)];
        yield 'a size of zero' => [1, 0, 5, null, InvalidPageException::sizeBelowOne(0)];
        yield 'a negative total' => [1, 10, -1, null, InvalidPageException::totalBelowZero(-1)];
        yield 'neither total nor more' => [1, 10, null, null, InvalidPageException::extentAmbiguous()];
        yield 'both total and more' => [1, 10, 5, true, InvalidPageException::extentAmbiguous()];
    }

    #[Test]
    #[DataProvider('badPages')]
    public function numbersOutOfRangeAreRefused(int $number, int $size, ?int $total, ?bool $more, InvalidPageException $expected): void
    {
        $this->expectExceptionObject($expected);

        new Page($number, $size, $total, $more);
    }

    #[Test]
    public function aPageKeepsWhatItWasGiven(): void
    {
        $page = new Page(number: 2, size: 25, total: 60);

        self::assertSame([2, 25, 60, null], [$page->number, $page->size, $page->total, $page->more]);
    }
}
