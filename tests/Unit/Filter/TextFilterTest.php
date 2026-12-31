<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Filter;

use Doctrine\DBAL\Types\GuidType;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\DoctrineTypesTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Doctrine\Types\UlidType;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

final class TextFilterTest extends TestCase
{
    use DoctrineTypesTrait;

    private const UUID = '018f3d2a-7c1b-7000-8000-000000000001';
    private const ULID = '01HWYJMZ0V00000000000000G1';

    #[DataProvider('provideValues')]
    public function testApplyBindsUidsWithTheTypeOfTheColumn(string $doctrineType, string $comparison, mixed $value, bool $isBoundWithColumnType): void
    {
        $queryBuilder = $this->applyFilter($doctrineType, $comparison, $value, ['uuid' => new UuidType(), 'ulid' => new UlidType()]);

        $parameter = $queryBuilder->getParameter('uid_0');
        $this->assertSame($value, $parameter->getValue());
        $this->assertSame($isBoundWithColumnType, $parameter->typeWasSpecified());
        if ($isBoundWithColumnType) {
            $this->assertSame($doctrineType, $parameter->getType());
        }
    }

    public static function provideValues(): iterable
    {
        yield 'uuid object' => ['uuid', ComparisonType::EQ, Uuid::fromString(self::UUID), true];
        yield 'uuid string' => ['uuid', ComparisonType::NEQ, self::UUID, true];
        yield 'ulid string' => ['ulid', ComparisonType::EQ, self::ULID, true];
        // Doctrine can't convert these values, so binding them with the type would throw an exception
        yield 'malformed uuid' => ['uuid', ComparisonType::EQ, 'not-an-id', false];
        yield 'malformed ulid' => ['ulid', ComparisonType::EQ, 'not-an-id', false];
        yield 'LIKE pattern' => ['uuid', ComparisonType::CONTAINS, '%'.self::UUID.'%', false];
        yield 'empty value in a text column' => [Types::STRING, ComparisonType::EQ, null, false];
        yield 'uuid in a guid column' => [Types::GUID, ComparisonType::EQ, self::UUID, false];
        yield 'uuid in a text column' => [Types::STRING, ComparisonType::EQ, self::UUID, false];
    }

    #[TestWith([ComparisonType::EQ, null])]
    #[TestWith([ComparisonType::NEQ, null])]
    #[TestWith([ComparisonType::EQ, ''])]
    #[TestWith([ComparisonType::NEQ, ''])]
    public function testApplyIgnoresEmptyUids(string $comparison, ?string $value): void
    {
        $queryBuilder = $this->applyFilter('uuid', $comparison, $value, ['uuid' => new UuidType()]);

        $this->assertNull($queryBuilder->getDQLPart('where'));
        $this->assertCount(0, $queryBuilder->getParameters());
    }

    #[TestWith([self::UUID])]
    #[TestWith([null])]
    public function testApplyDoesNotChangeTheQueryForUuidTypesOfOtherPackages(?string $value): void
    {
        $queryBuilder = $this->applyFilter('uuid', ComparisonType::EQ, $value, ['uuid' => new GuidType()]);

        $this->assertSame('entity.uid = :uid_0', (string) $queryBuilder->getDQLPart('where'));
        $this->assertSame($value, $queryBuilder->getParameter('uid_0')->getValue());
        $this->assertFalse($queryBuilder->getParameter('uid_0')->typeWasSpecified());
    }

    /**
     * @param array<string, Type> $doctrineTypes
     */
    private function applyFilter(string $propertyType, string $comparison, mixed $value, array $doctrineTypes): QueryBuilder
    {
        $queryBuilder = new QueryBuilder($this->createEntityManagerWithTypes($doctrineTypes));
        $filter = TextFilter::new('uid');
        $filterDataDto = FilterDataDto::new(0, $filter->getAsDto(), 'entity', ['comparison' => $comparison, 'value' => $value]);
        $classMetadata = new ClassMetadata(\stdClass::class);
        $classMetadata->mapField(['fieldName' => 'uid', 'type' => $propertyType]);

        $filter->apply($queryBuilder, $filterDataDto, null, new EntityDto(\stdClass::class, $classMetadata));

        return $queryBuilder;
    }
}
