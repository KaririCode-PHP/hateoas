<?php

declare(strict_types=1);

/*
 * The workload of the lane hateoas-hal, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4, E-078): an API that answers in HAL builds the
 * resources of each response, their links and the links of the page, and
 * serializes them. Devkit passes the number of passes in $argv[1] and counts
 * the instructions of one steady pass. A pass serves 100 requests for a page
 * of 20 orders: each order with five properties, a self link, a link with a
 * media type, a templated link, a link expanded from a URI template and its
 * embedded customer; the collection with the five page links PageLinks writes
 * from the request's query; rendered with one CURIE and encoded to JSON. A run
 * whose totals differ from the expected ones fails.
 */

namespace KaririCode\Hateoas\Tools\Quality;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Pagination\Page;
use KaririCode\Hateoas\Core\Pagination\PageLinks;
use KaririCode\Hateoas\Core\Render\Curie;
use KaririCode\Hateoas\Core\Render\HalRenderer;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The cycle collector runs when its root buffer fills, at sizes unrelated to
// the rendering, and would move a count from one run to the next (§13.4).
gc_disable();

const LANE_REQUESTS = 100;
const PAGE_SIZE = 20;

$renderer = new HalRenderer([new Curie('acme', 'https://docs.acme.example/rels/{rel}')]);
$pageLinks = new PageLinks();
$items = new Link('acme:items', '/orders/{id}/items{?page,size}', templated: true);

$passes = (int) ($argv[1] ?? 1);
$totals = ['orders' => 0, 'customers' => 0, 'links' => 0, 'bytes' => 0];

for ($pass = 0; $pass < $passes; ++$pass) {
    for ($request = 0; $request < LANE_REQUESTS; ++$request) {
        $number = 1 + $request % 5;
        $orders = [];

        for ($i = 0; $i < PAGE_SIZE; ++$i) {
            $id = (string) (($number - 1) * PAGE_SIZE + $i + 1);
            $customer = (string) (1 + ($i * 3) % 7);
            $orders[] = new Resource(
                ['number' => 'ORD-' . $id, 'total' => 120.5 + $i, 'status' => $i % 3 === 0 ? 'paid' : 'open', 'items' => 1 + $i % 4, 'placed' => '2026-12-18'],
                [
                    new Link('self', '/orders/' . $id),
                    new Link('invoice', '/orders/' . $id . '/invoice', type: 'application/pdf'),
                    new Link('find', '/orders{?status}', templated: true),
                    $items->expand(['id' => $id, 'page' => 1, 'size' => 50]),
                ],
                ['customer' => new Resource(['name' => 'Customer ' . $customer], [new Link('self', '/customers/' . $customer)])],
            );
        }

        $page = new Page(number: $number, size: PAGE_SIZE, total: 95);
        $collection = new ResourceCollection('orders', $orders, $pageLinks->links('/orders', ['filter' => ['status' => 'paid'], 'sort' => '-placed'], $page), ['total' => 95]);
        $document = $renderer->render($collection);

        $totals['orders'] += count($document['_embedded']['orders']);
        $totals['customers'] += count(array_filter($document['_embedded']['orders'], static fn(array $order): bool => isset($order['_embedded']['customer'])));
        $totals['links'] += count($document['_links']);
        $totals['bytes'] += strlen(json_encode($document, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }
}

// Each page has self, first, prev, next and last but page 1 (no prev) and page 5 (no next), plus curies.
$expected = ['orders' => 2_000, 'customers' => 2_000, 'links' => 20 * 5 + 60 * 6 + 20 * 5];

foreach ($expected as $total => $count) {
    if ($totals[$total] !== $count * $passes) {
        fwrite(STDERR, sprintf("hateoas-hal: %s over %d passes: %s\n", json_encode($totals), $passes, $total));
        exit(1);
    }
}
