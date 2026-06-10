<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Field\Configurator;

use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\TextAlign;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\NestedAssociationResolverInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Security\CrudPermissionCheckerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\AssetsDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Factory\ControllerFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\EntityFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FieldFactory;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Form\DataAccessor\NestedPropertyPathAccessors;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\CrudAutocompleteType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\CrudFormType;
use EasyCorp\Bundle\EasyAdminBundle\Registry\CrudFormControllerFinder;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Router\EntityIdReader;
use EasyCorp\Bundle\EasyAdminBundle\Security\AutocompleteContextSigner;
use EasyCorp\Bundle\EasyAdminBundle\Security\CrudPermissionChecker;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\Exception\UnexpectedTypeException;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use function Symfony\Component\Translation\t;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
final class AssociationConfigurator implements FieldConfiguratorInterface
{
    /**
     * @internal the CRUD controller and pages of the embedded CRUD form that defines a field,
     *           which the autocomplete URL must use instead of the ones of the current request
     */
    public const OPTION_EMBEDDED_CRUD_FORM_AUTOCOMPLETE_CONTEXT = 'embeddedCrudFormAutocompleteContext';
    /**
     * @internal the page name passed to configureFields() when it's not the originating page (e.g. a
     *           custom page name of an embedded CRUD form)
     */
    public const AUTOCOMPLETE_CONTEXT_PAGE_NAME = 'crudControllerPageName';
    /**
     * @internal the proof that the page name above was added by EasyAdmin and not by the user
     */
    public const AUTOCOMPLETE_CONTEXT_SIGNATURE = 'signature';

    /**
     * The embedded CRUD forms (controller FQCN and page name) whose fields are being configured.
     *
     * @var array<class-string, array<string, true>>
     */
    private array $crudFormsBeingConfigured = [];

    public function __construct(
        private readonly EntityFactory $entityFactory,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly RequestStack $requestStack,
        private readonly ControllerFactory $controllerFactory,
        private readonly FieldFactory $fieldFactory,
        private readonly CrudPermissionCheckerInterface $crudPermissionChecker,
        private readonly NestedAssociationResolverInterface $associationResolver,
        private readonly ?CrudPermissionChecker $entityPermissionChecker = null,
        private readonly ?CrudFormControllerFinder $crudFormControllerFinder = null,
        private readonly ?AutocompleteContextSigner $autocompleteContextSigner = null,
        private readonly ?NestedPropertyPathAccessors $nestedPropertyPathAccessors = null,
    ) {
        if (null === $autocompleteContextSigner) {
            @trigger_deprecation('easycorp/easyadmin-bundle', '5.11.2', 'Not passing an instance of "%s" as the tenth argument of "%s::__construct()" is deprecated and it will be required in EasyAdmin 6.0.', AutocompleteContextSigner::class, self::class);
        }
    }

    public function supports(FieldDto $field, EntityDto $entityDto): bool
    {
        return AssociationField::class === $field->getFieldFqcn();
    }

    public function configure(FieldDto $field, EntityDto $entityDto, AdminContext $context): void
    {
        $rootPropertyName = $field->getProperty();
        $resolvedProperty = $this->associationResolver->resolveNestedAssociations(null, $entityDto, $rootPropertyName, true);

        // this method and the ones it calls read the property name from the FieldDto, so it's
        // temporarily replaced by the resolved name (e.g. 'name' for 'author.name'); the original
        // name is restored at the end because it's also the field name of the root entity form
        $field->setProperty($resolvedProperty->getPropertyName());

        try {
            $this->configureField($field, $resolvedProperty->getEntityDto(), $context, $resolvedProperty->getPropertyName(), $rootPropertyName);
        } finally {
            $field->setProperty($rootPropertyName);
        }
    }

