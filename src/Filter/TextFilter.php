<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Filter;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
use EasyCorp\Bundle\EasyAdminBundle\Form\Filter\Type\TextFilterType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final class TextFilter implements FilterInterface
{
    use FilterTrait;

    /**
     * @param TranslatableInterface|string|false|null $label
     */
    public static function new(string $propertyName, $label = null): self
    {
        return (new self())
            ->setFilterFqcn(self::class)
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setFormType(TextFilterType::class)
            ->setFormTypeOption('translation_domain', 'EasyAdminBundle');
    }

    public function apply(QueryBuilder $queryBuilder, FilterDataDto $filterDataDto, ?FieldDto $fieldDto, EntityDto $entityDto): void
    {
        $alias = $filterDataDto->getEntityAlias();
        $property = $filterDataDto->getProperty();
        $comparison = $filterDataDto->getComparison();
        $parameterName = $filterDataDto->getParameterName();
        $value = $filterDataDto->getValue();

        $propertyExpression = sprintf('%s.%s', $alias, $property);
        $isComparableWithValue = match (($filterDataDto->getEntityDto() ?? $entityDto)->getClassMetadata()->getTypeOfField($property)) {
            // 'citext' is a PostgreSQL extension
            Types::ASCII_STRING, Types::BLOB, Types::STRING, Types::TEXT, 'citext' => true,
            // these columns can only be compared with full UUIDs
            Types::GUID, 'ulid', 'uuid' => Uuid::isValid((string) $value),
            default => false,
        };
        // PostgreSQL returns an error when comparing e.g. JSON and UUID columns with
        // some text; concatenating an empty string turns the column values into text
        if (!$isComparableWithValue && $queryBuilder->getEntityManager()->getConnection()->getDatabasePlatform() instanceof PostgreSQLPlatform) {
            $propertyExpression = sprintf("CONCAT(%s, '')", $propertyExpression);
        }

        // the value of these comparisons is a LIKE pattern whose literal '!', '%' and '_' are escaped by TextFilterType
        $escapeClause = \in_array($comparison, [ComparisonType::CONTAINS, ComparisonType::NOT_CONTAINS], true) ? " ESCAPE '!'" : '';

        $queryBuilder->andWhere(sprintf('%s %s :%s%s', $propertyExpression, $comparison, $parameterName, $escapeClause))
            ->setParameter($parameterName, $value);
    }
}
