<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Orm;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Expr\Orx;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\SearchMode;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\SortOrder;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Factory\EntityFactoryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\EntityRepositoryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\NestedAssociationResolverInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\ResolvedPropertyDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntitySearchEvent;
use EasyCorp\Bundle\EasyAdminBundle\Factory\ControllerFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FieldFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FormFactory;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\FiltersFormType;
use EasyCorp\Bundle\EasyAdminBundle\Security\Permission;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class EntityRepository implements EntityRepositoryInterface, NestedAssociationResolverInterface
{
    /**
     * Associations already joined by resolveNestedAssociations(), indexed by their
     * property path. The map is keyed by query builder so that no state is shared
     * between different queries (or requests, in long-running PHP runtimes).
     *
     * @var \WeakMap<QueryBuilder, array<string, string>>
     */
    private \WeakMap $joinedAssociations;
    private \WeakMap $propertiesDeniedOnOtherPages;

    public function __construct(
        private AdminContextProviderInterface $adminContextProvider,
        private ManagerRegistry $doctrine,
        private EntityFactoryInterface $entityFactory,
        private FormFactory $formFactory,
        private EventDispatcherInterface $eventDispatcher,
        private ?AuthorizationCheckerInterface $authorizationChecker = null,
        private ?ControllerFactory $controllerFactory = null,
    ) {
        if (null === $authorizationChecker) {
            @trigger_deprecation('easycorp/easyadmin-bundle', '5.10.4', 'Not passing an instance of "%s" as the sixth argument of "%s::__construct()" is deprecated and it will be required in EasyAdmin 6.0.', AuthorizationCheckerInterface::class, self::class);
        }

        if (null === $controllerFactory) {
            @trigger_deprecation('easycorp/easyadmin-bundle', '5.11.2', 'Not passing an instance of "%s" as the seventh argument of "%s::__construct()" is deprecated and it will be required in EasyAdmin 6.0.', ControllerFactory::class, self::class);
        }

        /** @var \WeakMap<QueryBuilder, array<string, string>> $joinedAssociations */
        $joinedAssociations = new \WeakMap();
        $this->joinedAssociations = $joinedAssociations;

        /** @var \WeakMap<FieldCollection, array<string, true>> $propertiesDeniedOnOtherPages */
        $propertiesDeniedOnOtherPages = new \WeakMap();
        $this->propertiesDeniedOnOtherPages = $propertiesDeniedOnOtherPages;
    }

    public function createQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = $this->doctrine->getManagerForClass($entityDto->getFqcn());
        $queryBuilder = $entityManager->createQueryBuilder()
            ->select('entity')
            ->from($entityDto->getFqcn(), 'entity')
        ;

        if ('' !== $searchDto->getQuery()) {
            try {
                $databasePlatform = $entityManager->getConnection()->getDatabasePlatform();
            } catch (\Throwable) {
                $databasePlatform = null;
            }

            $this->addSearchClause($queryBuilder, $searchDto, $entityDto, $databasePlatform, $fields);
        }

        $appliedFilters = $searchDto->getAppliedFilters();
        if (null !== $appliedFilters && 0 !== \count($appliedFilters)) {
            $this->addFilterClause($queryBuilder, $searchDto, $entityDto, $filters, $fields);
        }

        $this->addOrderClause($queryBuilder, $searchDto, $entityDto, $fields);

        return $queryBuilder;
    }

    /**
     * Databases don't define the order of the rows that have the same values in all the
     * sorted columns. When paginating them, the same row could be on several pages and
     * others on none. Sorting by the identifier at the end makes their order predictable.
     *
     * @internal
     */
    public static function addIdentifierSort(QueryBuilder $queryBuilder): void
    {
        // the identifier might not be one of the grouped columns
        if ([] !== $queryBuilder->getDQLPart('groupBy')) {
            return;
        }

        // applications can also define the order as a DQL string, which can include several columns
        $orderBy = implode(', ', $queryBuilder->getDQLPart('orderBy'));
        // use the same direction as the last column so that databases can still use its index
        $sortOrder = 1 === preg_match('/\sDESC\s*$/i', $orderBy) ? SortOrder::DESC : SortOrder::ASC;

        $entityAlias = $queryBuilder->getRootAliases()[0];
        $classMetadata = $queryBuilder->getEntityManager()->getClassMetadata($queryBuilder->getRootEntities()[0]);
        foreach ($classMetadata->getIdentifierFieldNames() as $identifier) {
            // the Doctrine paginator doesn't support sorting by these identifiers in all cases
            if ($classMetadata->hasAssociation($identifier)) {
                continue;
            }

            $column = $entityAlias.'.'.$identifier;
            $isAlreadySorted = 1 === preg_match(sprintf('/(?:^|,)\s*%s\s*(?:$|,|(?:ASC|DESC)\b)/i', preg_quote($column, '/')), $orderBy);
            if (!$isAlreadySorted) {
                $queryBuilder->addOrderBy($column, self::normalizeSortOrder($sortOrder));
            }
        }
    }

    private function addSearchClause(QueryBuilder $queryBuilder, SearchDto $searchDto, EntityDto $entityDto, ?AbstractPlatform $databasePlatform, FieldCollection $fields): void
    {
        $isPostgreSql = $databasePlatform instanceof PostgreSQLPlatform;
        $searchablePropertiesConfig = $this->getSearchablePropertiesConfig($queryBuilder, $searchDto, $entityDto, $fields);

        $queryTerms = $searchDto->getQueryTerms();
        $queryTermIndex = 0;
        foreach ($queryTerms as $queryTerm) {
            ++$queryTermIndex;

            $lowercaseQueryTerm = mb_strtolower($queryTerm);
            $isNumericQueryTerm = is_numeric($queryTerm);
            $isInteger = 1 === preg_match('/^[+-]?[0-9]+$/D', $queryTerm);
            $isSmallIntegerQueryTerm = $isInteger && $queryTerm >= -32768 && $queryTerm <= 32767;
            $isIntegerQueryTerm = $isInteger && $queryTerm >= -2147483648 && $queryTerm <= 2147483647;
            $isUuidQueryTerm = Uuid::isValid($queryTerm);
            $isUlidQueryTerm = Ulid::isValid($queryTerm);

            $dqlParameters = [
                // adding '0' turns the string into a numeric value
                'numeric_query' => is_numeric($queryTerm) ? 0 + $queryTerm : $queryTerm,
                'uuid_query' => $queryTerm,
                'text_query' => '%'.($databasePlatform?->escapeStringForLike($lowercaseQueryTerm, '!') ?? $lowercaseQueryTerm).'%',
            ];

            $queryTermConditions = new Orx();
            foreach ($searchablePropertiesConfig as $propertyConfig) {
                $entityName = $propertyConfig['entity_name'];

                // this complex condition is needed to avoid issues on PostgreSQL databases
                if (
                    ($propertyConfig['is_small_integer'] && $isSmallIntegerQueryTerm)
                    || ($propertyConfig['is_integer'] && $isIntegerQueryTerm)
                    || ($propertyConfig['is_numeric'] && $isNumericQueryTerm)
                ) {
                    $parameterName = sprintf('query_for_numbers_%d', $queryTermIndex);
                    $queryTermConditions->add(sprintf('%s.%s = :%s', $entityName, $propertyConfig['property_name'], $parameterName));
                    $queryBuilder->setParameter($parameterName, $dqlParameters['numeric_query']);
                } elseif ($propertyConfig['is_guid'] && $isUuidQueryTerm) {
                    $parameterName = sprintf('query_for_uuids_%d', $queryTermIndex);
                    $queryTermConditions->add(sprintf('%s.%s = :%s', $entityName, $propertyConfig['property_name'], $parameterName));
                    $queryBuilder->setParameter($parameterName, $dqlParameters['uuid_query'], 'uuid' === $propertyConfig['property_data_type'] ? 'uuid' : null);
                } elseif ($propertyConfig['is_ulid'] && $isUlidQueryTerm) {
                    $parameterName = sprintf('query_for_ulids_%d', $queryTermIndex);
                    $queryTermConditions->add(sprintf('%s.%s = :%s', $entityName, $propertyConfig['property_name'], $parameterName));
                    $queryBuilder->setParameter($parameterName, $dqlParameters['uuid_query'], 'ulid');
                } elseif ($propertyConfig['is_text']) {
                    $parameterName = sprintf('query_for_text_%d', $queryTermIndex);
                    // concatenating an empty string is needed to avoid issues on PostgreSQL databases (https://github.com/EasyCorp/EasyAdminBundle/issues/6290)
                    $queryTermConditions->add(sprintf('LOWER(CONCAT(%s.%s, \'\')) LIKE :%s ESCAPE \'!\'', $entityName, $propertyConfig['property_name'], $parameterName));
                    $queryBuilder->setParameter($parameterName, $dqlParameters['text_query']);
                } elseif ($propertyConfig['is_json'] && !$isPostgreSql) {
                    // neither LOWER() nor LIKE() are supported for JSON columns by all PostgreSQL installations
                    $parameterName = sprintf('query_for_text_%d', $queryTermIndex);
                    $queryTermConditions->add(sprintf('LOWER(%s.%s) LIKE :%s ESCAPE \'!\'', $entityName, $propertyConfig['property_name'], $parameterName));
                    $queryBuilder->setParameter($parameterName, $dqlParameters['text_query']);
                }
            }

            // When no fields are queried, the current condition must not yield any results
            if (0 === $queryTermConditions->count()) {
                $queryTermConditions->add('0 = 1');
            }

            if (SearchMode::ALL_TERMS === $searchDto->getSearchMode()) {
                $queryBuilder->andWhere($queryTermConditions);
            } else {
                $queryBuilder->orWhere($queryTermConditions);
            }
        }

        $this->eventDispatcher->dispatch(new AfterEntitySearchEvent($queryBuilder, $searchDto, $entityDto));
    }

    private function addOrderClause(QueryBuilder $queryBuilder, SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields): void
    {
        // customSort comes from the URL and is validated; defaultSort comes from
        // Crud::setDefaultSort() and is trusted. A rejected customSort entry must
        // still leave the developer-supplied default for the same property in place
        $validatedCustomSort = array_filter(
            $searchDto->getCustomSort(),
            fn (string $sortOrder, string $sortProperty): bool => $this->isValidCustomSort($sortProperty, $sortOrder, $entityDto, $fields),
            \ARRAY_FILTER_USE_BOTH,
        );

        // array union preserves keys from the left operand, so customSort wins
        // over defaultSort for the same property — same precedence as SearchDto::getSort()
        $sort = $validatedCustomSort + $searchDto->getDefaultSort();
        $tieBreaker = [];
        foreach ($sort as $sortProperty => $sortOrder) {
            if (isset($tieBreaker[$sortProperty])) {
                continue;
            }

            $identifier = $this->applyOrderClause($queryBuilder, $entityDto, $fields, $sortProperty, $sortOrder);
            if (null === $identifier) {
                continue;
            }

            // an id sorted explicitly doesn't need a tie-breaker. However, when the collection comes
            // from customSort, an id that is only in defaultSort is ignored, so that reversing
            // the order of the collection also reverses the order of its ties
            $explicitSort = isset($validatedCustomSort[$sortProperty]) ? $validatedCustomSort : $sort;
            if (!isset($explicitSort[$identifier])) {
                $tieBreaker[$identifier] ??= $sortOrder;
            }
        }

        // sorting by the unique id earlier would make subsequent sort columns ineffective
        foreach ($tieBreaker as $property => $order) {
            $queryBuilder->addOrderBy('entity.'.$property, self::normalizeSortOrder($order));
        }
    }

    /**
     * @return string|null the identifier to use as a tie-breaker when sorting by collection size
     */
    private function applyOrderClause(QueryBuilder $queryBuilder, EntityDto $entityDto, FieldCollection $fields, string $sortProperty, string $sortOrder): ?string
    {
        $sortOrder = self::normalizeSortOrder($sortOrder);
        $sortFieldIsDoctrineAssociation = $this->isAssociation($entityDto, $sortProperty);

        if ($sortFieldIsDoctrineAssociation) {
            if (str_contains($sortProperty, '.')) {
                $pathToResolve = $sortProperty;
                $pathEndsInAssociation = $this->pathEndsInSingleValuedAssociation($entityDto, $sortProperty);

                if ($pathEndsInAssociation) {
                    // an AssociationField with a nested property (e.g. 'customer.country') sorts by the
                    // property defined with setSortProperty() or, by default, by the foreign key of the
                    // leaf association on its parent (mirroring the 'entity.assoc' single-level behavior)
                    $associationSortProperty = $this->getSortField($sortProperty, $fields)?->getCustomOption(AssociationField::OPTION_SORT_PROPERTY);
                    if (null !== $associationSortProperty) {
                        $pathToResolve = $sortProperty.'.'.$associationSortProperty;
                        $pathEndsInAssociation = false;
                    }
                }

                $resolvedProperty = $this->resolveNestedAssociations($queryBuilder, $entityDto, $pathToResolve, $pathEndsInAssociation);
                $queryBuilder->addOrderBy($resolvedProperty->getEntityAlias().'.'.$resolvedProperty->getPropertyName(), $sortOrder);

                return null;
            }

            // check if join has been added once before.
            if (!\in_array($sortProperty, $queryBuilder->getAllAliases(), true)) {
                $queryBuilder->leftJoin('entity.'.$sortProperty, $sortProperty);
            }

            // register the join in the shared cache so that resolveNestedAssociations() reuses it
            // when another sort property (e.g. a nested defaultSort) traverses the same association
            $joinedAssociations = $this->joinedAssociations[$queryBuilder] ?? [];
            if (!isset($joinedAssociations[$sortProperty])) {
                $joinedAssociations[$sortProperty] = $sortProperty;
                $this->joinedAssociations[$queryBuilder] = $joinedAssociations;
            }

            if ($entityDto->getClassMetadata()->isCollectionValuedAssociation($sortProperty)) {
                /** @var EntityManagerInterface $entityManager */
                $entityManager = $this->doctrine->getManagerForClass($entityDto->getFqcn());
                $countQueryBuilder = $entityManager->createQueryBuilder();
                $subQueryAlias = 'subQueryEntity_'.$sortProperty;
                $countAlias = 'sub_query_sort_'.$sortProperty;

                if (ClassMetadata::MANY_TO_MANY === $entityDto->getClassMetadata()->getAssociationMapping($sortProperty)['type']) {
                    // many-to-many relation
                    $countQueryBuilder
                        ->select($queryBuilder->expr()->count($subQueryAlias))
                        ->from($entityDto->getFqcn(), $subQueryAlias)
                        ->join($subQueryAlias.'.'.$sortProperty, 'relatedEntity_'.$sortProperty)
                        ->where($subQueryAlias.' = entity');
                } else {
                    // one-to-many relation
                    $countQueryBuilder
                        ->select($queryBuilder->expr()->count($subQueryAlias))
                        ->from($entityDto->getClassMetadata()->getAssociationTargetClass($sortProperty), $subQueryAlias)
                        ->where(sprintf('%s.%s = entity', $subQueryAlias, $entityDto->getClassMetadata()->getAssociationMapping($sortProperty)['mappedBy']));
                }

                $queryBuilder->addSelect(sprintf('(%s) as HIDDEN %s', $countQueryBuilder->getDQL(), $countAlias));
                $queryBuilder->addOrderBy($countAlias, $sortOrder);

                return $entityDto->getClassMetadata()->getSingleIdentifierFieldName();
            }

            $field = $this->getSortField($sortProperty, $fields);
            $associationSortProperty = $field?->getCustomOption(AssociationField::OPTION_SORT_PROPERTY);

            if (null === $associationSortProperty) {
                $queryBuilder->addOrderBy('entity.'.$sortProperty, $sortOrder);
            } else {
                $queryBuilder->addOrderBy($sortProperty.'.'.$associationSortProperty, $sortOrder);
            }
        } else {
            $queryBuilder->addOrderBy('entity.'.$sortProperty, $sortOrder);
        }

        return null;
    }

    private static function normalizeSortOrder(string $sortOrder): \SortDirection|string
    {
        $sortOrder = strtoupper($sortOrder);

        if (!self::queryBuilderAcceptsSortDirection()) {
            return $sortOrder;
        }

        return SortOrder::DESC === $sortOrder ? \SortDirection::Descending : \SortDirection::Ascending;
    }

    // Doctrine ORM 3.7 deprecated string directions in favor of the PHP 8.6 \SortDirection enum.
    // Checking that the enum exists is not enough: on PHP 8.6 (or with symfony/polyfill-php86
    // installed) it also exists next to ORM 2.20/3.6, whose addOrderBy() only accepts strings
    private static function queryBuilderAcceptsSortDirection(): bool
    {
        static $acceptsSortDirection = null;

        if (null === $acceptsSortDirection) {
            $orderParameterType = (new \ReflectionMethod(QueryBuilder::class, 'addOrderBy'))->getParameters()[1]->getType();
            $acceptsSortDirection = null !== $orderParameterType && str_contains((string) $orderParameterType, 'SortDirection');
        }

        return $acceptsSortDirection;
    }

    private function addFilterClause(QueryBuilder $queryBuilder, SearchDto $searchDto, EntityDto $entityDto, FilterCollection $configuredFilters, FieldCollection $fields): void
    {
        $filtersForm = $this->formFactory->createFiltersForm($configuredFilters, $this->adminContextProvider->getContext()->getRequest());
        if (!$filtersForm->isSubmitted()) {
            return;
        }

        $appliedFilters = $searchDto->getAppliedFilters();
        $i = 0;
        foreach ($filtersForm as $filterForm) {
            $propertyName = $filterForm->getName();
            $originalPropertyName = str_replace(FiltersFormType::EMBEDDED_PROPERTY_SEPARATOR, '.', $propertyName);

            $filter = $configuredFilters->get($originalPropertyName);
            // this filter is not defined or not applied
            if (null === $filter || !isset($appliedFilters[$propertyName])) {
                continue;
            }

            if ($this->isPropertyHiddenFromCurrentUser($originalPropertyName, $fields, $entityDto)) {
                continue;
            }

            // if the form filter is not valid then we should not apply the filter
            if (!$filterForm->isValid()) {
                continue;
            }

            $submittedData = $filterForm->getData();
            if (!\is_array($submittedData)) {
                $submittedData = [
                    'comparison' => ComparisonType::EQ,
                    'value' => $submittedData,
                ];
            }

            // a filter without a comparison (e.g. a query string written by hand) can't be applied
            if (!\is_string($submittedData['comparison'] ?? null) || '' === $submittedData['comparison']) {
                continue;
            }

            /** @var string $rootAlias */
            $rootAlias = current($queryBuilder->getRootAliases());

            try {
                $resolvedProperty = $this->resolveNestedAssociations($queryBuilder, $entityDto, $originalPropertyName, is_a($filter->getFqcn(), EntityFilter::class, true));
            } catch (\InvalidArgumentException) {
                // needed to support custom filters that use unmapped property names
                $resolvedProperty = null;
            }

            $filterDataDto = FilterDataDto::new($i, $filter, $rootAlias, $submittedData, $resolvedProperty);
            $filter->apply($queryBuilder, $filterDataDto, $fields->getByProperty($originalPropertyName), $entityDto);

            ++$i;
        }
    }

    /**
     * @return array<array{
     *     entity_name: string,
     *     property_data_type: string,
     *     property_name: string,
     *     is_boolean: bool,
     *     is_small_integer: bool,
     *     is_integer: bool,
     *     is_numeric: bool,
     *     is_text: bool,
     *     is_guid: bool,
     *     is_ulid: bool,
     *     is_json: bool,
     * }>
     */
    private function getSearchablePropertiesConfig(QueryBuilder $queryBuilder, SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields): array
    {
        $searchablePropertiesConfig = [];
        $configuredSearchableProperties = $searchDto->getSearchableProperties();
        $searchableProperties = (null === $configuredSearchableProperties || 0 === \count($configuredSearchableProperties)) ? $entityDto->getClassMetadata()->getFieldNames() : $configuredSearchableProperties;

        foreach ($searchableProperties as $searchableProperty) {
            if ($this->isPropertyHiddenFromCurrentUser($searchableProperty, $fields, $entityDto)) {
                continue;
            }

            try {
                $resolvedProperty = $this->resolveNestedAssociations($queryBuilder, $entityDto, $searchableProperty);
            } catch (\InvalidArgumentException) {
                // skip properties not mapped by Doctrine (e.g. virtual fields) instead of failing the whole search
                continue;
            }

            // In Doctrine ORM 3.x, FieldMapping implements \ArrayAccess; in 4.x it's an object with properties
            $fieldMapping = $resolvedProperty->getEntityDto()->getClassMetadata()->getFieldMapping($resolvedProperty->getPropertyName());
            // In Doctrine ORM 2.x, getFieldMapping() returns an array
            /** @phpstan-ignore-next-line function.impossibleType */
            if (\is_array($fieldMapping)) {
                /** @phpstan-ignore-next-line cast.useless */
                $fieldMapping = (object) $fieldMapping;
            }
            /** @phpstan-ignore-next-line function.alreadyNarrowedType */
            $propertyDataType = property_exists($fieldMapping, 'type') ? $fieldMapping->type : $fieldMapping['type'];

            $isBoolean = 'boolean' === $propertyDataType;
            $isSmallIntegerProperty = 'smallint' === $propertyDataType;
            $isIntegerProperty = 'integer' === $propertyDataType;
            $isNumericProperty = \in_array($propertyDataType, ['number', 'bigint', 'decimal', 'float'], true);
            // 'citext' is a PostgreSQL extension (https://github.com/EasyCorp/EasyAdminBundle/issues/2556)
            $isTextProperty = \in_array($propertyDataType, ['ascii_string', 'string', 'text', 'citext', 'array', 'simple_array'], true);
            $isGuidProperty = \in_array($propertyDataType, ['guid', 'uuid'], true);
            $isUlidProperty = 'ulid' === $propertyDataType;
            $isJsonProperty = 'json' === $propertyDataType;

            if (!$isBoolean
                && !$isSmallIntegerProperty
                && !$isIntegerProperty
                && !$isNumericProperty
                && !$isTextProperty
                && !$isGuidProperty
                && !$isUlidProperty
                && !$isJsonProperty
            ) {
                $entityFqcn = $resolvedProperty->getEntityDto()->getFqcn();

                /** @var \ReflectionNamedType|\ReflectionUnionType|null $idClassType */
                $idClassType = null;
                $reflectionClass = new \ReflectionClass($entityFqcn);

                // this is needed to handle inherited properties
                while (false !== $reflectionClass) {
                    if ($reflectionClass->hasProperty($resolvedProperty->getPropertyName())) {
                        $reflection = $reflectionClass->getProperty($resolvedProperty->getPropertyName());
                        $idClassType = $reflection->getType();
                        break;
                    }
                    $reflectionClass = $reflectionClass->getParentClass();
                }

                if (null !== $idClassType) {
                    /** @var \ReflectionNamedType|\ReflectionUnionType $idClassType */
                    $idClassName = $idClassType->getName();

                    if (class_exists($idClassName)) {
                        $isUlidProperty = (new \ReflectionClass($idClassName))->isSubclassOf(Ulid::class);
                        $isGuidProperty = (new \ReflectionClass($idClassName))->isSubclassOf(Uuid::class);
                    }
                }
            }

            $searchablePropertiesConfig[] = [
                'entity_name' => $resolvedProperty->getEntityAlias() ?? 'entity',
                'property_data_type' => $propertyDataType,
                'property_name' => $resolvedProperty->getPropertyName(),
                'is_boolean' => $isBoolean,
                'is_small_integer' => $isSmallIntegerProperty,
                'is_integer' => $isIntegerProperty,
                'is_numeric' => $isNumericProperty,
                'is_text' => $isTextProperty,
                'is_guid' => $isGuidProperty,
                'is_ulid' => $isUlidProperty,
                'is_json' => $isJsonProperty,
            ];
        }

        return $searchablePropertiesConfig;
    }

    /**
     * Supports arbitrarily nested associations (e.g. foo.bar.baz.qux), including
     * paths that traverse Doctrine embeddables. When a query builder is given, the
     * needed JOIN clauses are added to it (each association is joined only once,
     * even when resolving multiple property paths for the same query builder).
     */
    public function resolveNestedAssociations(?QueryBuilder $queryBuilder, EntityDto $rootEntityDto, string $propertyName, bool $mustEndWithAssociation = false): ResolvedPropertyDto
    {
        $associatedProperties = explode('.', $propertyName);
        $numAssociatedProperties = \count($associatedProperties);
        $resolvedEntityDto = $rootEntityDto;
        $joinedAssociations = null !== $queryBuilder ? ($this->joinedAssociations[$queryBuilder] ?? []) : [];
        $parentEntityAlias = null;
        if (null !== $queryBuilder) {
            $rootAliases = $queryBuilder->getRootAliases();
            $parentEntityAlias = [] === $rootAliases ? 'entity' : $rootAliases[0];
        }
        $fullPropertyName = $compoundPropertyName = $resolvedPropertyName = '';

        for ($i = 0; $i < $numAssociatedProperties; ++$i) {
            $resolvedPropertyName = trim($compoundPropertyName.'.'.$associatedProperties[$i], '.');
            $fullPropertyName = trim($fullPropertyName.'.'.$resolvedPropertyName, '.');

            if ($this->isAssociation($resolvedEntityDto, $resolvedPropertyName)) {
                if ($i === $numAssociatedProperties - 1) {
                    if (!$mustEndWithAssociation) {
                        throw new \InvalidArgumentException(sprintf('The "%s" property is not valid. When using associated properties, you must also define the exact field to target (e.g. "%s.id", "%s.name", etc.)', $propertyName, $propertyName, $propertyName));
                    }

                    // when the last property of the path is an association, no JOIN is
                    // needed because callers compare against the association itself
                    continue;
                }

                if (null !== $queryBuilder && null !== $parentEntityAlias) {
                    if (!isset($joinedAssociations[$fullPropertyName])) {
                        $aliasIndex = \count($joinedAssociations);
                        $joinedAssociations[$fullPropertyName] = Escaper::escapeDqlAlias($resolvedPropertyName.(0 === $aliasIndex ? '' : $aliasIndex));
                        $queryBuilder->leftJoin($parentEntityAlias.'.'.$resolvedPropertyName, $joinedAssociations[$fullPropertyName]);
                        $this->joinedAssociations[$queryBuilder] = $joinedAssociations;
                    }

                    $parentEntityAlias = $joinedAssociations[$fullPropertyName];
                }

                $resolvedEntityDto = $this->entityFactory->create($resolvedEntityDto->getClassMetadata()->getAssociationTargetClass($resolvedPropertyName));
                $compoundPropertyName = '';
            } else {
                // Normal & Embedded class properties
                $compoundPropertyName = $resolvedPropertyName;
            }
        }

        if (!$mustEndWithAssociation && !isset($resolvedEntityDto->getClassMetadata()->fieldMappings[$resolvedPropertyName])) {
            throw new \InvalidArgumentException(sprintf('The "%s" property is not valid. The field "%s" does not exist in "%s".', $propertyName, $resolvedPropertyName, $propertyName));
        }

        return new ResolvedPropertyDto($resolvedEntityDto, $parentEntityAlias, $resolvedPropertyName);
    }

    private function isAssociation(EntityDto $entityDto, string $propertyName): bool
    {
        $propertyNameParts = explode('.', $propertyName, 2);

        return $entityDto->getClassMetadata()->hasAssociation($propertyNameParts[0]);
    }

    private function pathEndsInSingleValuedAssociation(EntityDto $entityDto, string $propertyName): bool
    {
        try {
            $resolvedProperty = $this->resolveNestedAssociations(null, $entityDto, $propertyName, true);
        } catch (\InvalidArgumentException) {
            return false;
        }

        return $resolvedProperty->getEntityDto()->getClassMetadata()->isSingleValuedAssociation($resolvedProperty->getPropertyName());
    }

    private function isValidCustomSort(string $sortProperty, string $sortOrder, EntityDto $entityDto, FieldCollection $fields): bool
    {
        // the order direction reaches DQL via Expr\OrderBy as "$property $direction",
        // so an unvalidated value can smuggle a second ORDER BY column (e.g. "ASC, x DESC")
        $direction = strtoupper($sortOrder);
        if (SortOrder::ASC !== $direction && SortOrder::DESC !== $direction) {
            return false;
        }

        $classMetadata = $entityDto->getClassMetadata();

        // structural gate: the property must be a real Doctrine field or association,
        // or a nested path whose every segment maps to one, ending either in a field
        // (e.g. "author.publisher.name") or in a single-valued association (e.g.
        // "customer.country"). This also rejects any key with characters (commas, spaces,
        // quotes…) that could otherwise smuggle DQL fragments through identifier
        // interpolation. Embeddable properties (e.g. "address.city") are real Doctrine
        // fields with a dotted name (hasField() === true), so they don't need to be resolved
        if (str_contains($sortProperty, '.') && !$classMetadata->hasField($sortProperty)) {
            try {
                $this->resolveNestedAssociations(null, $entityDto, $sortProperty);
            } catch (\InvalidArgumentException) {
                if (!$this->pathEndsInSingleValuedAssociation($entityDto, $sortProperty)) {
                    return false;
                }
            }
        } elseif (!$classMetadata->hasField($sortProperty) && !$classMetadata->hasAssociation($sortProperty)) {
            return false;
        }

        $fieldDto = $this->getSortField($sortProperty, $fields);
        if (null === $fieldDto || false === $fieldDto->isSortable()) {
            return false;
        }

        // with setSortProperty() the query orders by that property of the association (e.g. 'author.email'), so check it
        $associationSortProperty = $fieldDto->getCustomOption(AssociationField::OPTION_SORT_PROPERTY);
        if (null !== $associationSortProperty) {
            $sortProperty .= '.'.$associationSortProperty;
        }

        return !$this->isPropertyHiddenFromCurrentUser($sortProperty, $fields, $entityDto);
    }

    /**
     * A property can be configured in several fields (e.g. one for the forms and another
     * one for the listings). Its sort options are those of the field that the current user
     * sees in the 'index' page, which is the column that displays (or not) the sort link.
     */
    private function getSortField(string $sortProperty, FieldCollection $fields): ?FieldDto
    {
        $fieldsOfDeniedLayoutContainers = null === $this->authorizationChecker ? [] : FieldFactory::getFieldsOfDeniedLayoutContainers($fields, $this->authorizationChecker);

        foreach ($fields as $fieldDto) {
            if ($sortProperty === $fieldDto->getProperty() && $fieldDto->isDisplayedOn(Crud::PAGE_INDEX)
                && !isset($fieldsOfDeniedLayoutContainers[$fieldDto->getUniqueId()])
                && false !== $this->authorizationChecker?->isGranted(Permission::EA_VIEW_FIELD, $fieldDto)) {
                return $fieldDto;
            }
        }

        // the sort defined by the developer with Crud::setDefaultSort() still needs the options of the property
        return $fields->getByProperty($sortProperty);
    }

    /**
     * Search, sort and filter results reveal the values of the properties they use, so
     * a property is hidden when some of its fields are denied to the current user and
     * none of the granted ones displays it on the 'index' page. A nested property is also
     * hidden when any association or embeddable of its path is hidden (e.g. 'author' for
     * 'author.email'). The fields defined inside a tab, column or fieldset denied to the
     * user are hidden too, as in all the backend pages.
     *
     * @param FieldCollection $fields the fields that configureFields() returns for the 'index' page
     */
    private function isPropertyHiddenFromCurrentUser(string $propertyPath, FieldCollection $fields, EntityDto $entityDto): bool
    {
        if (null === $this->authorizationChecker) {
            return false;
        }

        $fieldsOfDeniedLayoutContainers = FieldFactory::getFieldsOfDeniedLayoutContainers($fields, $this->authorizationChecker);

        $pathPrefix = '';
        foreach (explode('.', $propertyPath) as $pathPart) {
            $pathPrefix = '' === $pathPrefix ? $pathPart : $pathPrefix.'.'.$pathPart;

            $hasDeniedField = false;
            foreach ($fields as $fieldDto) {
                if ($pathPrefix !== $fieldDto->getProperty()) {
                    continue;
                }

                if (isset($fieldsOfDeniedLayoutContainers[$fieldDto->getUniqueId()]) || !$this->authorizationChecker->isGranted(Permission::EA_VIEW_FIELD, $fieldDto)) {
                    $hasDeniedField = true;

                    continue;
                }

                // a granted field only makes the property visible if it's displayed on the 'index'
                // page; the fields of the other pages may never show the stored values to the user
                // (e.g. a field of the 'new' form or of a page that the user can't access)
                if ($fieldDto->isDisplayedOn(Crud::PAGE_INDEX)) {
                    continue 2;
                }
            }

            if ($hasDeniedField || isset($this->getPropertiesDeniedOnOtherPages($fields, $entityDto)[$pathPrefix])) {
                return true;
            }
        }

        return false;
    }

    /**
     * configureFields() can return the restricted fields of a property only for pages other
     * than 'index' (e.g. inside an 'if (Crud::PAGE_DETAIL === $pageName)' block), so the list
     * of fields of the 'index' page doesn't know that the property is restricted.
     *
     * @return array<string, true> the properties with a field denied to the current user, as keys
     */
    private function getPropertiesDeniedOnOtherPages(FieldCollection $indexFields, EntityDto $entityDto): array
    {
        if (isset($this->propertiesDeniedOnOtherPages[$indexFields])) {
            return $this->propertiesDeniedOnOtherPages[$indexFields];
        }

        $deniedProperties = [];
        $context = $this->adminContextProvider->getContext();
        $crudDto = $context?->getCrud();
        // the fields can also belong to an entity that isn't the one of the current CRUD controller
        if (null === $this->authorizationChecker || null === $this->controllerFactory || null === $context || null === $crudDto || $crudDto->getEntityFqcn() !== $entityDto->getFqcn()) {
            return $this->propertiesDeniedOnOtherPages[$indexFields] = $deniedProperties;
        }

        $crudController = $this->controllerFactory->getCrudControllerInstance($crudDto->getControllerFqcn(), Action::INDEX, $context->getRequest());
        foreach ([Crud::PAGE_DETAIL, Crud::PAGE_EDIT, Crud::PAGE_NEW] as $pageName) {
            try {
                $pageFields = new FieldCollection($crudController?->configureFields($pageName) ?? []);
            } catch (\Throwable) {
                // the fields of these pages can need an entity instance, which doesn't exist in this request;
                // hiding all the properties in that case would break the search of working backends
                continue;
            }

            $fieldsOfDeniedLayoutContainers = FieldFactory::getFieldsOfDeniedLayoutContainers($pageFields, $this->authorizationChecker);
            foreach ($pageFields as $fieldDto) {
                if (isset($fieldsOfDeniedLayoutContainers[$fieldDto->getUniqueId()]) || !$this->authorizationChecker->isGranted(Permission::EA_VIEW_FIELD, $fieldDto)) {
                    $deniedProperties[$fieldDto->getProperty()] = true;
                }
            }
        }

        return $this->propertiesDeniedOnOtherPages[$indexFields] = $deniedProperties;
    }
}