    /**
     * The page only loads the assets of its own fields, so a field that nests CRUD forms
     * must also carry the assets of the fields of those forms.
     *
     * @internal
     */
    public static function addAssetsOfNestedCrudForms(FieldDto $field, EntityDto $entityDto, AdminContext $context, EntityDto ...$nestedEntityDtos): void
    {
        // fields are also configured on pages that don't render the form, which must not load its assets
        $pageName = $context->getCrud()->getCurrentPage();
        if (!\in_array($pageName, [Crud::PAGE_EDIT, Crud::PAGE_NEW], true)) {
            return;
        }

        // CrudFormType removes the field when the entity permission of the nested forms denies its value,
        // which is only known here for the fields of the outer form (nested fields are configured without an entity)
        $isEntityGranted = $field->getCustomOption(CrudFormType::FIELD_OPTION_IS_ENTITY_GRANTED);
        if (null !== $isEntityGranted && null !== $entityDto->getInstance() && !$isEntityGranted($field->getValue())) {
            return;
        }

        $nestedAssets = new AssetsDto();
        foreach ($nestedEntityDtos as $nestedEntityDto) {
            foreach ($nestedEntityDto->getFields() ?? [] as $nestedField) {
                // filtered before merging because the forms that edit and create an entity
                // can limit the same asset to different pages and the last one would win
                $nestedAssets->mergeWith($nestedField->getAssets()->loadedOn($pageName));
            }
        }

        // the own assets of the field are merged twice: before the nested ones to keep their order and
        // after them to keep their configuration when a nested field adds them too (only the ones that
        // this page loads; otherwise they would replace nested assets that the page needs)
        $fieldAssets = $field->getAssets();
        $ownAssets = $fieldAssets->loadedOn($pageName);
        $fieldAssets->mergeWith($nestedAssets)->mergeWith($ownAssets);
    }

    /**
     * @internal
     */
    public static function setEmbeddedCrudFormAutocompleteContext(FieldCollection $fields, string $crudControllerFqcn, string $crudPageName, string $crudControllerPageName): void
    {
        $autocompleteContext = [
            EA::CRUD_CONTROLLER_FQCN => $crudControllerFqcn,
            'originatingPage' => $crudPageName,
        ];
        if ($crudControllerPageName !== $crudPageName) {
            $autocompleteContext[self::AUTOCOMPLETE_CONTEXT_PAGE_NAME] = $crudControllerPageName;
        }

        foreach ($fields as $fieldDto) {
            $fieldDto->setCustomOption(self::OPTION_EMBEDDED_CRUD_FORM_AUTOCOMPLETE_CONTEXT, $autocompleteContext);
        }
    }

