<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Filters;

use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\FilterTestEntityFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\DatabasePlatformTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

final class TextFilterTest extends FilterFunctionalTestCase
{
    use DatabasePlatformTrait;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['alpha test string', 'beta sample text', 'gamma record', 'alphabetical order', 'delta entry', 'this ends with test'] as $text) {
            $this->entities[$text] = FilterTestEntityFactory::createOne(['textFilter' => $text]);
        }
    }

    public function testFilterContains(): void
    {
        // filter for records containing "alpha"
        $url = $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => ComparisonType::CONTAINS,
                'value' => 'alpha',
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(2);
        $this->assertVisibleEntities(['alpha test string', 'alphabetical order']);
    }

    public function testResetLinkHasAccessibleName(): void
    {
        $this->client->request('GET', $this->getCrudUrl('index'));
        static::assertSelectorNotExists('.action-filters-reset');

        $crawler = $this->client->request('GET', $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => ComparisonType::CONTAINS,
                'value' => 'alpha',
            ],
        ]));

        static::assertSame('Clear', $crawler->filter('.action-filters-reset')->attr('aria-label'));
    }

    public function testFilterContainsPartialMatch(): void
    {
        // filter for records containing "test"
        $url = $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => ComparisonType::CONTAINS,
                'value' => 'test',
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(2);
        $this->assertVisibleEntities(['alpha test string', 'this ends with test']);
    }

    public function testFilterNotContains(): void
    {
        // filter for records NOT containing "alpha"
        $url = $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => ComparisonType::NOT_CONTAINS,
                'value' => 'alpha',
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(4);
        $this->assertVisibleEntities(['beta sample text', 'gamma record', 'delta entry', 'this ends with test']);
    }

    public function testFilterStartsWith(): void
    {
        // filter for records starting with "alpha"
        $url = $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => ComparisonType::STARTS_WITH,
                'value' => 'alpha',
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(2);
        $this->assertVisibleEntities(['alpha test string', 'alphabetical order']);
    }

    public function testFilterEndsWith(): void
    {
        // filter for records ending with "test"
        $url = $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => ComparisonType::ENDS_WITH,
                'value' => 'test',
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(1);
        $this->assertVisibleEntities(['this ends with test']);
    }

    public function testFilterEquals(): void
    {
        $url = $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => ComparisonType::EQ,
                'value' => 'gamma record',
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(1);
        $this->assertVisibleEntities(['gamma record']);
    }

    public function testFilterNotEquals(): void
    {
        // filter for records NOT equal to 'gamma record'
        $url = $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => ComparisonType::NEQ,
                'value' => 'gamma record',
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(5);
        $this->assertVisibleEntities(['alpha test string', 'beta sample text', 'alphabetical order', 'delta entry', 'this ends with test']);
    }

    public function testFilterCaseInsensitiveContains(): void
    {
        $url = $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => ComparisonType::CONTAINS,
                'value' => 'ALPHA',
            ],
        ]);

        $this->client->request('GET', $url);

        // the filter uses LIKE, which is case-sensitive on PostgreSQL; SQLite (for ASCII
        // characters) and the default collations of MySQL and MariaDB are case-insensitive
        if (self::isPostgreSql()) {
            $this->assertFilteredCount(0);

            return;
        }

        $this->assertFilteredCount(2);
        $this->assertVisibleEntities(['alpha test string', 'alphabetical order']);
    }

    public function testFilterNoResults(): void
    {
        // filter for a value that doesn't exist
        $url = $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => ComparisonType::CONTAINS,
                'value' => 'nonexistent_value_xyz',
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(0);
    }

    /**
     * @return iterable<string, array{string, string, array<string>}>
     */
    public static function literalWildcardCharacters(): iterable
    {
        yield 'percent' => [ComparisonType::CONTAINS, '50%', ['sale 50% off']];
        yield 'underscore' => [ComparisonType::CONTAINS, 'snake_case', ['snake_case name']];
        yield 'starts with percent' => [ComparisonType::STARTS_WITH, '5%', ['5% discount']];
        yield 'exclamation mark' => [ComparisonType::CONTAINS, 'a!b', ['a!b']];
        yield 'ends with underscore' => [ComparisonType::ENDS_WITH, 'case_', ['upper case_']];
    }

    /**
     * @param array<string> $expectedTexts
     */
    #[DataProvider('literalWildcardCharacters')]
    public function testFilterTreatsWildcardCharactersAsLiteralText(string $comparison, string $value, array $expectedTexts): void
    {
        foreach (['sale 50% off', 'sale 500 off', 'snake_case name', 'snakeXcase name', '5% discount', '55 discount', 'upper case_', 'upper caseX', 'a!b', 'axb'] as $text) {
            $this->entities[$text] = FilterTestEntityFactory::createOne(['textFilter' => $text]);
        }

        $url = $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => $comparison,
                'value' => $value,
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(\count($expectedTexts));
        $this->assertVisibleEntities($expectedTexts);
    }

    public function testFilterNotContainsTreatsWildcardCharactersAsLiteralText(): void
    {
        foreach (['sale 50% off', 'sale 500 off'] as $text) {
            $this->entities[$text] = FilterTestEntityFactory::createOne(['textFilter' => $text]);
        }

        $url = $this->generateFilteredIndexUrl([
            'textFilter' => [
                'comparison' => ComparisonType::NOT_CONTAINS,
                'value' => '50%',
            ],
        ]);

        $this->client->request('GET', $url);

        $this->assertFilteredCount(6 + 1);
        $this->assertVisibleEntities(['alpha test string', 'beta sample text', 'gamma record', 'alphabetical order', 'delta entry', 'this ends with test', 'sale 500 off']);
    }

    /**
     * Properties of these types use a text filter by default.
     *
     * @param list<string> $expectedEntities
     */
    #[TestWith(['jsonFilter', ComparisonType::CONTAINS, 'admin', ['first']])]
    #[TestWith(['jsonFilter', ComparisonType::EQ, 'admin', []])]
    #[TestWith(['guidFilter', ComparisonType::CONTAINS, '8000-000000000001', ['first']])]
    #[TestWith(['guidFilter', ComparisonType::STARTS_WITH, '0191f1a0', ['first', 'second']])]
    #[TestWith(['guidFilter', ComparisonType::EQ, '0191f1a0-0000-7000-8000-000000000002', ['second']])]
    #[TestWith(['guidFilter', ComparisonType::EQ, '0191f1a0', []])]
    public function testFilterNonTextColumns(string $filter, string $comparison, string $value, array $expectedEntities): void
    {
        $this->entities['first'] = FilterTestEntityFactory::createOne(['jsonFilter' => ['admin', 'editor'], 'guidFilter' => '0191f1a0-0000-7000-8000-000000000001']);
        $this->entities['second'] = FilterTestEntityFactory::createOne(['jsonFilter' => ['editor'], 'guidFilter' => '0191f1a0-0000-7000-8000-000000000002']);

        $this->client->request('GET', $this->generateFilteredIndexUrl([
            $filter => ['comparison' => $comparison, 'value' => $value],
        ]));

        $this->assertFilteredCount(\count($expectedEntities));
        $this->assertVisibleEntities($expectedEntities);
    }
}
