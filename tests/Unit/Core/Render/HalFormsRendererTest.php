<?php

declare(strict_types=1);

namespace KaririCode\Hateoas\Tests\Unit\Core\Render;

use KaririCode\Hateoas\Core\Form\Property;
use KaririCode\Hateoas\Core\Form\Template;
use KaririCode\Hateoas\Core\Link\Link;
use KaririCode\Hateoas\Core\Link\Template\Encoder;
use KaririCode\Hateoas\Core\Link\Template\Expression;
use KaririCode\Hateoas\Core\Link\Template\Operator;
use KaririCode\Hateoas\Core\Link\Template\VarSpec;
use KaririCode\Hateoas\Core\Link\UriTemplate;
use KaririCode\Hateoas\Core\Render\Curie;
use KaririCode\Hateoas\Core\Render\HalFormsRenderer;
use KaririCode\Hateoas\Core\Render\HalRenderer;
use KaririCode\Hateoas\Core\Resource\Resource;
use KaririCode\Hateoas\Core\Resource\ResourceCollection;
use KaririCode\Hateoas\Core\Resource\Rules;
use KaririCode\Hateoas\Exception\InvalidMemberNameException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(HalFormsRenderer::class)]
#[CoversClass(InvalidMemberNameException::class)]
#[UsesClass(HalRenderer::class)]
#[UsesClass(Curie::class)]
#[UsesClass(Property::class)]
#[UsesClass(Template::class)]
#[UsesClass(Link::class)]
#[UsesClass(Resource::class)]
#[UsesClass(ResourceCollection::class)]
#[UsesClass(Rules::class)]
#[UsesClass(UriTemplate::class)]
#[UsesClass(Expression::class)]
#[UsesClass(Operator::class)]
#[UsesClass(VarSpec::class)]
#[UsesClass(Encoder::class)]
final class HalFormsRendererTest extends TestCase
{
    #[Test]
    public function theFormsAreWrittenUnderTemplatesAfterTheHalDocument(): void
    {
        $order = (new Resource(['status' => 'open'], [new Link('self', '/orders/7')]))
            ->withTemplate('default', new Template('PATCH', [
                new Property('status', prompt: 'Status', required: true, regex: 'open|paid'),
                new Property('note', readOnly: true, templated: true, value: '{note}', type: 'textarea', placeholder: 'A note', minLength: 0, maxLength: 140),
                new Property('quantity', type: 'number', min: 1, max: 10, step: 1),
            ], contentType: 'application/merge-patch+json', title: 'Change the order'))
            ->withTemplate('cancel', new Template('DELETE', target: '/orders/7'));

        self::assertSame(
            [
                'status' => 'open',
                '_links' => ['self' => ['href' => '/orders/7']],
                '_templates' => [
                    'default' => [
                        'title' => 'Change the order',
                        'method' => 'PATCH',
                        'contentType' => 'application/merge-patch+json',
                        'properties' => [
                            ['name' => 'status', 'prompt' => 'Status', 'required' => true, 'regex' => 'open|paid'],
                            ['name' => 'note', 'readOnly' => true, 'templated' => true, 'value' => '{note}', 'type' => 'textarea', 'placeholder' => 'A note', 'minLength' => 0, 'maxLength' => 140],
                            ['name' => 'quantity', 'type' => 'number', 'min' => 1, 'max' => 10, 'step' => 1],
                        ],
                    ],
                    'cancel' => ['method' => 'DELETE', 'target' => '/orders/7', 'properties' => []],
                ],
            ],
            (new HalFormsRenderer())->render($order),
        );
        self::assertSame('application/prs.hal-forms+json', HalFormsRenderer::MEDIA_TYPE);
    }

    #[Test]
    public function aCollectionCarriesItsFormsAndItsCuries(): void
    {
        $collection = new ResourceCollection('orders', [new Resource(['id' => 1])], [new Link('self', '/orders')], templates: ['default' => new Template('POST', [new Property('total', required: true)])]);
        $document = (new HalFormsRenderer(new HalRenderer([new Curie('acme', '/rels/{rel}')])))->render($collection);

        self::assertSame(['default' => ['method' => 'POST', 'properties' => [['name' => 'total', 'required' => true]]]], $document['_templates']);
        self::assertArrayHasKey('curies', (array) ($document['_links'] ?? []));
    }

    #[Test]
    public function withoutFormsTheDocumentIsPlainHal(): void
    {
        $order = new Resource(['status' => 'open'], [new Link('self', '/orders/7')], ['customer' => (new Resource(['name' => 'Ana']))->withTemplate('default', new Template('PUT'))]);

        self::assertSame((new HalRenderer())->render($order), (new HalFormsRenderer())->render($order), 'the forms of embedded resources are not written');
        self::assertSame('application/hal+json', (new HalFormsRenderer())->mediaType($order), 'HAL-FORMS requires _templates');
    }

    #[Test]
    public function aResourceOrCollectionWithFormsIsHalForms(): void
    {
        $renderer = new HalFormsRenderer();
        $form = new Template('POST');

        self::assertSame('application/prs.hal-forms+json', $renderer->mediaType((new Resource(['a' => 1]))->withTemplate('default', $form)));
        self::assertSame('application/prs.hal-forms+json', $renderer->mediaType(new ResourceCollection('orders', templates: ['default' => $form])));
        self::assertSame('application/hal+json', $renderer->mediaType(new ResourceCollection('orders')));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aStateThatNamesTemplatesIsRefused(): void
    {
        $this->expectExceptionObject(InvalidMemberNameException::reservedByHalForms('_templates'));

        (new HalFormsRenderer())->render(new Resource(['_templates' => []]));
    }
}