    private function configureField(FieldDto $field, EntityDto $entityDto, AdminContext $context, string $propertyName, string $rootPropertyName): void
    {
        if (!$this->isAssociation($entityDto->getClassMetadata(), $propertyName)) {
            throw new \RuntimeException(sprintf('The "%s" field is not a Doctrine association, so it cannot be used as an association field.', $propertyName));
        }

        $targetEntityFqcn = $entityDto->getClassMetadata()->getAssociationTargetClass($propertyName);
        $isEmbeddedForm = true === $field->getCustomOption(AssociationField::OPTION_RENDER_AS_EMBEDDED_FORM);

        // the target CRUD controller can be NULL; in that case, field value doesn't link to the related entity
        $targetCrudControllerFqcn = $field->getCustomOption(AssociationField::OPTION_EMBEDDED_CRUD_FORM_CONTROLLER)
            ?? ($isEmbeddedForm ? $this->findCrudFormControllerFqcn($targetEntityFqcn, $context) : $context->getAdminControllers()->findCrudControllerByEntity($targetEntityFqcn));

        if ($isEmbeddedForm) {
            if (false === $entityDto->getClassMetadata()->isSingleValuedAssociation($propertyName)) {
                throw new \RuntimeException(
                    sprintf(
                        'The "%s" association field of "%s" is a to-many association but it\'s trying to use the "renderAsEmbeddedForm()" option, which is only available for to-one associations. If you want to use a CRUD form to render to-many associations, use a CollectionField instead of the AssociationField.',
                        $rootPropertyName,
                        $context->getCrud()?->getControllerFqcn(),
                    )
                );
            }

            if (null === $targetCrudControllerFqcn) {
                throw new \RuntimeException(
                    sprintf(
                        'The "%s" association field of "%s" wants to render its contents using an EasyAdmin CRUD form. However, no CRUD form was found related to this field. You can either create a CRUD controller for the entity "%s" or pass the CRUD controller to use as the first argument of the "renderAsEmbeddedForm()" method.',
                        $rootPropertyName,
                        $context->getCrud()?->getControllerFqcn(),
                        $entityDto->getClassMetadata()->getAssociationTargetClass($propertyName)
                    )
                );
            }

            $this->applyEntityPermission($field, $context, $targetCrudControllerFqcn);
            $this->configureCrudForm(
                $field,
                $entityDto,
                $context,
                $propertyName,
                $entityDto->getClassMetadata()->getAssociationTargetClass($propertyName),
                $targetCrudControllerFqcn,
            );

            if (str_contains($rootPropertyName, '.')) {
                ($this->nestedPropertyPathAccessors ?? new NestedPropertyPathAccessors(new PropertyAccessor()))->configure($field);
            }

            return;
        }

        $field->setCustomOption(AssociationField::OPTION_EMBEDDED_CRUD_FORM_CONTROLLER, $targetCrudControllerFqcn);

        if (AssociationField::WIDGET_AUTOCOMPLETE === $field->getCustomOption(AssociationField::OPTION_WIDGET)) {
            $field->setFormTypeOption('attr.data-ea-widget', 'ea-autocomplete');
        }

        // both autocomplete(renderAsHtml: true) and renderAsHtml(true) set the same option.
        // OPTION_ESCAPE_HTML_CONTENTS has inverted logic (true = escape, false = render as HTML)
        $field->setFormTypeOption('attr.data-ea-autocomplete-render-items-as-html', true === $field->getCustomOption(AssociationField::OPTION_ESCAPE_HTML_CONTENTS) ? 'false' : 'true');

        // check for embedded associations
        $propertyNameParts = explode('.', $propertyName);
        if (\count($propertyNameParts) > 1) {
            // prepare starting class for association
            /** @var class-string $targetEntityFqcn */
            $targetEntityFqcn = $entityDto->getClassMetadata()->getAssociationTargetClass($propertyNameParts[0]);
            array_shift($propertyNameParts);
            $metadata = $this->entityFactory->getEntityMetadata($targetEntityFqcn);

            foreach ($propertyNameParts as $association) {
                if (!$metadata->hasAssociation($association)) {
                    throw new \RuntimeException(sprintf('There is no association for the class "%s" with name "%s"', $targetEntityFqcn, $association));
                }

                // overwrite next class from association
                $targetEntityFqcn = $metadata->getAssociationTargetClass($association);

                // read next association metadata
                $metadata = $this->entityFactory->getEntityMetadata($targetEntityFqcn);
            }

            $accessor = new PropertyAccessor();
            $targetCrudControllerFqcn = $field->getCustomOption(AssociationField::OPTION_EMBEDDED_CRUD_FORM_CONTROLLER);

            $field->setFormTypeOptionIfNotSet('class', $targetEntityFqcn);

            $this->configurePreferredChoices($field);

            try {
                if (null !== $entityDto->getInstance()) {
                    $relatedEntityId = $accessor->getValue($entityDto->getInstance(), $propertyName.'.'.$metadata->getSingleIdentifierFieldName());
                    $relatedEntityDto = $this->entityFactory->create($targetEntityFqcn, $relatedEntityId);

                    $field->setCustomOption(AssociationField::OPTION_RELATED_URL, $this->generateLinkToAssociatedEntity($targetCrudControllerFqcn, $relatedEntityDto, $context));
                    $field->setFormattedValue($this->formatAsString($relatedEntityDto->getInstance(), $relatedEntityDto));
                }
            } catch (UnexpectedTypeException|RouteNotFoundException) {
                // this may throw an exception if:
                //   * something in the tree is null; do nothing in that case;
                //   * the route is not found, which happens when the associated entity is not accessible from this dashboard; do nothing in that case either.
            }
        } else {
            if ($entityDto->getClassMetadata()->isSingleValuedAssociation($propertyName)) {
                $this->configureToOneAssociation($field, $entityDto, $context);
            }

            if ($entityDto->getClassMetadata()->isCollectionValuedAssociation($propertyName)) {
                $this->configureToManyAssociation($field, $entityDto);
            }
        }

        if (true === $field->getCustomOption(AssociationField::OPTION_AUTOCOMPLETE)) {
            $targetCrudControllerFqcn = $field->getCustomOption(AssociationField::OPTION_EMBEDDED_CRUD_FORM_CONTROLLER);
            if (null === $targetCrudControllerFqcn) {
                throw new \RuntimeException(sprintf('The "%s" field cannot be autocompleted because it doesn\'t define the related CRUD controller FQCN with the "setCrudController()" method.', $rootPropertyName));
            }

            $field->setFormType(CrudAutocompleteType::class);

            try {
                $autocompleteEndpointUrl = $this->adminUrlGenerator
                    ->unsetAll()
                    ->set('page', 1) // The autocomplete should always start on the first page
                    ->setController($targetCrudControllerFqcn)
                    ->setAction('autocomplete')
                    ->set(AssociationField::PARAM_AUTOCOMPLETE_CONTEXT, $this->getAutocompleteContext($field, $context, $rootPropertyName))
                    ->generateUrl();
            } catch (RouteNotFoundException) {
                // this may throw a "route not found" exception if the associated entity is not
                // accessible from this dashboard; do nothing in that case.
            }

            $field->setFormTypeOption('attr.data-ea-autocomplete-endpoint-url', $autocompleteEndpointUrl ?? null);

            // pass autocomplete options to render the selected item the same as the other entries
            $autocompleteCallback = $field->getCustomOption(AssociationField::OPTION_AUTOCOMPLETE_CALLBACK);
            $autocompleteTemplate = $field->getCustomOption(AssociationField::OPTION_AUTOCOMPLETE_TEMPLATE);

            if (null !== $autocompleteCallback) {
                $field->setFormTypeOption('autocomplete_callback', $autocompleteCallback);
            } elseif (null !== $autocompleteTemplate) {
                $field->setFormTypeOption('autocomplete_template', $autocompleteTemplate);
            }
        } else {
            $field->setFormTypeOptionIfNotSet('query_builder', static function (EntityRepository $repository) use ($field) {
                // TODO: should this use `createIndexQueryBuilder` instead, so we get the default ordering etc.?
                // it would then be identical to the one used in autocomplete action, but it is a bit complex getting it in here
                $queryBuilder = $repository->createQueryBuilder('entity');
                if (null !== $queryBuilderCallable = $field->getCustomOption(AssociationField::OPTION_QUERY_BUILDER_CALLABLE)) {
                    $queryBuilder = $queryBuilderCallable($queryBuilder) ?? $queryBuilder;
                }

                return $queryBuilder;
            });
        }

        $url = $field->getCustomOption(AssociationField::OPTION_URL);
        if (\is_callable($url)) {
            $url = $url($entityDto, $context);
            $field->setCustomOption(AssociationField::OPTION_URL, $url);
        }
    }

