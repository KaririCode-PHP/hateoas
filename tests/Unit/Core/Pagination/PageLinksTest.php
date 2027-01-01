<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Pagination;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Pagination\Page;
use KaririCode\Hateoas\Core\Pagination\PageLinks;
use KaririCode\Hateoas\Exception\HypermediaConfigurationException;
use KaririCode\Hateoas\Exception\InvalidHrefException;
use KaririCode\Hateoas\Exception\InvalidPageException;
use KaririCode\Hateoas\Exception\InvalidPageQueryException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use stdClass;

#[CoversClass(PageLinks::class)]
#[CoversClass(HypermediaConfigurationException::class)]
#[UsesClass(Page::class)]
#[UsesClass(Link::class)]
#[UsesClass(InvalidPageException::class)]
final class PageLinksTest extends TestCase
{
    #[Test]
    public function aPageInTheMiddleLinksToItselfAndEveryNeighbour(): void
    {
        $links = (new PageLinks())->links('/orders', ['sort' => '-total'], new Page(number: 2, size: 10, total: 35));

        self::assertSame([
            'self' => '/orders?sort=-total&page%5Bnumber%5D=2&page%5Bsize%5D=10',
            'first' => '/orders?sort=-total&page%5Bnumber%5D=1&page%5Bsize%5D=10',
            'prev' => '/orders?sort=-total&page%5Bnumber%5D=1&page%5Bsize%5D=10',
            'next' => '/orders?sort=-total&page%5Bnumber%5D=3&page%5Bsize%5D=10',
            'last' => '/orders?sort=-total&page%5Bnumber%5D=4&page%5Bsize%5D=10',
        ], self::hrefs($links));
    }

    #[Test]
    public function theFirstPageHasNoPreviousAndAnOpenEndedPageNoLast(): void
    {
        $links = (new PageLinks())->links('/orders', [], new Page(number: 1, size: 10, more: true));

        self::assertSame(['self', 'first', 'next'], array_keys(self::hrefs($links)));
        self::assertSame(['self', 'first', 'prev'], array_keys(self::hrefs((new PageLinks())->links('/orders', [], new Page(number: 3, size: 10, more: false)))));
    }

    #[Test]
    public function theQueryKeepsItsFiltersAndThePageParametersAreReplaced(): void
    {
        $query = ['filter' => ['status' => 'paid', 'tags' => ['a', 'b']], 'page' => ['number' => '9', 'cursor' => 'x'], 'flag' => true, 'off' => false, 'none' => null, 'ratio' => 1.5];
        $links = (new PageLinks())->links('/orders', $query, new Page(number: 1, size: 5, total: 5));

        self::assertSame(
            ['self' => '/orders?filter%5Bstatus%5D=paid&filter%5Btags%5D%5B0%5D=a&filter%5Btags%5D%5B1%5D=b&page%5Bnumber%5D=1&page%5Bcursor%5D=x&page%5Bsize%5D=5&flag=1&off=0&ratio=1.5', 'first' => '/orders?filter%5Bstatus%5D=paid&filter%5Btags%5D%5B0%5D=a&filter%5Btags%5D%5B1%5D=b&page%5Bnumber%5D=1&page%5Bcursor%5D=x&page%5Bsize%5D=5&flag=1&off=0&ratio=1.5', 'last' => '/orders?filter%5Bstatus%5D=paid&filter%5Btags%5D%5B0%5D=a&filter%5Btags%5D%5B1%5D=b&page%5Bnumber%5D=1&page%5Bcursor%5D=x&page%5Bsize%5D=5&flag=1&off=0&ratio=1.5'],
            self::hrefs($links),
        );
    }

    #[Test]
    public function flatParametersAndATextWhereAKeyIsNeeded(): void
    {
        $flat = (new PageLinks('page', 'per_page'))->links('/orders', ['page' => 'x', 'q' => 'a b'], new Page(number: 2, size: 20, total: 40));
        $nested = (new PageLinks())->links('/orders', ['page' => 'x'], new Page(number: 1, size: 20, total: 20));

        self::assertSame('/orders?page=2&q=a%20b&per_page=20', $flat[0]->href);
        self::assertSame('/orders?page%5Bnumber%5D=1&page%5Bsize%5D=20', $nested[0]->href);
    }

