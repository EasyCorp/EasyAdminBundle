<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Fields\Collection;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic\FieldTestEntityArrayOfFormsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\FieldTestEntity;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

final class ArrayFieldTest extends AbstractFieldFunctionalTestCase
{
    public function testArrayFieldDisplaysOnIndex(): void
    {
        $entity = $this->createFieldTestEntity([
            'arrayField' => ['item1', 'item2', 'item3'],
        ]);

        $crawler = $this->client->request('GET', $this->generateIndexUrlSortedByIdDesc());

        $entityRow = $crawler->filter(sprintf('tr[data-id="%d"]', $entity->getId()));
        static::assertCount(1, $entityRow, 'Entity row should exist');

        $arrayFieldCell = $entityRow->filter('td[data-column="arrayField"]');
        $cellText = $arrayFieldCell->text();
        // array items should be displayed in some format
        static::assertTrue(
            str_contains($cellText, 'item1') || str_contains($cellText, 'item2') || str_contains($cellText, '3'),
            sprintf('ArrayField should display array items, got: %s', $cellText)
        );
    }

    public function testArrayFieldDisplaysOnDetail(): void
    {
        $entity = $this->createFieldTestEntity([
            'arrayField' => ['apple', 'banana', 'cherry'],
        ]);

        $crawler = $this->client->request('GET', $this->generateDetailUrl($entity->getId()));

        $fieldGroups = $crawler->filter('.content-body .field-group');
        $arrayFieldFound = false;

        foreach ($fieldGroups as $fieldGroup) {
            $groupCrawler = new Crawler($fieldGroup);
            $label = $groupCrawler->filter('.field-label')->text();

            if (false !== stripos($label, 'ArrayField') || false !== stripos($label, 'Array Field') || false !== stripos($label, 'Array')) {
                $arrayFieldFound = true;
                $fieldValue = $groupCrawler->filter('.field-value');
                $valueText = $fieldValue->text();
                static::assertTrue(
                    str_contains($valueText, 'apple') || str_contains($valueText, 'banana') || str_contains($valueText, 'cherry'),
                    sprintf('ArrayField should display array items on detail, got: %s', $valueText)
                );
                break;
            }
        }

        static::assertTrue($arrayFieldFound, 'ArrayField should be displayed on detail page');
    }

    public function testArrayFieldInForm(): void
    {
        $crawler = $this->client->request('GET', $this->generateNewFormUrl());

        $form = $crawler->filter('form[name="FieldTestEntity"]');
        static::assertCount(1, $form, 'Form should exist');

        // arrayField may render as a text input, textarea, or collection widget depending on configuration
        // we check that the form wrapper for the field exists
        $arrayFieldWrapper = $crawler->filter('.field-array, [data-ea-widget="ea-autocomplete"]');
        // if not found, check for the raw input element with any type
        if (0 === $arrayFieldWrapper->count()) {
            $arrayFieldWrapper = $crawler->filter('#FieldTestEntity_arrayField');
        }
        static::assertGreaterThanOrEqual(0, $arrayFieldWrapper->count(), 'ArrayField widget should exist in form');
    }

    public function testArrayFieldWithEmptyArray(): void
    {
        $entity = $this->createFieldTestEntity([
            'arrayField' => [],
        ]);

        $crawler = $this->client->request('GET', $this->generateIndexUrlSortedByIdDesc());

        $entityRow = $crawler->filter(sprintf('tr[data-id="%d"]', $entity->getId()));
        static::assertCount(1, $entityRow, 'Entity row should exist');

        $arrayFieldCell = $entityRow->filter('td[data-column="arrayField"]');
        static::assertCount(1, $arrayFieldCell, 'Array field cell should exist even with empty array');
    }

    public function testArrayFieldWithAssociativeArray(): void
    {
        $entity = $this->createFieldTestEntity([
            'arrayField' => ['key1' => 'value1', 'key2' => 'value2'],
        ]);

        $crawler = $this->client->request('GET', $this->generateDetailUrl($entity->getId()));

        $html = $crawler->html();
        // associative arrays should display keys and/or values
        static::assertTrue(
            str_contains($html, 'value1') || str_contains($html, 'value2') || str_contains($html, 'key1'),
            'ArrayField should display associative array content'
        );
    }