    /**
     * The autocomplete action looks for the field in the CRUD controller, page and property
     * of this context, so they must be the ones used to define the field.
     *
     * @return array<string, mixed>
     */
    private function getAutocompleteContext(FieldDto $field, AdminContext $context, string $rootPropertyName): array
    {
        $embeddedCrudFormContext = $field->getCustomOption(self::OPTION_EMBEDDED_CRUD_FORM_AUTOCOMPLETE_CONTEXT);
        if (\is_array($embeddedCrudFormContext)) {
            $autocompleteContext = ['propertyName' => $rootPropertyName] + $embeddedCrudFormContext;

            if (isset($autocompleteContext[self::AUTOCOMPLETE_CONTEXT_PAGE_NAME]) && null !== $this->autocompleteContextSigner) {
                $autocompleteContext[self::AUTOCOMPLETE_CONTEXT_SIGNATURE] = $this->autocompleteContextSigner->sign(
                    $autocompleteContext[EA::CRUD_CONTROLLER_FQCN],
                    $rootPropertyName,
                    $autocompleteContext['originatingPage'],
                    $autocompleteContext[self::AUTOCOMPLETE_CONTEXT_PAGE_NAME],
                );
            }

            return $autocompleteContext;
        }

        $autocompleteContext = [
            EA::CRUD_CONTROLLER_FQCN => $context->getRequest()->attributes->get(EA::CRUD_CONTROLLER_FQCN),
            'propertyName' => $rootPropertyName,
            'originatingPage' => $context->getCrud()->getCurrentPage(),
        ];

        // needed when the permission of the page depends on the entity (e.g. a voter for the 'edit' page)
        if (null !== $entityId = EntityIdReader::fromRequest($context->getRequest())) {
            $autocompleteContext[EA::ENTITY_ID] = $entityId;
        }

        return $autocompleteContext;
    }

