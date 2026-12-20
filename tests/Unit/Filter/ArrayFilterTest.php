<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Filter;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ResolvedPropertyDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ArrayFilter;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ArrayFilterTest extends TestCase
{
    public function testApplyWithoutFieldDto(): void
    {
        // the filtered property is not necessarily configured as a displayed field of the
        // current page, so the FieldDto argument can be null (see EntityRepository::addFilterClause())
        $queryBuilder = $this->createQueryBuilder();
        $filterDataDto = $this->createFilterDataDto(['foo']);

        ArrayFilter::new('tags')->apply($queryBuilder, $filterDataDto, null, $this->createEntityDto());

        $parameters = $queryBuilder->getParameters();
        $this->assertCount(1, $parameters);
        $this->assertSame('%foo%', $parameters->first()->getValue());
    }

    public function testApplyWithSimpleArrayFieldMatchesWholeItems(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $filterDataDto = $this->createFilterDataDto(['foo']);
        $fieldDto = TextField::new('tags')->getAsDto();

        ArrayFilter::new('tags')->apply($queryBuilder, $filterDataDto, $fieldDto, $this->createEntityDto(Types::SIMPLE_ARRAY));

        $parameters = $queryBuilder->getParameters();
        $this->assertCount(1, $parameters);
        $this->assertSame('%,foo,%', $parameters->first()->getValue());
    }

    public function testApplyWithoutFieldDtoOnSimpleArrayColumnMatchesWholeItems(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $filterDataDto = $this->createFilterDataDto(['foo']);

        ArrayFilter::new('tags')->apply($queryBuilder, $filterDataDto, null, $this->createEntityDto(Types::SIMPLE_ARRAY));

        $parameters = $queryBuilder->getParameters();
        $this->assertCount(1, $parameters);
        $this->assertSame('%,foo,%', $parameters->first()->getValue());
    }

    public function testApplyWithNestedSimpleArrayPropertyMatchesWholeItems(): void
    {
        // the Doctrine type must be read from the associated entity (which holds 'tags'),
        // not from the entity of the current CRUD controller (which has no 'tags' field)
        $filter = ArrayFilter::new('author.tags');
        $queryBuilder = $this->createQueryBuilder();
        $resolvedProperty = new ResolvedPropertyDto($this->createEntityDto(Types::SIMPLE_ARRAY), 'author', 'tags');
        $filterDataDto = FilterDataDto::new(0, $filter->getAsDto(), 'entity', [
            'comparison' => ComparisonType::CONTAINS,
            'value' => ['foo'],
        ], $resolvedProperty);

        $filter->apply($queryBuilder, $filterDataDto, null, $this->createEntityDto());

        $this->assertSame('CONCAT(\',\', author.tags, \',\') like :author_tags_0_0 ESCAPE \'!\'', (string) $queryBuilder->getDQLPart('where'));
        $parameters = $queryBuilder->getParameters();
        $this->assertCount(1, $parameters);
        $this->assertSame('%,foo,%', $parameters->first()->getValue());
    }

    /**
     * @param list<string> $expectedPatterns
     */
    #[DataProvider('jsonItemProvider')]
    public function testApplyWithJsonFieldAndNoChoices(string $item, array $expectedPatterns): void
    {
        $queryBuilder = $this->createQueryBuilder();

        ArrayFilter::new('tags')->apply($queryBuilder, $this->createFilterDataDto([$item]), null, $this->createEntityDto(Types::JSON));

        $patterns = [];
        foreach ($queryBuilder->getParameters() as $parameter) {
            $patterns[] = $parameter->getValue();
        }
        $this->assertSame($expectedPatterns, $patterns);
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function jsonItemProvider(): iterable
    {
        yield 'string' => ['tag1', ['%"tag1"%']];
        yield 'string that JSON can escape' => ['café/50%', ['%"caf\\u00e9\/50!%"%', '%"café/50!%"%']];
        // these values can be JSON strings or JSON scalars, so they are searched without quotes
        yield 'number' => ['1', ['%1%']];
        yield 'boolean' => ['true', ['%true%']];
    }

    private function createQueryBuilder(): QueryBuilder
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn(new PostgreSQLPlatform());
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);

        return new QueryBuilder($entityManager);
    }

    /**
     * @param list<string> $value
     */
    private function createFilterDataDto(array $value): FilterDataDto
    {
        $filterDto = ArrayFilter::new('tags')->getAsDto();

        return FilterDataDto::new(0, $filterDto, 'entity', [
            'comparison' => ComparisonType::CONTAINS,
            'value' => $value,
        ]);
    }

    private function createEntityDto(?string $tagsDoctrineType = null): EntityDto
    {
        $classMetadata = new ClassMetadata(\stdClass::class);
        if (null !== $tagsDoctrineType) {
            $classMetadata->mapField(['fieldName' => 'tags', 'type' => $tagsDoctrineType]);
        }

        return new EntityDto(\stdClass::class, $classMetadata);
    }
}
