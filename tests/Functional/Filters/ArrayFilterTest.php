<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Filters;

use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\FilterTestEntityFactory;
use PHPUnit\Framework\Attributes\DataProvider;

final class ArrayFilterTest extends FilterFunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $tagSets = [
            'tag1+tag2' => ['tag1', 'tag2'],
            'tag2+tag3' => ['tag2', 'tag3'],
            'tag1' => ['tag1'],
            'tag3' => ['tag3'],
            'tag1+tag2+tag3' => ['tag1', 'tag2', 'tag3'],
            'no tags' => [],
        ];
        foreach ($tagSets as $key => $tags) {
            $this->entities[$key] = FilterTestEntityFactory::createOne(['arrayFilter' => $tags]);
        }
    }

    /**
     * @param list<string> $expectedEntities
     */
    #[DataProvider('containsSingleValueProvider')]
    public function testFilterContainsSingleValue(string $tag, array $expectedEntities): void
    {
        $url = $this->generateFilteredIndexUrl([
            'arrayFilter' => [
                'comparison' => ComparisonType::CONTAINS,
                'value' => [$tag],
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(\count($expectedEntities));
        $this->assertVisibleEntities($expectedEntities);
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function containsSingleValueProvider(): iterable
    {
        yield 'matches tag1' => ['tag1', ['tag1+tag2', 'tag1', 'tag1+tag2+tag3']];
        yield 'matches tag2' => ['tag2', ['tag1+tag2', 'tag2+tag3', 'tag1+tag2+tag3']];
        yield 'matches tag3' => ['tag3', ['tag2+tag3', 'tag3', 'tag1+tag2+tag3']];
    }

    public function testFilterNotContains(): void
    {
        // filter for arrayFilter NOT containing 'tag1'
        $url = $this->generateFilteredIndexUrl([
            'arrayFilter' => [
                'comparison' => ComparisonType::NOT_CONTAINS,
                'value' => ['tag1'],
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(3);
        $this->assertVisibleEntities(['tag2+tag3', 'tag3', 'no tags']);
    }

    public function testFilterNotContainsSeveralValues(): void
    {
        // an entity must be hidden if it contains ANY of the selected values
        $url = $this->generateFilteredIndexUrl([
            'arrayFilter' => [
                'comparison' => ComparisonType::NOT_CONTAINS,
                'value' => ['tag1', 'tag2'],
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(2);
        $this->assertVisibleEntities(['tag3', 'no tags']);
    }

    /**
     * @param list<string> $tags
     * @param list<string> $expectedEntities
     */
    #[DataProvider('containsAllProvider')]
    public function testFilterContainsAll(array $tags, array $expectedEntities): void
    {
        $url = $this->generateFilteredIndexUrl([
            'arrayFilter' => [
                'comparison' => ComparisonType::CONTAINS_ALL,
                'value' => $tags,
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(\count($expectedEntities));
        $this->assertVisibleEntities($expectedEntities);
    }

    public function testFilterMatchesWholeJsonStrings(): void
    {
        FilterTestEntityFactory::createOne(['arrayFilter' => ['tag10']]);
        $this->entities['numeric'] = FilterTestEntityFactory::createOne(['arrayFilter' => ['1']]);
        FilterTestEntityFactory::createOne(['arrayFilter' => ['10']]);
        $this->entities['special'] = FilterTestEntityFactory::createOne(['arrayFilter' => ['café/50%']]);
        FilterTestEntityFactory::createOne(['arrayFilter' => ['café/500']]);

        $url = $this->generateFilteredIndexUrl([
            'arrayFilter' => [
                'comparison' => ComparisonType::CONTAINS,
                'value' => ['tag1', 'café/50%', '1'],
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(5);
        $this->assertVisibleEntities(['tag1+tag2', 'tag1', 'tag1+tag2+tag3', 'numeric', 'special']);
    }

    /**
     * @param list<string> $expectedEntities
     */
    #[DataProvider('notContainsWholeJsonStringsProvider')]
    public function testFilterNotContainsMatchesWholeJsonStrings(string $tag, array $expectedEntities): void
    {
        $this->entities['tag10'] = FilterTestEntityFactory::createOne(['arrayFilter' => ['tag10']]);
        $this->entities['special'] = FilterTestEntityFactory::createOne(['arrayFilter' => ['café/50%']]);

        $url = $this->generateFilteredIndexUrl([
            'arrayFilter' => [
                'comparison' => ComparisonType::NOT_CONTAINS,
                'value' => [$tag],
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(\count($expectedEntities));
        $this->assertVisibleEntities($expectedEntities);
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function notContainsWholeJsonStringsProvider(): iterable
    {
        yield 'keeps tag10 when excluding tag1' => ['tag1', ['tag2+tag3', 'tag3', 'no tags', 'tag10', 'special']];
        // databases store this tag with or without escaping it, and it must be excluded in both cases
        yield 'excludes a tag that JSON can escape' => ['café/50%', ['tag1+tag2', 'tag2+tag3', 'tag1', 'tag3', 'tag1+tag2+tag3', 'no tags', 'tag10']];
    }

    public function testFilterWithChoicesIsMultipleByDefault(): void
    {
        $this->client->request('GET', $this->generateFilterRenderUrl());

        static::assertSelectorExists('select[name="filters[arrayFilter][value][]"][multiple][data-ea-widget="ea-autocomplete"]');
        static::assertSelectorNotExists('select[name="filters[arrayFilter][value][]"][data-ea-autocomplete-allow-item-create]');
        static::assertSelectorExists('select[name="filters[simpleArrayFilter][value][]"][multiple][data-ea-autocomplete-allow-item-create="true"]');
    }

    /**
     * @return iterable<string, array{list<string>, list<string>}>
     */
    public static function containsAllProvider(): iterable
    {
        yield 'matches tag1 and tag2' => [['tag1', 'tag2'], ['tag1+tag2', 'tag1+tag2+tag3']];
        yield 'matches all three tags' => [['tag1', 'tag2', 'tag3'], ['tag1+tag2+tag3']];
    }
}
