<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Filter;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Query\Expr\Andx;
use Doctrine\ORM\Query\Expr\Orx;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
use EasyCorp\Bundle\EasyAdminBundle\Form\Filter\Type\ArrayFilterType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final class ArrayFilter implements FilterInterface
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
            ->setFormType(ArrayFilterType::class)
            ->setFormTypeOption('translation_domain', 'EasyAdminBundle');
    }

    /**
     * @param array<mixed> $choices
     */
    public function setChoices(array $choices): self
    {
        $this->dto->setFormTypeOption('value_type_options.choices', $choices);

        return $this;
    }

    /**
     * @param array<string|TranslatableInterface> $choiceGenerator
     */
    public function setTranslatableChoices(array $choiceGenerator): self
    {
        $this->dto->setFormTypeOption('value_type_options.choices', array_keys($choiceGenerator));
        $this->dto->setFormTypeOption('value_type_options.choice_label', static fn ($value) => $choiceGenerator[$value]);

        return $this;
    }

    public function canSelectMultiple(bool $selectMultiple = true): self
    {
        $this->dto->setFormTypeOption('value_type_options.multiple', $selectMultiple);

        return $this;
    }

    public function apply(QueryBuilder $queryBuilder, FilterDataDto $filterDataDto, ?FieldDto $fieldDto, EntityDto $entityDto): void
    {
        $alias = $filterDataDto->getEntityAlias();
        $property = $filterDataDto->getProperty();
        $comparison = $filterDataDto->getComparison();
        $parameterName = $filterDataDto->getParameterName();
        $value = $filterDataDto->getValue();

        // the Doctrine type is read from the entity metadata instead of $fieldDto because the DTO
        // can be null (e.g. when the filtered property is not configured as a field of the current page)
        $propertyType = ($filterDataDto->getEntityDto() ?? $entityDto)->getClassMetadata()->getTypeOfField($property);
        $propertyExpression = match ($propertyType) {
            // simple_array values are stored as 'a,b,c'; wrapping them in commas makes the filter match whole items
            Types::SIMPLE_ARRAY => sprintf('CONCAT(\',\', %s.%s, \',\')', $alias, $property),
            // PostgreSQL doesn't support LIKE on JSON columns; concatenating an empty string turns them into text
            Types::JSON => sprintf('CONCAT(%s.%s, \'\')', $alias, $property),
            default => sprintf('%s.%s', $alias, $property),
        };
        $platform = $queryBuilder->getEntityManager()->getConnection()->getDatabasePlatform();
        $hasChoices = [] !== ($filterDataDto->getFormTypeOption('value_type_options.choices') ?? []);
        $itemPattern = Types::SIMPLE_ARRAY === $propertyType ? '%%,%s,%%' : '%%%s%%';

        if (null === $value || [] === $value) {
            $queryBuilder->andWhere(sprintf('%s.%s %s', $alias, $property, $comparison));
        } else {
            $isContainsAll = ComparisonType::CONTAINS_ALL === $comparison;
            $isNotContains = ComparisonType::NOT_CONTAINS === $comparison;
            // "contains all" and "does not contain" both require every per-value condition to hold
            $clause = $isContainsAll || $isNotContains ? new Andx() : new Orx();
            $comparison = $isContainsAll ? 'LIKE' : $comparison;
            foreach ($value as $key => $item) {
                $itemParameterName = sprintf('%s_%s', $parameterName, $key);
                $patterns = [(string) $item];
                // choices entered by hand are always strings, even for JSON numbers and booleans
                $isJsonScalar = is_numeric($item) || \in_array($item, ['true', 'false', 'null'], true);
                if (Types::JSON === $propertyType && \is_string($item) && ($hasChoices || !$isJsonScalar)) {
                    // include the quotes to match a whole JSON string. Native JSON columns can
                    // return unescaped Unicode and slashes even when Doctrine escaped them.
                    $patterns = array_unique([
                        json_encode($item, \JSON_THROW_ON_ERROR),
                        json_encode($item, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES),
                    ]);
                }

                $itemClause = ComparisonType::NOT_CONTAINS === $comparison ? new Andx() : new Orx();
                foreach ($patterns as $index => $pattern) {
                    $name = 0 === $index ? $itemParameterName : $itemParameterName.'_unescaped';
                    $itemClause->add(sprintf("%s %s :%s ESCAPE '!'", $propertyExpression, $comparison, $name));
                    $queryBuilder->setParameter($name, sprintf($itemPattern, $platform->escapeStringForLike($pattern, '!')));
                }
                $clause->add($itemClause);
            }
            if ($isNotContains) {
                $clause = (new Orx())->add($clause)->add(sprintf('%s.%s IS NULL', $alias, $property));
            }
            $queryBuilder->andWhere($clause);
        }
    }
}