    /**
     * Recursive check if a string is a Doctrine association (e.g. "foo") or a nested Doctrine
     * association (e.g. "foo.bar").
     *
     * @param ClassMetadata<object> $entityClassMetadata
     */
    private function isAssociation(ClassMetadata $entityClassMetadata, string $property): bool
    {
        $nestedProperties = explode('.', $property);

        $nextProperty = array_shift($nestedProperties);

        if (!$entityClassMetadata->hasAssociation($nextProperty)) {
            return false;
        }

        if (0 === \count($nestedProperties)) {
            return true;
        }

        return $this->isAssociation(
            $this->entityFactory->getEntityMetadata($entityClassMetadata->getAssociationTargetClass($nextProperty)),
            implode('.', $nestedProperties),
        );
    }

    private function configureToOneAssociation(FieldDto $field, EntityDto $entityDto, AdminContext $context): void
    {
        $field->setCustomOption(AssociationField::OPTION_DOCTRINE_ASSOCIATION_TYPE, 'toOne');

        if (false === $field->getFormTypeOption('required')) {
            $field->setFormTypeOptionIfNotSet('attr.placeholder', t('label.form.empty_value', [], 'EasyAdminBundle'));
        }

        $targetEntityFqcn = $entityDto->getClassMetadata()->getAssociationTargetClass($field->getProperty());
        $targetCrudControllerFqcn = $field->getCustomOption(AssociationField::OPTION_EMBEDDED_CRUD_FORM_CONTROLLER);

        $targetEntityDto = null === $field->getValue()
            ? $this->entityFactory->create($targetEntityFqcn)
            : $this->entityFactory->createForEntityInstance($field->getValue());
        $field->setFormTypeOptionIfNotSet('class', $targetEntityDto->getFqcn());

        $this->configurePreferredChoices($field);

        try {
            $field->setCustomOption(AssociationField::OPTION_RELATED_URL, $this->generateLinkToAssociatedEntity($targetCrudControllerFqcn, $targetEntityDto, $context));
        } catch (RouteNotFoundException) {
            // this may throw a "route not found" exception if the associated entity is not
            // accessible from this dashboard; do nothing in that case.
        }

        $field->setFormattedValue($this->formatAsString($field->getValue(), $targetEntityDto));
    }

