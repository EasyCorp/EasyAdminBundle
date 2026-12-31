<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Filter;

use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
use EasyCorp\Bundle\EasyAdminBundle\Form\Filter\Type\TextFilterType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use EasyCorp\Bundle\EasyAdminBundle\Orm\FindDoctrineTypeTrait;
use Symfony\Bridge\Doctrine\Types\UlidType;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\AbstractUid;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final class TextFilter implements FilterInterface
{
    use FilterTrait;
    use FindDoctrineTypeTrait;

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

        // the value of these comparisons is a LIKE pattern whose literal '!', '%' and '_' are escaped by TextFilterType
        $escapeClause = \in_array($comparison, [ComparisonType::CONTAINS, ComparisonType::NOT_CONTAINS], true) ? " ESCAPE '!'" : '';

        $propertyType = ($filterDataDto->getEntityDto() ?? $entityDto)->getClassMetadata()->getTypeOfField($property);
        $isUidProperty = $this->isSymfonyUidType($queryBuilder, $propertyType);

        // comparing a column with NULL discards all rows, so ignore the empty values like the malformed ones
        if ($isUidProperty && (null === $value || '' === $value)) {
            return;
        }

        $isExactComparison = \in_array($comparison, [ComparisonType::EQ, ComparisonType::NEQ], true);

        $queryBuilder->andWhere(sprintf('%s.%s %s :%s%s', $alias, $property, $comparison, $parameterName, $escapeClause))
            ->setParameter($parameterName, $value, $isUidProperty && $isExactComparison && $this->isValidUid($value, $propertyType) ? $propertyType : null);
    }

    /**
     * Other packages use the same type names, but their types might not be able to convert strings.
     */
    private function isSymfonyUidType(QueryBuilder $queryBuilder, ?string $propertyType): bool
    {
        if (!\in_array($propertyType, [UuidType::NAME, UlidType::NAME], true)) {
            return false;
        }

        $doctrineType = $this->findDoctrineType($queryBuilder->getEntityManager()->getConnection(), $propertyType);

        return $doctrineType instanceof UuidType || $doctrineType instanceof UlidType;
    }

    /**
     * Doctrine throws an exception when it can't convert the value to the type of the parameter,
     * and custom form types can submit values that are not valid UIDs.
     */
    private function isValidUid(mixed $value, string $propertyType): bool
    {
        if (!\is_string($value) && !$value instanceof AbstractUid) {
            return false;
        }

        return UuidType::NAME === $propertyType ? Uuid::isValid((string) $value) : Ulid::isValid((string) $value);
    }
}
