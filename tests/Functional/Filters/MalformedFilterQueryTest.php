<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Filters;

use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\FilterTestEntityFactory;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Query strings are written by hand, by bots and by attackers, so a filter with
 * a wrong or missing comparison or value must be ignored instead of failing.
 */
class MalformedFilterQueryTest extends FilterFunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->entities['with values'] = FilterTestEntityFactory::createOne([
            'textFilter' => 'Filter 1',
            'numericFilter' => 1,
            'dateTimeFilter' => new \DateTime('2024-01-01 10:00:00'),
            'choiceFilter' => 'option_a',
            'arrayFilter' => ['tag1'],
            'simpleArrayFilter' => ['tag1'],
            'comparisonFilter' => 1,
        ]);
        $this->entities['without values'] = FilterTestEntityFactory::createOne();
    }

    /**
     * @param array<string, mixed> $filters
     */
    #[DataProvider('malformedFilters')]
    public function testMalformedFilterIsIgnoredInIndex(array $filters): void
    {
        $this->client->request('GET', $this->getCrudUrl('index', null, [EA::FILTERS => $filters]));

        static::assertResponseIsSuccessful();
        $this->assertFilteredCount(\count($this->entities));
        $this->assertVisibleEntities(array_keys($this->entities));
    }

    /**
     * @param array<string, mixed> $filters
     */
    #[DataProvider('filtersWithInvalidValues')]
    public function testFilterWithInvalidValueIsListedInIndex(array $filters, string $expectedLabel): void
    {
        $this->client->request('GET', $this->getCrudUrl('index', null, [EA::FILTERS => $filters]));

        static::assertResponseIsSuccessful();
        $this->assertVisibleEntities(array_keys($this->entities));
        static::assertSelectorTextContains('.invalid-filters .alert-title', 'Some filters are not valid and were not applied');
        static::assertSelectorCount(1, '.invalid-filters li');
        static::assertSelectorTextContains('.invalid-filters li strong', $expectedLabel);
    }

    public function testFilterWithoutComparisonIsListedInIndex(): void
    {
        // the filter form is valid without a comparison, but the filter can't be applied
        $this->client->request('GET', $this->getCrudUrl('index', null, [EA::FILTERS => ['textFilter' => ['value' => 'Filter 1']]]));

        static::assertResponseIsSuccessful();
        $this->assertVisibleEntities(array_keys($this->entities));
        static::assertSelectorCount(1, '.invalid-filters li');
        static::assertSelectorTextContains('.invalid-filters li strong', 'Text Filter');
        static::assertSelectorTextContains('.invalid-filters li', 'This value should not be blank.');
    }

    public function testValidFilterDoesNotShowTheInvalidFiltersAlert(): void
    {
        $this->client->request('GET', $this->getCrudUrl('index', null, [EA::FILTERS => ['textFilter' => ['comparison' => 'like', 'value' => 'Filter 1']]]));

        static::assertResponseIsSuccessful();
        $this->assertVisibleEntities(['with values']);
        static::assertSelectorNotExists('.invalid-filters');
    }

    public function testInvalidFiltersAlertShowsTheLabelAndTheErrorOfEachInvalidFilter(): void
    {
        $this->client->request('GET', $this->getCrudUrl('index', null, [EA::FILTERS => [
            'textFilter' => ['comparison' => 'like', 'value' => 'Filter 1'],
            'numericFilter' => ['comparison' => '=', 'value' => 'abc'],
            'choiceFilter' => ['comparison' => '=', 'value' => 'bogus'],
        ]]));

        static::assertResponseIsSuccessful();
        // the valid filter is still applied
        $this->assertVisibleEntities(['with values']);
        static::assertSelectorCount(2, '.invalid-filters li');
        static::assertSelectorTextContains('.invalid-filters li:nth-child(1) strong', 'Numeric Filter');
        static::assertSelectorTextContains('.invalid-filters li:nth-child(2) strong', 'Choice Filter');
        static::assertSelectorTextContains('.invalid-filters li:nth-child(2)', 'The selected choice is invalid.');
    }

    /**
     * @param array<string, mixed> $filters
     */
    #[DataProvider('malformedFilters')]
    public function testMalformedFilterDoesNotBreakTheFiltersForm(array $filters): void
    {
        $this->client->request('GET', $this->getCrudUrl('renderFilters', null, [EA::FILTERS => $filters]));

        // an invalid filter form is rendered with a 422 status code, which is fine
        static::assertLessThan(500, $this->client->getResponse()->getStatusCode());
        static::assertSelectorExists('form[name="filters"]');
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function filtersWithInvalidValues(): iterable
    {
        yield 'text: unknown comparison' => [['textFilter' => ['comparison' => 'bogus', 'value' => 'Filter']], 'Text Filter'];
        yield 'text: empty comparison' => [['textFilter' => ['comparison' => '', 'value' => 'Filter 1']], 'Text Filter'];
        yield 'numeric: no comparison' => [['numericFilter' => ['value' => '1']], 'Numeric Filter'];
        yield 'numeric: text value' => [['numericFilter' => ['comparison' => '=', 'value' => 'abc']], 'Numeric Filter'];
        yield 'datetime: text value' => [['dateTimeFilter' => ['comparison' => '=', 'value' => 'abc']], 'Date Time Filter'];
        yield 'choice: unknown value' => [['choiceFilter' => ['comparison' => '=', 'value' => 'bogus']], 'Choice Filter'];
        yield 'array: unknown value' => [['arrayFilter' => ['comparison' => 'like', 'value' => ['bogus']]], 'Array Filter'];
        yield 'entity: unknown value' => [['relatedEntity' => ['comparison' => '=', 'value' => 'bogus']], 'Related Entity'];
        yield 'comparison: text value' => [['comparisonFilter' => ['comparison' => '=', 'value' => 'abc']], 'Comparison Filter'];
        yield 'scalar instead of comparison and value' => [['textFilter' => 'Filter 1'], 'Text Filter'];
        yield 'filter without label: humanized property name' => [['textareaFilter' => ['comparison' => 'bogus', 'value' => 'Filter']], 'Textarea Filter'];
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function malformedFilters(): iterable
    {
        yield 'text: unknown comparison' => [['textFilter' => ['comparison' => 'bogus', 'value' => 'Filter']]];
        yield 'text: array comparison' => [['textFilter' => ['comparison' => ['like'], 'value' => 'Filter']]];
        yield 'text: array value' => [['textFilter' => ['comparison' => 'like', 'value' => ['Filter']]]];
        yield 'text: no comparison' => [['textFilter' => ['value' => 'Filter 1']]];
        yield 'text: empty comparison' => [['textFilter' => ['comparison' => '', 'value' => 'Filter 1']]];
        yield 'text: empty comparison and no value' => [['textFilter' => ['comparison' => '']]];

        yield 'numeric: unknown comparison' => [['numericFilter' => ['comparison' => 'bogus', 'value' => '1']]];
        yield 'numeric: text value' => [['numericFilter' => ['comparison' => '=', 'value' => 'abc']]];
        yield 'numeric: array value' => [['numericFilter' => ['comparison' => '=', 'value' => ['1']]]];
        yield 'numeric: text second value' => [['numericFilter' => ['comparison' => 'between', 'value' => '1', 'value2' => 'abc']]];
        yield 'numeric: array second value' => [['numericFilter' => ['comparison' => 'between', 'value' => '1', 'value2' => ['1']]]];
        yield 'numeric: no comparison' => [['numericFilter' => ['value' => '1']]];
        yield 'numeric: empty comparison' => [['numericFilter' => ['comparison' => '', 'value' => '1']]];
        yield 'numeric: empty comparison and no value' => [['numericFilter' => ['comparison' => '']]];
        yield 'numeric: empty value and no comparison' => [['numericFilter' => ['value' => '']]];

        yield 'datetime: unknown comparison' => [['dateTimeFilter' => ['comparison' => 'bogus']]];
        yield 'datetime: unknown comparison with value' => [['dateTimeFilter' => ['comparison' => 'bogus', 'value' => '2024-01-01T10:00']]];
        yield 'datetime: text value' => [['dateTimeFilter' => ['comparison' => '=', 'value' => 'abc']]];
        yield 'datetime: text second value' => [['dateTimeFilter' => ['comparison' => 'between', 'value' => '2024-01-01T10:00', 'value2' => 'abc']]];
        yield 'datetime: no comparison' => [['dateTimeFilter' => ['value' => '2024-01-01T10:00']]];
        yield 'datetime: empty comparison' => [['dateTimeFilter' => ['comparison' => '', 'value' => '2024-01-01T10:00']]];
        yield 'datetime: empty comparison and no value' => [['dateTimeFilter' => ['comparison' => '']]];

        yield 'choice: unknown comparison' => [['choiceFilter' => ['comparison' => 'bogus', 'value' => 'option_a']]];
        yield 'choice: unknown value' => [['choiceFilter' => ['comparison' => '=', 'value' => 'bogus']]];
        yield 'choice: array value' => [['choiceFilter' => ['comparison' => '=', 'value' => ['option_a']]]];
        yield 'choice: no comparison' => [['choiceFilter' => ['value' => 'option_a']]];
        yield 'choice: empty comparison' => [['choiceFilter' => ['comparison' => '', 'value' => 'option_a']]];

        yield 'array: unknown comparison' => [['arrayFilter' => ['comparison' => 'bogus']]];
        yield 'array: unknown comparison with value' => [['arrayFilter' => ['comparison' => 'bogus', 'value' => ['tag1']]]];
        yield 'array: scalar value' => [['arrayFilter' => ['comparison' => 'like', 'value' => 'tag1']]];
        yield 'array: unknown value' => [['arrayFilter' => ['comparison' => 'like', 'value' => ['bogus']]]];
        yield 'array: no comparison' => [['arrayFilter' => ['value' => ['tag1']]]];
        yield 'array: empty comparison' => [['arrayFilter' => ['comparison' => '', 'value' => ['tag1']]]];
        yield 'array: empty comparison and no value' => [['arrayFilter' => ['comparison' => '']]];

        yield 'array without choices: scalar value' => [['simpleArrayFilter' => ['comparison' => 'like', 'value' => 'tag1']]];
        yield 'array without choices: no comparison' => [['simpleArrayFilter' => ['value' => ['tag1']]]];

        yield 'entity: unknown comparison' => [['relatedEntity' => ['comparison' => 'bogus', 'value' => 'bogus']]];
        yield 'entity: unknown value' => [['relatedEntity' => ['comparison' => '=', 'value' => 'bogus']]];
        yield 'entity: no comparison' => [['relatedEntity' => ['value' => 'bogus']]];
        yield 'entity: empty comparison' => [['relatedEntity' => ['comparison' => '']]];

        yield 'comparison: unknown comparison' => [['comparisonFilter' => ['comparison' => 'bogus', 'value' => '1']]];
        yield 'comparison: text value' => [['comparisonFilter' => ['comparison' => '=', 'value' => 'abc']]];
        yield 'comparison: no comparison' => [['comparisonFilter' => ['value' => '1']]];
        yield 'comparison: empty comparison' => [['comparisonFilter' => ['comparison' => '', 'value' => '1']]];

        yield 'scalar instead of comparison and value' => [['textFilter' => 'Filter 1']];
    }
}
