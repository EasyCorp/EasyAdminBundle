<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Filter;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ResolvedPropertyDto;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EntityFilterTest extends TestCase
{
    public function testApplyWithNestedToManyAssociation(): void
    {
        $queryBuilder = new QueryBuilder($this->createMock(EntityManagerInterface::class));
        $queryBuilder->select('entity')->from(\stdClass::class, 'entity');

        // when filtering on 'author.books', the to-one/to-many check must use the metadata
        // of the resolved entity (Author, which defines the to-many 'books' association)
        // instead of the metadata of the root entity, which doesn't define 'books' at all
        $authorClassMetadata = new ClassMetadata(\stdClass::class);
        $authorClassMetadata->mapOneToMany(['fieldName' => 'books', 'targetEntity' => \stdClass::class, 'mappedBy' => 'author']);
        $authorEntityDto = new EntityDto(\stdClass::class, $authorClassMetadata);

        $rootEntityDto = new EntityDto(\stdClass::class, new ClassMetadata(\stdClass::class));

        $filter = EntityFilter::new('author.books');
        $filterDataDto = FilterDataDto::new(0, $filter->getAsDto(), 'entity', [
            'comparison' => ComparisonType::EQ,
            'value' => [42],
        ], new ResolvedPropertyDto($authorEntityDto, 'author', 'books'));

        $filter->apply($queryBuilder, $filterDataDto, null, $rootEntityDto);

        $joins = $queryBuilder->getDQLPart('join');
        $this->assertArrayHasKey('entity', $joins);
        $this->assertSame('author.books', $joins['entity'][0]->getJoin());
        $this->assertSame('ea_author_books_0', $joins['entity'][0]->getAlias());
        $this->assertStringContainsString('ea_author_books_0 = (:author_books_0)', (string) $queryBuilder->getDQLPart('where'));
        $this->assertSame([42], $queryBuilder->getParameter('author_books_0')->getValue());
    }

    public function testApplyNotEqualWithNestedToManyAssociation(): void
    {
        $queryBuilder = new QueryBuilder($this->createMock(EntityManagerInterface::class));
        $queryBuilder->select('entity')->from(\stdClass::class, 'entity');

        $authorClassMetadata = new ClassMetadata(\stdClass::class);
        $authorClassMetadata->mapField(['fieldName' => 'id', 'type' => 'integer', 'id' => true]);
        $authorClassMetadata->mapOneToMany(['fieldName' => 'books', 'targetEntity' => \stdClass::class, 'mappedBy' => 'author']);
        $authorEntityDto = new EntityDto(\stdClass::class, $authorClassMetadata);

        $rootEntityDto = new EntityDto(\stdClass::class, new ClassMetadata(\stdClass::class));

        $filter = EntityFilter::new('author.books');
        $filterDataDto = FilterDataDto::new(0, $filter->getAsDto(), 'entity', [
            'comparison' => 'NOT IN',
            'value' => [42],
        ], new ResolvedPropertyDto($authorEntityDto, 'author', 'books'));

        $filter->apply($queryBuilder, $filterDataDto, null, $rootEntityDto);

        // the subquery must be correlated with the entity that holds the association (the
        // already joined 'author'), and joining 'books' in the main query would bring back
        // the authors that also have other books
        $this->assertSame([], $queryBuilder->getDQLPart('join'));
        $this->assertSame(
            'NOT EXISTS (SELECT 1 FROM stdClass ea_author_books_0_holder JOIN ea_author_books_0_holder.books ea_author_books_0 WHERE ea_author_books_0_holder.id = author.id AND ea_author_books_0 IN (:author_books_0))',
            (string) $queryBuilder->getDQLPart('where')
        );
        $this->assertSame([42], $queryBuilder->getParameter('author_books_0')->getValue());
    }

    public function testApplyNotEqualWithCompositeIdentifier(): void
    {
        $queryBuilder = new QueryBuilder($this->createMock(EntityManagerInterface::class));
        $queryBuilder->select('entity')->from(\stdClass::class, 'entity');

        $classMetadata = new ClassMetadata(\stdClass::class);
        $classMetadata->mapField(['fieldName' => 'tenant', 'type' => 'integer', 'id' => true]);
        $classMetadata->mapField(['fieldName' => 'code', 'type' => 'string', 'id' => true]);
        $classMetadata->mapOneToMany(['fieldName' => 'books', 'targetEntity' => \stdClass::class, 'mappedBy' => 'author']);
        $entityDto = new EntityDto(\stdClass::class, $classMetadata);

        $filter = EntityFilter::new('books');
        $filterDataDto = FilterDataDto::new(0, $filter->getAsDto(), 'entity', [
            'comparison' => 'NOT IN',
            'value' => [42],
        ]);

        $filter->apply($queryBuilder, $filterDataDto, null, $entityDto);

        $this->assertStringContainsString(
            'WHERE ea_books_0_holder.tenant = entity.tenant AND ea_books_0_holder.code = entity.code AND ea_books_0 IN (:books_0)',
            (string) $queryBuilder->getDQLPart('where')
        );
    }

    /**
     * @return iterable<string, array{string, mixed, string}>
     */
    public static function notEqualOnToOneAssociationProvider(): iterable
    {
        yield 'single value' => [ComparisonType::NEQ, 42, 'entity.author != (:author_0) OR entity.author IS NULL'];
        yield 'multiple values' => ['NOT IN', [42, 43], 'entity.author NOT IN (:author_0) OR entity.author IS NULL'];
    }

    #[DataProvider('notEqualOnToOneAssociationProvider')]
    public function testApplyNotEqualOnToOneAssociationKeepsEntitiesWithoutRelation(string $comparison, mixed $value, string $expectedCondition): void
    {
        $queryBuilder = new QueryBuilder($this->createMock(EntityManagerInterface::class));
        $queryBuilder->select('entity')->from(\stdClass::class, 'entity');

        $classMetadata = new ClassMetadata(\stdClass::class);
        $classMetadata->mapField(['fieldName' => 'id', 'type' => 'integer', 'id' => true]);
        $classMetadata->mapManyToOne(['fieldName' => 'author', 'targetEntity' => \stdClass::class]);
        $entityDto = new EntityDto(\stdClass::class, $classMetadata);

        $filter = EntityFilter::new('author');
        $filterDataDto = FilterDataDto::new(0, $filter->getAsDto(), 'entity', [
            'comparison' => $comparison,
            'value' => $value,
        ]);

        $filter->apply($queryBuilder, $filterDataDto, null, $entityDto);

        $this->assertStringContainsString($expectedCondition, (string) $queryBuilder->getDQLPart('where'));
    }
}
