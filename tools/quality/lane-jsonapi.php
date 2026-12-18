<?php

declare(strict_types=1);

/*
 * The workload of the lane hateoas-jsonapi, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4, E-078): an API that answers in JSON:API builds
 * the resources of each response, checks their member names, writes each
 * related resource once in "included" and serializes the document. Devkit
 * passes the number of passes in $argv[1] and counts the instructions of one
 * steady pass. A pass serves 100 requests for a page of 20 orders, each with
 * its identity, five attributes, a nested address, a self link, a link with a
 * media type and its customer, seven customers in all, which the document
 * includes once each; the collection with the page links and a meta member;
 * encoded to JSON. A run whose totals differ from the expected ones fails.
 */

namespace KaririCode\Hateoas\Tools\Quality;

use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Pagination\Page;
use KaririCode\Hateoas\Core\Pagination\PageLinks;
use KaririCode\Hateoas\Core\Render\JsonApiRenderer;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The cycle collector runs when its root buffer fills, at sizes unrelated to
// the rendering, and would move a count from one run to the next (§13.4).
gc_disable();

const LANE_REQUESTS = 100;
const PAGE_SIZE = 20;

$renderer = new JsonApiRenderer();
$pageLinks = new PageLinks();

$passes = (int) ($argv[1] ?? 1);
$totals = ['data' => 0, 'included' => 0, 'links' => 0, 'bytes' => 0];

for ($pass = 0; $pass < $passes; ++$pass) {
    for ($request = 0; $request < LANE_REQUESTS; ++$request) {
        $number = 1 + $request % 5;
        $customers = [];
        $orders = [];

        for ($c = 1; $c <= 7; ++$c) {
            $customers[$c] = new Resource(['name' => 'Customer ' . $c, 'tier' => $c % 2 === 0 ? 'gold' : 'basic'], [new Link('self', '/customers/' . $c)], type: 'customers', id: (string) $c);
        }

        for ($i = 0; $i < PAGE_SIZE; ++$i) {
            $id = (string) (($number - 1) * PAGE_SIZE + $i + 1);
            $orders[] = new Resource(
                [
                    'number' => 'ORD-' . $id,
                    'total' => 120.5 + $i,
                    'status' => $i % 3 === 0 ? 'paid' : 'open',
                    'placed-at' => '2026-12-18T10:00:00Z',
                    'shipping address' => ['street' => 'Rua ' . $i, 'city' => 'Crato', 'lines' => [['kind' => 'main']]],
                ],
                [new Link('self', '/orders/' . $id), new Link('describedby', '/schemas/order', type: 'application/schema+json')],
                ['customer' => $customers[1 + ($i * 3) % 7]],
                type: 'orders',
                id: $id,
            );
        }

        $page = new Page(number: $number, size: PAGE_SIZE, total: 95);
        $collection = new ResourceCollection('orders', $orders, $pageLinks->links('/orders', ['filter' => ['status' => 'paid']], $page), ['total' => 95]);
        $document = $renderer->render($collection);

        $totals['data'] += count($document['data']);
        $totals['included'] += count($document['included'] ?? []);
        $totals['links'] += count($document['links'] ?? []);
        $totals['bytes'] += strlen(json_encode($document, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }
}

// Each page links self, first, prev, next and last but page 1 (no prev) and page 5 (no next).
$expected = ['data' => 2_000, 'included' => 700, 'links' => 20 * 4 + 60 * 5 + 20 * 4];

foreach ($expected as $total => $count) {
    if ($totals[$total] !== $count * $passes) {
        fwrite(STDERR, sprintf("hateoas-jsonapi: %s over %d passes: %s\n", json_encode($totals), $passes, $total));
        exit(1);
    }
}
