<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Conformance;

use KaririCode\Exception\ErrorCodeTable;
use KaririCode\Hateoas\Exception\HateoasCode;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * HateoasCode against the ecosystem registry of record, CODE-BLOCKS.md
 * of kariricode/exception, read from the installed package (ADR-005).
 */
#[CoversNothing]
final class CodeBlockRegistryTest extends TestCase
{
    private const string REGISTRY = __DIR__ . '/../../vendor/kariricode/exception/CODE-BLOCKS.md';

    #[Test]
    public function hateoasCodeIsAValidCodeTable(): void
    {
        $table = new ErrorCodeTable(HateoasCode::class);

        self::assertSame('HA', $table->prefix);
        self::assertSame([4400, 4499], [$table->block->first, $table->block->last]);
    }

    #[Test]
    public function theRegistryGivesThisPackageItsBlockAndPrefix(): void
    {
        $rows = array_values(array_filter(
            file(self::REGISTRY, FILE_IGNORE_NEW_LINES) ?: [],
            static fn(string $line): bool => str_contains($line, '| kariricode/hateoas |'),
        ));

        self::assertCount(1, $rows, 'one block for kariricode/hateoas');
        self::assertMatchesRegularExpression('/\A\| 4400–4499 \| HA \| kariricode\/hateoas \| (released|claimed) \|/u', $rows[0]);
    }

    #[Test]
    public function codesFollowTheDocumentedLayout(): void
    {
        $ranges = [
            'a link or a URI template built wrong' => [4400, 4419],
            'a resource, a collection or a page built wrong' => [4420, 4439],
            'what a representation cannot carry' => [4440, 4469],
            'a renderer or page links set up wrong' => [4470, 4499],
        ];

        foreach (HateoasCode::cases() as $case) {
            $inRange = array_filter($ranges, static fn(array $range): bool => $case->value >= $range[0] && $case->value <= $range[1]);
            self::assertCount(1, $inRange, $case->name . ' sits in a documented range');
        }

        self::assertCount(16, HateoasCode::cases());
    }
}
