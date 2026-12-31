<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Field\Configurator;

use Doctrine\ORM\PersistentCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\NestedAssociationResolverInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Factory\ControllerFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\EntityFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FieldFactory;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Form\DataAccessor\NestedPropertyPathAccessors;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\CrudFormType;
use EasyCorp\Bundle\EasyAdminBundle\Registry\CrudFormControllerFinder;
use EasyCorp\Bundle\EasyAdminBundle\Security\CrudPermissionChecker;
use Symfony\Component\Form\Extension\Core\Type\CountryType;
use Symfony\Component\Form\Extension\Core\Type\CurrencyType;
use Symfony\Component\Form\Extension\Core\Type\LanguageType;
use Symfony\Component\Form\Extension\Core\Type\LocaleType;
use Symfony\Component\Form\Extension\Core\Type\TimezoneType;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use function Symfony\Component\String\u;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final readonly class CollectionConfigurator implements FieldConfiguratorInterface
{
    public function __construct(
        private RequestStack $requestStack,
        private EntityFactory $entityFactory,
        private ControllerFactory $controllerFactory,
        private FieldFactory $fieldFactory,
        private AdminContextProviderInterface $adminContextProvider,
        private NestedAssociationResolverInterface $associationResolver,
        private ?CrudPermissionChecker $crudPermissionChecker = null,
        private ?CrudFormControllerFinder $crudFormControllerFinder = null,
        private ?NestedPropertyPathAccessors $nestedPropertyPathAccessors = null,
    ) {
    }

    public function supports(FieldDto $field, EntityDto $entityDto): bool
    {
        return CollectionField::class === $field->getFieldFqcn();
    }

    public function configure(FieldDto $field, EntityDto $entityDto, AdminContext $context): void
    {
        $rootPropertyName = $field->getProperty();
        $resolvedProperty = $this->associationResolver->resolveNestedAssociations(null, $entityDto, $rootPropertyName, true);

        // this method and the ones it calls read the property name from the FieldDto, so it's
        // temporarily replaced by the resolved name (e.g. 'issues' for 'developer.issues'); the
        // original name is restored at the end because it's also the field name of the root entity form
        $field->setProperty($resolvedProperty->getPropertyName());

        try {
            $this->configureField($field, $resolvedProperty->getEntityDto(), $context, $rootPropertyName);
        } finally {
            $field->setProperty($rootPropertyName);
        }
    }

    private function configureField(FieldDto $field, EntityDto $entityDto, AdminContext $context, string $rootPropertyName): void
    {
        if (null !== $entryTypeFqcn = $field->getCustomOptions()->get(CollectionField::OPTION_ENTRY_TYPE)) {
            $field->setFormTypeOption('entry_type', $entryTypeFqcn);
        }

        $autocompletableFormTypes = [CountryType::class, CurrencyType::class, LanguageType::class, LocaleType::class, TimezoneType::class];
        if (\in_array($entryTypeFqcn, $autocompletableFormTypes, true)) {
            $field->setFormTypeOption('entry_options.attr.data-ea-widget', 'ea-autocomplete');
        }

        // the contents of this field are a collection of other fields, so it cannot be sorted
        $field->setSortable(false);

        $field->setFormTypeOptionIfNotSet('allow_add', $field->getCustomOptions()->get(CollectionField::OPTION_ALLOW_ADD));
        $field->setFormTypeOptionIfNotSet('allow_delete', $field->getCustomOptions()->get(CollectionField::OPTION_ALLOW_DELETE));
        $field->setFormTypeOptionIfNotSet('by_reference', false);
        $field->setFormTypeOptionIfNotSet('delete_empty', true);

        if (str_contains($rootPropertyName, '.')) {
            ($this->nestedPropertyPathAccessors ?? new NestedPropertyPathAccessors(new PropertyAccessor()))->configure($field);
        }

        // TODO: check why this label (hidden by default) is not working properly
        // (generated values are always the same for all elements)
        $field->setFormTypeOptionIfNotSet('entry_options.label', $field->getCustomOptions()->get(CollectionField::OPTION_SHOW_ENTRY_LABEL));

        // collection items range from a simple <input text> to a complex multi-field form
        // the 'entryIsComplex' setting tells if the collection item is so complex that needs a special
        // rendering not applied to simple collection items
        if (null === $field->getCustomOption(CollectionField::OPTION_ENTRY_IS_COMPLEX)) {
            $definesEntryType = null !== $entryTypeFqcn = $field->getCustomOption(CollectionField::OPTION_ENTRY_TYPE);
            $isSymfonyCoreFormType = null !== u($entryTypeFqcn ?? '')->indexOf('Symfony\Component\Form\Extension\Core\Type');
            $isComplexEntry = $definesEntryType && !$isSymfonyCoreFormType;

            $field->setCustomOption(CollectionField::OPTION_ENTRY_IS_COMPLEX, $isComplexEntry);
        }

        $field->setFormattedValue($this->formatCollection($field, $context));

        $this->configureEntryType($field, $entityDto, $context, $rootPropertyName);

        $field->setFormTypeOptionIfNotSet('prototype_name', $this->getPrototypeName($field));
    }

    /**
     * When adding an entry, JavaScript replaces this name by the index of the entry in the whole
     * prototype, which includes the prototypes of the nested collections. If they had the same name
     * (e.g. in a tree of entities) their entries would be added to the wrong parent.
     */
    private function getPrototypeName(FieldDto $field): string
    {
        $prototypeName = '__'.u($field->getProperty())->replace('.', '_').'name__';
        $nestedPrototypeNames = $this->getNestedPrototypeNames($field);
        while (\in_array($prototypeName, $nestedPrototypeNames, true)) {
            $prototypeName = '__parent_'.substr($prototypeName, 2);
        }

        return $prototypeName;
    }

    /**
     * @return list<string|null>
     */
    private function getNestedPrototypeNames(FieldDto $field): array
    {
        $prototypeNames = [];
        foreach (['entry_options.entityDto', 'prototype_options.entityDto', 'entityDto', 'editEntityDto'] as $formTypeOption) {
            foreach ($field->getFormTypeOption($formTypeOption)?->getFields() ?? [] as $nestedField) {
                $prototypeNames = [...$prototypeNames, $nestedField->getFormTypeOption('prototype_name'), ...$this->getNestedPrototypeNames($nestedField)];
            }
        }

        return $prototypeNames;
    }

    private function formatCollection(FieldDto $field, AdminContext $context): int|string|null
    {
        if (null !== $field->getFormatValueCallable()) {
            // CommonPostConfigurator passes the original collection to the formatter on these pages
            if (\in_array($context->getCrud()->getCurrentPage(), [Crud::PAGE_INDEX, Crud::PAGE_DETAIL], true)) {
                return null;
            }

            return $this->countNumElements($field->getValue());
        }

        $doctrineMetadata = $field->getDoctrineMetadata();
        if ('array' !== $doctrineMetadata->get('type') && !$field->getValue() instanceof PersistentCollection) {
            return $this->countNumElements($field->getValue());
        }

        $collectionItemsAsText = [];
        foreach ($field->getValue() ?? [] as $item) {
            if (!\is_string($item) && !$item instanceof \Stringable) {
                return $this->countNumElements($field->getValue());
            }

            $collectionItemsAsText[] = (string) $item;
        }

        $isDetailAction = Action::DETAIL === $context->getCrud()->getCurrentAction();
        $maxLength = $field->getCustomOption(CollectionField::OPTION_MAX_LENGTH) ?? ($isDetailAction ? 512 : 32);

        return u(', ')->join($collectionItemsAsText)->truncate($maxLength, '…')->toString();
    }

    private function countNumElements(mixed $collection): int
    {
        if (null === $collection) {
            return 0;
        }

        if (is_countable($collection)) {
            return \count($collection);
        }

        if ($collection instanceof \Traversable) {
            return iterator_count($collection);
        }

        return 0;
    }

    private function configureEntryType(FieldDto $fieldDto, EntityDto $entityDto, AdminContext $context, string $rootPropertyName): void
    {
        // entry_type and prototype options are only consumed when the field is
        // rendered as a form (NEW/EDIT). On INDEX/DETAIL the field is rendered
        // through formatCollection(), so the entry-type setup is wasted work
        // and, more importantly, calling configureFields(PAGE_EDIT) on the
        // target CRUD controller can run user code that expects a real entity
        // instance (it has none here): see #7460.
        if (!\in_array($context->getCrud()->getCurrentPage(), [Crud::PAGE_EDIT, Crud::PAGE_NEW], true)) {
            return;
        }

        if (true === $fieldDto->getCustomOption(CollectionField::OPTION_ENTRY_USES_CRUD_FORM)) {
            if (!$entityDto->getClassMetadata()->hasAssociation($fieldDto->getProperty())) {
                throw new \RuntimeException(sprintf('The "%s" collection field of "%s" cannot use the "useEntryCrudForm()" method because it is not a Doctrine association.', $rootPropertyName, $context->getCrud()?->getControllerFqcn()));
            }

            if (null !== $fieldDto->getCustomOptions()->get(CollectionField::OPTION_ENTRY_TYPE)) {
                throw new \RuntimeException(sprintf('The "%s" collection field of "%s" can render its entries using a Symfony Form (via the "setEntryType()" method) or using an EasyAdmin CRUD Form (via the "useEntryCrudForm()" method) but you cannot use both methods at the same time. Remove one of those two methods.', $rootPropertyName, $context->getCrud()?->getControllerFqcn()));
            }

            $targetCrudControllerFqcn = $fieldDto->getCustomOption(CollectionField::OPTION_ENTRY_CRUD_CONTROLLER_FQCN)
                ?? $this->findCrudFormControllerFqcn($entityDto->getClassMetadata()->getAssociationTargetClass($fieldDto->getProperty()), $context);

            if (null === $targetCrudControllerFqcn) {
                throw new \RuntimeException(sprintf('The "%s" collection field of "%s" wants to render its entries using an EasyAdmin CRUD form. However, no CRUD form was found related to this field. You can either create a CRUD controller for the entity "%s" or pass the CRUD controller to use as the first argument of the "useEntryCrudForm()" method.', $rootPropertyName, $context->getCrud()?->getControllerFqcn(), $entityDto->getClassMetadata()->getAssociationTargetClass($fieldDto->getProperty())));
            }
        } elseif (null === $fieldDto->getFormTypeOption('entry_type')
            && $entityDto->getClassMetadata()->hasAssociation($fieldDto->getProperty())) {
            $targetCrudControllerFqcn = $this->findCrudFormControllerFqcn($entityDto->getClassMetadata()->getAssociationTargetClass($fieldDto->getProperty()), $context);

            if (null === $targetCrudControllerFqcn) {
                return;
            }
        } else {
            return;
        }

        $targetEntityFqcn = $entityDto->getClassMetadata()->getAssociationTargetClass($fieldDto->getProperty());

        $this->applyEntityPermission($fieldDto, $context, $targetCrudControllerFqcn);

        $editEntityDto = $this->createEntityDto(
            $targetEntityFqcn,
            $targetCrudControllerFqcn,
            Action::EDIT,
            $fieldDto->getCustomOption(CollectionField::OPTION_ENTRY_CRUD_EDIT_PAGE_NAME) ?? Crud::PAGE_EDIT,
            Crud::PAGE_EDIT,
        );
        $newEntityDto = $this->createEntityDto(
            $targetEntityFqcn,
            $targetCrudControllerFqcn,
            Action::NEW,
            $fieldDto->getCustomOption(CollectionField::OPTION_ENTRY_CRUD_NEW_PAGE_NAME) ?? Crud::PAGE_NEW,
            Crud::PAGE_NEW,
        );

        // Build new collection entries through the embedded controller's createEntity()
        // so its overrides (default values, factory pattern, etc.) are honored, instead of
        // falling back to instantiating `$targetEntityFqcn` directly via Symfony Form.
        // - `prototype_data` shapes the rendered prototype HTML (read at build time).
        // - `entry_options.empty_data` is called by Symfony when binding a new (empty)
        //   entry on form submit, once per added entry.
        // The context is intentionally NOT swapped to the embedded entity around the
        // createEntity() call: callers commonly read `$this->getContext()->getEntity()`
        // to populate the parent foreign key on the new entry, which only works when the
        // parent context is left in place.
        // When createEntity() returns null, neither option is set so Symfony builds the
        // entry with its own `empty_data` (the default one or the one set by the user).
        // See #6991.
        $controllerFactory = $this->controllerFactory;
        $requestStack = $this->requestStack;
        $createEntryEntity = static function () use ($controllerFactory, $requestStack, $targetCrudControllerFqcn, $targetEntityFqcn): ?object {
            $request = $requestStack->getMainRequest();
            $controller = null !== $request
                ? $controllerFactory->getCrudControllerInstance($targetCrudControllerFqcn, Action::NEW, $request)
                : null;

            return null !== $controller
                ? $controller->createEntity($targetEntityFqcn)
                : new $targetEntityFqcn();
        };

        $fieldDto->setFormTypeOption('entry_type', CrudFormType::class);
        $fieldDto->setFormTypeOption('entry_options.entityDto', $editEntityDto);
        $fieldDto->setFormTypeOption('prototype_options.entityDto', $newEntityDto);

        $prototypeEntity = $createEntryEntity();
        if (null !== $prototypeEntity) {
            $fieldDto->setFormTypeOptionIfNotSet('prototype_data', $prototypeEntity);
            $fieldDto->setFormTypeOptionIfNotSet('entry_options.empty_data', $createEntryEntity);
        }

        AssociationConfigurator::addAssetsOfNestedCrudForms($fieldDto, $entityDto, $context, $editEntityDto, $newEntityDto);
    }

    /**
     * The entries are edited and created with the CRUD forms of the target controller, so they
     * must respect its entity permission as its own 'edit' and 'new' pages do.
     */
    private function applyEntityPermission(FieldDto $fieldDto, AdminContext $context, string $targetCrudControllerFqcn): void
    {
        if (null === $this->crudPermissionChecker) {
            return;
        }

        // this is checked even if the target controller defines no entity permission, because the
        // voters of the application can deny the entries too, as they do in the pages of that controller
        $crudPermissionChecker = $this->crudPermissionChecker;
        $fieldDto->setCustomOption(CrudFormType::FIELD_OPTION_IS_ENTITY_GRANTED, static function (mixed $entries) use ($crudPermissionChecker, $context, $targetCrudControllerFqcn): bool {
            foreach (is_iterable($entries) ? $entries : [] as $entry) {
                if (\is_object($entry) && !$crudPermissionChecker->isEntityAccessGranted($context, $targetCrudControllerFqcn, $entry)) {
                    return false;
                }
            }

            return true;
        });

        if (!$crudPermissionChecker->isEntityAccessGranted($context, $targetCrudControllerFqcn, null)) {
            $fieldDto->setFormTypeOption('allow_add', false);
        }
    }

    /**
     * @param class-string $targetEntityFqcn
     * @param class-string $targetCrudControllerFqcn
     */
    private function createEntityDto(string $targetEntityFqcn, string $targetCrudControllerFqcn, string $crudAction, string $crudControllerPageName, string $crudPageName): EntityDto
    {
        $entityDto = $this->entityFactory->create($targetEntityFqcn);
        $request = $this->requestStack->getMainRequest();

        $crudController = $this->controllerFactory->getCrudControllerInstance(
            $targetCrudControllerFqcn,
            $crudAction,
            $request
        );

        $originalContext = $this->adminContextProvider->getContext();

        // temporarily swap AdminContext with the collection's EntityDto
        // (this allows e.g. the CRUD controller of the collection entry to get the correct entity instance)
        if ($originalContext instanceof AdminContext && null !== $request) {
            $collectionContext = $originalContext->withEntity($entityDto);
            $request->attributes->set(EA::CONTEXT_REQUEST_ATTRIBUTE, $collectionContext);
        }

        try {
            $fields = new FieldCollection($crudController->configureFields($crudControllerPageName));
            AssociationConfigurator::setEmbeddedCrudFormAutocompleteContext($fields, $targetCrudControllerFqcn, $crudPageName, $crudControllerPageName);
            $this->fieldFactory->processFields($entityDto, $fields, $crudPageName);
        } finally {
            // restore the original context
            if ($originalContext instanceof AdminContext && null !== $request) {
                $request->attributes->set(EA::CONTEXT_REQUEST_ATTRIBUTE, $originalContext);
            }
        }

        return $entityDto;
    }

    /**
     * @param class-string $entityFqcn
     *
     * @return class-string|null
     */
    private function findCrudFormControllerFqcn(string $entityFqcn, AdminContext $context): ?string
    {
        if (null === $this->crudFormControllerFinder) {
            return $context->getAdminControllers()->findCrudControllerByEntity($entityFqcn);
        }

        return $this->crudFormControllerFinder->findByEntity($entityFqcn, $context);
    }
}