    private function configureToManyAssociation(FieldDto $field, EntityDto $entityDto): void
    {
        $field->setCustomOption(AssociationField::OPTION_DOCTRINE_ASSOCIATION_TYPE, 'toMany');

        $field->setFormTypeOptionIfNotSet('multiple', true);

        $field->setFormTypeOptionIfNotSet('class', $entityDto->getClassMetadata()->getAssociationTargetClass($field->getProperty()));

        $this->configurePreferredChoices($field);

        if (null === $field->getTextAlign()) {
            $field->setTextAlign(TextAlign::RIGHT);
        }

        $field->setFormattedValue($this->countNumElements($field->getValue()));
    }

    private function formatAsString(mixed $entityInstance, EntityDto $entityDto): ?string
    {
        if (null === $entityInstance) {
            return null;
        }

        if ($entityInstance instanceof \Stringable) {
            return (string) $entityInstance;
        }

        if (null !== $primaryKeyValue = $entityDto->getPrimaryKeyValue()) {
            return sprintf('%s #%s', $entityDto->getName(), $primaryKeyValue);
        }

        return $entityDto->getName();
    }

    private function generateLinkToAssociatedEntity(?string $crudController, EntityDto $entityDto, AdminContext $context): ?string
    {
        if (null === $crudController) {
            return null;
        }

        $primaryKeyValue = $entityDto->getPrimaryKeyValue();
        // when processing fields for an entity in the index page, the primary key of the
        // associated entity is null (e.g. admin_post_index and Post <-> User)
        $crudAction = null === $primaryKeyValue ? Action::INDEX : Action::DETAIL;

        if (!$this->crudPermissionChecker->isGranted($context, $crudController, $crudAction, $entityDto)) {
            return null;
        }

        return $this->adminUrlGenerator
            ->setController($crudController)
            ->setAction($crudAction)
            ->setEntityId($primaryKeyValue)
            ->unset(EA::FILTERS)
            ->unset(EA::PAGE)
            ->unset(EA::QUERY)
            ->unset(EA::SORT)
            ->generateUrl();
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

    /**
     * @param class-string $targetEntityFqcn
     * @param class-string $targetCrudControllerFqcn
     */
    private function configureCrudForm(FieldDto $field, EntityDto $entityDto, AdminContext $context, string $propertyName, string $targetEntityFqcn, string $targetCrudControllerFqcn): void
    {
        $field->setFormType(CrudFormType::class);
        $propertyAccessor = new PropertyAccessor();

        if (null === $entityDto->getInstance()) {
            $associatedEntity = null;
        } else {
            $associatedEntity = $propertyAccessor->isReadable($entityDto->getInstance(), $propertyName)
                ? $propertyAccessor->getValue($entityDto->getInstance(), $propertyName)
                : null;
        }

        if (null === $associatedEntity) {
            $targetCrudControllerAction = Action::NEW;
            $targetCrudControllerPageName = $field->getCustomOption(AssociationField::OPTION_EMBEDDED_CRUD_FORM_NEW_PAGE_NAME) ?? Crud::PAGE_NEW;
            $crudPageName = Crud::PAGE_NEW;
        } else {
            $targetCrudControllerAction = Action::EDIT;
            $targetCrudControllerPageName = $field->getCustomOption(AssociationField::OPTION_EMBEDDED_CRUD_FORM_EDIT_PAGE_NAME) ?? Crud::PAGE_EDIT;
            $crudPageName = Crud::PAGE_EDIT;
        }

        $nestedEntityDtos = [$this->createEntityDto($targetEntityFqcn, $targetCrudControllerFqcn, $targetCrudControllerAction, $targetCrudControllerPageName, $crudPageName)];
        $field->setFormTypeOption('entityDto', $nestedEntityDtos[0]);

        // the fields of nested CRUD forms (e.g. collection entries or other embedded forms) are configured
        // without the entity that they edit, so it's not possible to know here if the associated entity exists;
        // in that case, the EDIT form is configured too and CrudFormType uses it if the form receives an entity
        if (null === $entityDto->getInstance()) {
            $editPageName = $field->getCustomOption(AssociationField::OPTION_EMBEDDED_CRUD_FORM_EDIT_PAGE_NAME) ?? Crud::PAGE_EDIT;

            // when CRUD forms embed each other (e.g. a post embeds its author and the EDIT page of
            // the author lists their posts) this would never end; the repeated form shows no fields
            // for existing entities instead of showing the ones that are only meant for new entities
            $editEntityDto = isset($this->crudFormsBeingConfigured[$targetCrudControllerFqcn][$editPageName])
                ? $this->createEntityDtoWithoutFields($targetEntityFqcn)
                : $this->createEntityDto($targetEntityFqcn, $targetCrudControllerFqcn, Action::EDIT, $editPageName, Crud::PAGE_EDIT);

            $field->setFormTypeOption('editEntityDto', $editEntityDto);
            $nestedEntityDtos[] = $editEntityDto;
        }

        self::addAssetsOfNestedCrudForms($field, $entityDto, $context, ...$nestedEntityDtos);
    }

    /**
     * The embedded form edits the associated entity (or creates it, when there's none) with the
     * CRUD form of the target controller, so it must respect its entity permission as its own
     * 'edit' and 'new' pages do.
     */
    private function applyEntityPermission(FieldDto $field, AdminContext $context, string $targetCrudControllerFqcn): void
    {
        if (null === $this->entityPermissionChecker) {
            return;
        }

        // this is checked even if the target controller defines no entity permission, because the
        // voters of the application can deny the entity too, as they do in the pages of that controller
        $entityPermissionChecker = $this->entityPermissionChecker;
        $field->setCustomOption(
            CrudFormType::FIELD_OPTION_IS_ENTITY_GRANTED,
            static fn (mixed $associatedEntity): bool => $entityPermissionChecker->isEntityAccessGranted($context, $targetCrudControllerFqcn, \is_object($associatedEntity) ? $associatedEntity : null),
        );
    }

    /**
     * @param class-string $entityFqcn
     * @param class-string $crudControllerFqcn
     */
    private function createEntityDto(string $entityFqcn, string $crudControllerFqcn, string $crudControllerAction, string $crudControllerPageName, string $crudPageName): EntityDto
    {
        $entityDto = $this->entityFactory->create($entityFqcn);

        $crudController = $this->controllerFactory->getCrudControllerInstance(
            $crudControllerFqcn,
            $crudControllerAction,
            $this->requestStack->getMainRequest()
        );

        $this->crudFormsBeingConfigured[$crudControllerFqcn][$crudControllerPageName] = true;

        try {
            $fields = new FieldCollection($crudController->configureFields($crudControllerPageName));
            self::setEmbeddedCrudFormAutocompleteContext($fields, $crudControllerFqcn, $crudPageName, $crudControllerPageName);

            $this->fieldFactory->processFields($entityDto, $fields, $crudPageName);
        } finally {
            unset($this->crudFormsBeingConfigured[$crudControllerFqcn][$crudControllerPageName]);
        }

        return $entityDto;
    }

    /**
     * @param class-string $entityFqcn
     */
    private function createEntityDtoWithoutFields(string $entityFqcn): EntityDto
    {
        $entityDto = $this->entityFactory->create($entityFqcn);
        $entityDto->setFields(new FieldCollection([]));

        return $entityDto;
    }

    private function configurePreferredChoices(FieldDto $field): void
    {
        $preferredChoices = $field->getCustomOption(AssociationField::OPTION_PREFERRED_CHOICES);
        if (null !== $preferredChoices) {
            $field->setFormTypeOptionIfNotSet('preferred_choices', $preferredChoices);
        }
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