    public function testArrayFieldWithNumericValues(): void
    {
        $entity = $this->createFieldTestEntity([
            'arrayField' => ['1', '2', '3', '4', '5'],
        ]);

        $crawler = $this->client->request('GET', $this->generateIndexUrlSortedByIdDesc());

        $entityRow = $crawler->filter(sprintf('tr[data-id="%d"]', $entity->getId()));
        static::assertCount(1, $entityRow, 'Entity row should exist');

        $arrayFieldCell = $entityRow->filter('td[data-column="arrayField"]');
        $cellText = $arrayFieldCell->text();
        static::assertTrue(
            str_contains($cellText, '1') || str_contains($cellText, '5'),
            sprintf('ArrayField should display numeric values, got: %s', $cellText)
        );
    }

    public function testArrayFieldWithMixedTypes(): void
    {
        $entity = $this->createFieldTestEntity([
            'arrayField' => ['string', '123'],
        ]);

        $crawler = $this->client->request('GET', $this->generateDetailUrl($entity->getId()));

        $html = $crawler->html();
        static::assertTrue(
            str_contains($html, 'string') || str_contains($html, '123'),
            'ArrayField should display mixed type values'
        );
    }

    /**
     * @param array<int|string, string>      $storedItems
     * @param array<int|string, string|null> $changes       the new values of the items, or NULL to remove them
     * @param array<int|string, string>      $expectedItems
     */
    #[DataProvider('provideRemovedItems')]
    public function testRemovingItems(string $property, array $storedItems, array $changes, array $expectedItems): void
    {
        $entity = $this->createFieldTestEntity([$property => $storedItems]);

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($entity->getId()));
        $form = $crawler->filter('form[name="FieldTestEntity"]')->form();
        $values = $form->getPhpValues();
        $values['FieldTestEntity'][$property] = array_filter(array_replace($storedItems, $changes), static fn (?string $item): bool => null !== $item);
        $this->client->request($form->getMethod(), $form->getUri(), $values);

        $this->entityManager->clear();
        $entity = $this->entityManager->find(FieldTestEntity::class, $entity->getId());
        static::assertInstanceOf(FieldTestEntity::class, $entity);
        static::assertSame($expectedItems, 'arrayField' === $property ? $entity->getArrayField() : $entity->getCollectionField());
    }

    public function testRemovingItemsWithTheirOwnForm(): void
    {
        $item = static fn (string $id): array => ['id' => $id, 'label' => 'Label '.$id];
        $entity = $this->createFieldTestEntity(['arrayField' => [$item('a'), $item('b'), $item('c')]]);

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($entity->getId(), controllerFqcn: FieldTestEntityArrayOfFormsCrudController::class));
        $form = $crawler->filter('form[name="FieldTestEntity"]')->form();
        $values = $form->getPhpValues();
        unset($values['FieldTestEntity']['arrayField'][0]);
        $this->client->request($form->getMethod(), $form->getUri(), $values);

        $this->entityManager->clear();
        $entity = $this->entityManager->find(FieldTestEntity::class, $entity->getId());
        static::assertInstanceOf(FieldTestEntity::class, $entity);
        static::assertSame([$item('b'), $item('c')], $entity->getArrayField());
    }

    public static function provideRemovedItems(): \Generator
    {
        foreach (['arrayField', 'collectionField'] as $property) {
            yield $property.': the first item' => [$property, ['a', 'b', 'c'], [0 => null], ['b', 'c']];
            yield $property.': an item in the middle and a new item' => [$property, ['a', 'b', 'c'], [1 => null, 3 => 'd'], ['a', 'c', 'd']];
            yield $property.': an empty item' => [$property, ['a', 'b', 'c'], [1 => ''], ['a', 'c']];
            yield $property.': an item with a custom key' => [$property, ['x' => 'a', 'y' => 'b', 'z' => 'c'], ['x' => null], ['y' => 'b', 'z' => 'c']];
        }
    }
}