    #[Test]
    public function parametersAreKeptAsGiven(): void
    {
        $links = new PageLinks('offset[page]', 'offset[limit]');

        self::assertSame(['offset[page]', 'offset[limit]'], [$links->numberParameter, $links->sizeParameter]);
        self::assertSame('/a?offset%5Bpage%5D=1&offset%5Blimit%5D=3', $links->links('/a', [], new Page(number: 1, size: 3, total: 0))[0]->href);
    }

    /** @return iterable<string, array{string, string, HypermediaConfigurationException}> */
    public static function badSettings(): iterable
    {
        $number = HypermediaConfigurationException::notAParameterName('numberParameter');
        $apart = HypermediaConfigurationException::pageParametersOverlap();

        yield 'an unclosed bracket' => ['page[', 'size', $number];
        yield 'an empty key' => ['page[]', 'size', $number];
        yield 'four keys' => ['a[b][c][d][e]', 'size', $number];
        yield 'a digit first' => ['1page', 'size', $number];
        yield 'a space' => ['page', 'per page', HypermediaConfigurationException::notAParameterName('sizeParameter')];
        yield 'the same parameter' => ['page', 'page', $apart];
        yield 'a key inside the number' => ['page', 'page[size]', $apart];
        yield 'the number inside the size' => ['page[size][n]', 'page[size]', $apart];
    }

    #[Test]
    #[DataProvider('badSettings')]
    public function parametersThatCannotHoldBothNumbersAreRefused(string $number, string $size, HypermediaConfigurationException $expected): void
    {
        $this->expectExceptionObject($expected);

        new PageLinks($number, $size);
    }

    #[Test]
    public function threeKeysAndSiblingKeysAreAccepted(): void
    {
        self::assertSame('a[b][c][d]', (new PageLinks('a[b][c][d]', 'a[b][c][e]'))->numberParameter);
    }

    /** @return iterable<string, array{string}> */
    public static function badPaths(): iterable
    {
        yield 'empty' => [''];
        yield 'a query' => ['/orders?status=paid'];
        yield 'a fragment' => ['/orders#top'];
        yield 'a space' => ['/my orders'];
        yield 'a brace' => ['/orders/{id}'];
    }

    #[Test]
    #[DataProvider('badPaths')]
    public function thePathIsAPathWithoutAQuery(string $path): void
    {
        $this->expectExceptionObject(InvalidHrefException::notAPagePath());

        (new PageLinks())->links($path, [], new Page(number: 1, size: 10, total: 0));
    }

    /** @return iterable<string, array{array<array-key, mixed>, InvalidPageQueryException}> */
    public static function badQueries(): iterable
    {
        yield 'an object' => [['at' => new stdClass()], InvalidPageQueryException::notAQueryValue()];
        yield 'an object deep inside' => [['a' => ['b' => [new stdClass()]]], InvalidPageQueryException::notAQueryValue()];
        yield 'nine levels' => [['a' => [[[[[[[[1]]]]]]]]], InvalidPageQueryException::nestedTooDeep()];
    }

    /**
     * The client sent the query, so the failure is a Validation failure an API answers with 422.
     *
     * @param array<array-key, mixed> $query
     */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('badQueries')]
    public function aQueryOfAnythingElseIsRefused(array $query, InvalidPageQueryException $expected): void
    {
        $this->expectExceptionObject($expected);

        (new PageLinks())->links('/orders', $query, new Page(number: 1, size: 10, total: 0));
    }

    #[Test]
    public function eightLevelsAreKept(): void
    {
        $links = (new PageLinks())->links('/orders', ['a' => [[[[[[[1]]]]]]]], new Page(number: 1, size: 10, total: 0));

        self::assertStringStartsWith('/orders?a%5B0%5D%5B0%5D%5B0%5D%5B0%5D%5B0%5D%5B0%5D%5B0%5D=1&', $links[0]->href);
    }

    /**
     * @param list<Link> $links
     *
     * @return array<string, string>
     */
    private static function hrefs(array $links): array
    {
        $hrefs = [];

        foreach ($links as $link) {
            $hrefs[$link->rel] = $link->href;
        }

        return $hrefs;
    }

    #[Test]
    #[Group('fail-closed')]
    public function aPathThatNamesAHostIsRefused(): void
    {
        $this->expectExceptionObject(InvalidHrefException::notAPagePath());

        (new PageLinks())->links('//evil.example/orders', [], new Page(number: 1, size: 10, total: 30));
    }
}
