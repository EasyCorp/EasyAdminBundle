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
use Symfony\Component\Form\FormInterface;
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
        $field->setFormTypeOptionIfNotSet('prototype_name', '__'.u($field->getProperty())->replace('.', '_').'name__');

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

        // Build collection entries through the embedded CRUD controller's createEntity()
        // so overridden defaults are honored. Creating the prototype during an ordinary
        // page request is unsafe: a factory/constructor may add it to a managed Doctrine
        // collection, making simply opening the edit form change its data (see #7721).
        // The prototype is populated on the first "Add" request instead.
        // Keep the original parent context: factories often use it for associations.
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

        // Symfony's empty_data is only evaluated on submission of a new entry.
        // Falling back to the standard empty_data behavior preserves controllers that
        // return null from createEntity(), without having to call it while rendering.
        $fieldDto->setFormTypeOptionIfNotSet('entry_options.empty_data',
            static fn (FormInterface $form): ?object => $createEntryEntity()
                ?? ($form->isEmpty() && !$form->isRequired() ? null : new $targetEntityFqcn())
        );

        AssociationConfigurator::addAssetsOfNestedCrudForms($fieldDto, $entityDto, $context, $editEntityDto, $newEntityDto);

        // Respect an explicit prototype_data option, and don't initialize prototypes
        // when additions are disabled. A lazy prototype is generated via the existing
        // CRUD URL only when the user explicitly clicks "Add new item".
        if (\array_key_exists('prototype_data', $fieldDto->getFormTypeOptions())
            || true !== $fieldDto->getFormTypeOption('allow_add')
            || false === $fieldDto->getFormTypeOption('prototype')) {
            return;
        }

        $request = $this->requestStack->getMainRequest();
        if (null !== $request && $request->isMethod('GET')
            && $rootPropertyName === $request->query->get('__ea_collection_prototype')) {
            $prototypeEntity = $createEntryEntity();
            if (null !== $prototypeEntity) {
                $fieldDto->setFormTypeOptionIfNotSet('prototype_data', $prototypeEntity);
            }
        } else {
            $fieldDto->setCustomOption('lazyPrototype', true);
        }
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
