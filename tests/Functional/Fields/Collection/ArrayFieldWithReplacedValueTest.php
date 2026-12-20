<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Fields\Collection;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic\FieldTestEntityReplacedValueCrudController;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Field configurators and formatValue() can replace the items of an ArrayField with
 * another value (e.g. to mask them), so the 'index' and 'detail' pages must display
 * that value instead of the stored items.
 */
final class ArrayFieldWithReplacedValueTest extends AbstractFieldFunctionalTestCase
{
    protected function getControllerFqcn(): string
    {
        return FieldTestEntityReplacedValueCrudController::class;
    }

    #[TestWith(['arrayField', 'Array Field', 'Masked 1'], 'field configurator')]
    #[TestWith(['multipleChoiceField', 'Multiple Choice Field', 'Formatted 1'], 'formatValue()')]
    public function testStoredItemsAreNotDisplayedOnIndexAndDetail(string $property, string $label, string $replacedValue): void
    {
        $entity = $this->createFieldTestEntity([
            $property => ['Item 1', 'Item 2'],
        ]);

        $crawler = $this->client->request('GET', $this->generateIndexUrlSortedByIdDesc());

        static::assertResponseIsSuccessful();
        $cell = $crawler->filter(sprintf('tr[data-id="%d"] td[data-column="%s"]', $entity->getId(), $property));
        static::assertSame($replacedValue, $cell->text());

        $crawler = $this->client->request('GET', $this->generateDetailUrl($entity->getId()));

        static::assertResponseIsSuccessful();
        $fieldValue = $this->findDetailFieldValue($crawler, $label);
        static::assertSame($replacedValue, $fieldValue->text());
        static::assertCount(0, $fieldValue->filter('li'));
        static::assertStringNotContainsString('Item 1', $crawler->filter('.content-body')->text());
    }

    public function testFormattedItemsAreDisplayedAsListOnDetail(): void
    {
        $entity = $this->createFieldTestEntity([
            'collectionField' => ['Item 1', 'Item 2'],
        ]);

        $crawler = $this->client->request('GET', $this->generateDetailUrl($entity->getId()));

        static::assertResponseIsSuccessful();
        $items = $this->findDetailFieldValue($crawler, 'Collection Field')->filter('li');
        static::assertSame(['Formatted 1', 'Formatted 2'], $items->each(static fn (Crawler $item): string => $item->text()));
        static::assertStringNotContainsString('Item 1', $crawler->filter('.content-body')->text());
    }

    private function findDetailFieldValue(Crawler $crawler, string $label): Crawler
    {
        $fieldGroup = $crawler->filter('.content-body .field-group')->reduce(
            static fn (Crawler $group): bool => $label === trim($group->filter('.field-label')->text())
        );
        static::assertCount(1, $fieldGroup, sprintf('The detail page displays the "%s" field.', $label));

        return $fieldGroup->filter('.field-value');
    }
}
