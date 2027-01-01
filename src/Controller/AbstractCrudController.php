<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Controller;

use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\ReplacedFileBehavior;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\CrudControllerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\EntityRepositoryInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Orm\EntityUpdaterInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Router\AdminRouteGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Security\CrudPermissionCheckerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\AssetsDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\BatchActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterCrudActionEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityDeletedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityPersistedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\AfterEntityUpdatedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeCrudActionEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeEntityDeletedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeEntityPersistedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeEntityUpdatedEvent;
use EasyCorp\Bundle\EasyAdminBundle\Exception\EntityNotFoundException;
use EasyCorp\Bundle\EasyAdminBundle\Exception\EntityRemoveException;
use EasyCorp\Bundle\EasyAdminBundle\Exception\ForbiddenActionException;
use EasyCorp\Bundle\EasyAdminBundle\Exception\InsufficientEntityPermissionException;
use EasyCorp\Bundle\EasyAdminBundle\Factory\ActionFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\ControllerFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\EntityFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FieldFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FilterFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\FormFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\PaginatorFactory;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\Configurator\AssociationConfigurator;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\FileUploadType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\FiltersFormType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Model\FileUploadState;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Model\FlysystemFile;
use EasyCorp\Bundle\EasyAdminBundle\Orm\EntityRepository;
use EasyCorp\Bundle\EasyAdminBundle\Orm\EntityUpdater;
use EasyCorp\Bundle\EasyAdminBundle\Provider\AdminContextProvider;
use EasyCorp\Bundle\EasyAdminBundle\Provider\FieldProvider;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminRouteGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Security\AutocompleteContextSigner;
use EasyCorp\Bundle\EasyAdminBundle\Security\CrudPermissionChecker;
use EasyCorp\Bundle\EasyAdminBundle\Security\Permission;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PropertyAccess\PropertyPathInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 *
 * @template TEntity of object
 *
 * @implements CrudControllerInterface<TEntity>
 */
abstract class AbstractCrudController extends AbstractController implements CrudControllerInterface
{
    /**
     * The file changes made by processUploadedFiles() while the "edit" and "new" actions
     * save the entity: the files to delete after the entity is saved and the paths of the
     * new files. It's null when processUploadedFiles() runs from anywhere else, and then
     * files are deleted right away.
     *
     * @var array{deleted: list<array{callable, File|FlysystemFile}>, storedPaths: list<string>}|null
     */
    private ?array $pendingFileChanges = null;

    public function configureCrud(Crud $crud): Crud
    {
        return $crud;
    }

    public function configureAssets(Assets $assets): Assets
    {
        return $assets;
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions;
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters;
    }

    public function configureFields(string $pageName): iterable
    {
        return $this->container->get(FieldProvider::class)->getDefaultFields($pageName);
    }

    public static function getSubscribedServices(): array
    {
        return array_merge(parent::getSubscribedServices(), [
            'doctrine' => '?'.ManagerRegistry::class,
            'event_dispatcher' => '?'.EventDispatcherInterface::class,
            ActionFactory::class => '?'.ActionFactory::class,
            AdminContextProviderInterface::class => '?'.AdminContextProviderInterface::class,
            AdminRouteGeneratorInterface::class => '?'.AdminRouteGenerator::class,
            AdminUrlGeneratorInterface::class => '?'.AdminUrlGeneratorInterface::class,
            AutocompleteContextSigner::class => '?'.AutocompleteContextSigner::class,
            ControllerFactory::class => '?'.ControllerFactory::class,
            CrudPermissionChecker::class => '?'.CrudPermissionChecker::class,
            CrudPermissionCheckerInterface::class => '?'.CrudPermissionCheckerInterface::class,
            EntityFactory::class => '?'.EntityFactory::class,
            EntityRepositoryInterface::class => '?'.EntityRepositoryInterface::class,
            EntityUpdaterInterface::class => '?'.EntityUpdaterInterface::class,
            FieldProvider::class => '?'.FieldProvider::class,
            FilterFactory::class => '?'.FilterFactory::class,
            FormFactory::class => '?'.FormFactory::class,
            PaginatorFactory::class => '?'.PaginatorFactory::class,
            FieldFactory::class => '?'.FieldFactory::class,
            // the following keys are kept for BC reasons (they were replaced by the corresponding interfaces)
            AdminContextProvider::class => '?'.AdminContextProviderInterface::class,
            AdminUrlGenerator::class => '?'.AdminUrlGeneratorInterface::class,
            EntityRepository::class => '?'.EntityRepositoryInterface::class,
            EntityUpdater::class => '?'.EntityUpdaterInterface::class,
        ]);
    }

    /**
     * @param AdminContext<TEntity> $context
     */
    public function index(AdminContext $context): KeyValueStore|Response
    {
        $event = new BeforeCrudActionEvent($context);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        if (!$this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => Action::INDEX, 'entity' => null, 'entityFqcn' => $context->getEntity()->getFqcn()])) {
            throw new ForbiddenActionException($context);
        }

        $fields = new FieldCollection($this->configureFields(Crud::PAGE_INDEX));
        $filters = $this->container->get(FilterFactory::class)->create($context->getCrud()->getFiltersConfig(), $fields, $context->getEntity());
        $queryBuilder = $this->createIndexQueryBuilder($context->getSearch(), $context->getEntity(), $fields, $filters);
        $paginator = $this->container->get(PaginatorFactory::class)->create($queryBuilder);

        // this can happen after deleting some items and trying to return
        // to a 'index' page that no longer exists. Redirect to the last page instead
        if ($paginator->isOutOfRange()) {
            return $this->redirect($this->container->get(AdminUrlGeneratorInterface::class)
                ->set(EA::PAGE, $paginator->getLastPage())
                ->generateUrl());
        }

        $entities = $this->container->get(EntityFactory::class)->createCollection($context->getEntity(), $paginator->getResults());
        $this->container->get(FieldFactory::class)->processFieldsForAll($entities, $fields, Crud::PAGE_INDEX);
        $processedFields = $entities->first()?->getFields() ?? new FieldCollection([]);
        $context->getCrud()->setFieldAssets($this->getFieldAssets($processedFields));
        $actions = $this->container->get(ActionFactory::class)->processGlobalActionsAndEntityActionsForAll($entities, $context->getCrud()->getActionsConfig());

        $responseParameters = $this->configureResponseParameters(KeyValueStore::new([
            'pageName' => Crud::PAGE_INDEX,
            'templateName' => 'crud/index',
            'entities' => $entities,
            'paginator' => $paginator,
            'global_actions' => $actions->getGlobalActions(),
            'batch_actions' => $actions->getBatchActions(),
            'filters' => $filters,
        ]));

        $event = new AfterCrudActionEvent($context, $responseParameters);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        return $responseParameters;
    }

    /**
     * @param AdminContext<TEntity> $context
     */
    public function detail(AdminContext $context): KeyValueStore|Response
    {
        $event = new BeforeCrudActionEvent($context);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        if (!$this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => Action::DETAIL, 'entity' => $context->getEntity(), 'entityFqcn' => $context->getEntity()->getFqcn()])) {
            throw new ForbiddenActionException($context);
        }

        if (!$context->getEntity()->isAccessible()) {
            throw new InsufficientEntityPermissionException($context);
        }

        $this->container->get(FieldFactory::class)->processFields($context->getEntity(), new FieldCollection($this->configureFields(Crud::PAGE_DETAIL)), Crud::PAGE_DETAIL);
        $context->getCrud()->setFieldAssets($this->getFieldAssets($context->getEntity()->getFields()));
        $this->container->get(ActionFactory::class)->processEntityActions($context->getEntity(), $context->getCrud()->getActionsConfig());

        $responseParameters = $this->configureResponseParameters(KeyValueStore::new([
            'pageName' => Crud::PAGE_DETAIL,
            'templateName' => 'crud/detail',
            'entity' => $context->getEntity(),
        ]));

        $event = new AfterCrudActionEvent($context, $responseParameters);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        return $responseParameters;
    }

    /**
     * @param AdminContext<TEntity> $context
     */
    public function edit(AdminContext $context): KeyValueStore|Response
    {
        $event = new BeforeCrudActionEvent($context);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        if (!$this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => Action::EDIT, 'entity' => $context->getEntity(), 'entityFqcn' => $context->getEntity()->getFqcn()])) {
            throw new ForbiddenActionException($context);
        }

        if (!$context->getEntity()->isAccessible()) {
            throw new InsufficientEntityPermissionException($context);
        }

        $this->container->get(FieldFactory::class)->processFields($context->getEntity(), new FieldCollection($this->configureFields(Crud::PAGE_EDIT)), Crud::PAGE_EDIT);
        $context->getCrud()->setFieldAssets($this->getFieldAssets($context->getEntity()->getFields()));
        $this->container->get(ActionFactory::class)->processEntityActions($context->getEntity(), $context->getCrud()->getActionsConfig());
        /** @var TEntity $entityInstance */
        $entityInstance = $context->getEntity()->getInstance();

        if ($context->getRequest()->isXmlHttpRequest()) {
            if ('PATCH' !== $context->getRequest()->getMethod()) {
                throw new MethodNotAllowedHttpException(['PATCH']);
            }

            // the switch saves the entity, so it's only allowed to users who can save the edit form
            if (!$this->isAnySaveActionGranted($context)) {
                throw new ForbiddenActionException($context);
            }

            $fieldName = $context->getRequest()->query->get('fieldName');
            $csrfToken = $context->getRequest()->query->get('csrfToken');

            // the token ID includes the CRUD controller and the property, so the token
            // of a switch is not valid for other fields or other CRUD controllers
            if (!$this->isCsrfTokenValid(BooleanField::CSRF_TOKEN_NAME.'-'.$context->getCrud()->getControllerFqcn().'-'.$fieldName, $csrfToken)) {
                if (!$this->isCsrfTokenValid(BooleanField::CSRF_TOKEN_NAME, $csrfToken)) {
                    throw new InvalidCsrfTokenException();
                }

                @trigger_deprecation('easycorp/easyadmin-bundle', '5.10.1', 'Using the "%s" CSRF token ID in boolean switches is deprecated and it will not be valid in EasyAdmin 6.0. Use "%s-<crud-controller-fqcn>-<property-name>" instead.', BooleanField::CSRF_TOKEN_NAME, BooleanField::CSRF_TOKEN_NAME);
            }

            $newValue = 'true' === mb_strtolower($context->getRequest()->query->get('newValue'));

            try {
                $event = $this->ajaxEdit($context->getEntity(), $fieldName, $newValue);
            } catch (\Exception $e) {
                throw new BadRequestHttpException($e->getMessage());
            }

            if ($event->isPropagationStopped()) {
                return $event->getResponse();
            }

            return new Response($newValue ? '1' : '0');
        }

        $editForm = $this->createEditForm($context->getEntity(), $context->getCrud()->getEditFormOptions(), $context);
        $this->handleFormRequest($editForm, $context->getRequest());
        if ($editForm->isSubmitted() && $editForm->isValid()) {
            $this->pendingFileChanges = ['deleted' => [], 'storedPaths' => []];
            try {
                $this->processUploadedFiles($editForm);

                $event = new BeforeEntityUpdatedEvent($entityInstance);
                $this->container->get('event_dispatcher')->dispatch($event);
                $entityInstance = $event->getEntityInstance();

                $this->updateEntity($this->container->get('doctrine')->getManagerForClass($context->getEntity()->getFqcn()), $entityInstance);
            } catch (\Throwable $exception) {
                // the entity was not saved, so it still refers to the files that the form removed
                $this->pendingFileChanges = null;

                throw $exception;
            }
            $this->deleteFilesAfterSave();

            $event = new AfterEntityUpdatedEvent($entityInstance);
            $this->container->get('event_dispatcher')->dispatch($event);
            if ($event->isPropagationStopped()) {
                return $event->getResponse();
            }

            return $this->getRedirectResponseAfterSave($context, Action::EDIT);
        }

        $responseParameters = $this->configureResponseParameters(KeyValueStore::new([
            'pageName' => Crud::PAGE_EDIT,
            'templateName' => 'crud/edit',
            'edit_form' => $editForm,
            'entity' => $context->getEntity(),
        ]));

        $event = new AfterCrudActionEvent($context, $responseParameters);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        return $responseParameters;
    }

    /**
     * @param AdminContext<TEntity> $context
     */
    public function new(AdminContext $context): KeyValueStore|Response
    {
        $event = new BeforeCrudActionEvent($context);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        if (!$this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => Action::NEW, 'entity' => null, 'entityFqcn' => $context->getEntity()->getFqcn()])) {
            throw new ForbiddenActionException($context);
        }

        if (!$context->getEntity()->isAccessible()) {
            throw new InsufficientEntityPermissionException($context);
        }

        /** @var class-string<TEntity> $entityFqcn */
        $entityFqcn = $context->getEntity()->getFqcn();
        $context->getEntity()->setInstance($this->createEntity($entityFqcn));
        $this->container->get(FieldFactory::class)->processFields($context->getEntity(), new FieldCollection($this->configureFields(Crud::PAGE_NEW)), Crud::PAGE_NEW);
        $context->getCrud()->setFieldAssets($this->getFieldAssets($context->getEntity()->getFields()));
        $this->container->get(ActionFactory::class)->processEntityActions($context->getEntity(), $context->getCrud()->getActionsConfig());

        $newForm = $this->createNewForm($context->getEntity(), $context->getCrud()->getNewFormOptions(), $context);
        $this->handleFormRequest($newForm, $context->getRequest());

        /** @var TEntity|null $entityInstance */
        $entityInstance = $newForm->getData();
        $context->getEntity()->setInstance($entityInstance);

        if ($newForm->isSubmitted() && $newForm->isValid()) {
            if (null === $entityInstance) {
                throw new \LogicException(sprintf('The "new" form of the "%s" entity has no data after submitting it. When "%s::createEntity()" returns null, define the "empty_data" option of the form (e.g. with "Crud::setFormOptions()") to create the entity using the submitted values.', $entityFqcn, static::class));
            }

            $this->pendingFileChanges = ['deleted' => [], 'storedPaths' => []];
            try {
                $this->processUploadedFiles($newForm);

                $event = new BeforeEntityPersistedEvent($entityInstance);
                $this->container->get('event_dispatcher')->dispatch($event);
                $entityInstance = $event->getEntityInstance();

                $this->persistEntity($this->container->get('doctrine')->getManagerForClass($context->getEntity()->getFqcn()), $entityInstance);
            } catch (\Throwable $exception) {
                // the entity was not saved, so it still refers to the files that the form removed
                $this->pendingFileChanges = null;

                throw $exception;
            }
            $this->deleteFilesAfterSave();

            $event = new AfterEntityPersistedEvent($entityInstance);
            $this->container->get('event_dispatcher')->dispatch($event);
            $context->getEntity()->setInstance($entityInstance);
            if ($event->isPropagationStopped()) {
                return $event->getResponse();
            }

            return $this->getRedirectResponseAfterSave($context, Action::NEW);
        }

        $responseParameters = $this->configureResponseParameters(KeyValueStore::new([
            'pageName' => Crud::PAGE_NEW,
            'templateName' => 'crud/new',
            'entity' => $context->getEntity(),
            'new_form' => $newForm,
        ]));

        $event = new AfterCrudActionEvent($context, $responseParameters);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        return $responseParameters;
    }

    /**
     * @param AdminContext<TEntity> $context
     */
    public function delete(AdminContext $context): KeyValueStore|Response
    {
        $event = new BeforeCrudActionEvent($context);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        if (!$this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => Action::DELETE, 'entity' => $context->getEntity(), 'entityFqcn' => $context->getEntity()->getFqcn()])) {
            throw new ForbiddenActionException($context);
        }

        if (!$context->getEntity()->isAccessible()) {
            throw new InsufficientEntityPermissionException($context);
        }

        $csrfToken = $context->getRequest()->request->has('token')
            ? (string) $context->getRequest()->request->get('token')
            : null;
        // the token ID includes the CRUD controller, so the token printed
        // by a CRUD controller is not valid for other CRUD controllers
        if (!$this->isCsrfTokenValid('ea-delete-'.$context->getCrud()->getControllerFqcn(), $csrfToken)) {
            if (!$this->isCsrfTokenValid('ea-delete', $csrfToken)) {
                return $this->redirectToRoute($context->getDashboardRouteName());
            }

            @trigger_deprecation('easycorp/easyadmin-bundle', '5.10.1', 'Using the "ea-delete" CSRF token ID in the delete action is deprecated and it will not be valid in EasyAdmin 6.0. Use "ea-delete-<crud-controller-fqcn>" instead.');
        }

        /** @var TEntity $entityInstance */
        $entityInstance = $context->getEntity()->getInstance();

        $event = new BeforeEntityDeletedEvent($entityInstance);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }
        $entityInstance = $event->getEntityInstance();

        try {
            $this->deleteEntity($this->container->get('doctrine')->getManagerForClass($context->getEntity()->getFqcn()), $entityInstance);
        } catch (ForeignKeyConstraintViolationException $e) {
            throw new EntityRemoveException(['entity_name' => $context->getEntity()->getName(), 'message' => $e->getMessage()], $e);
        }

        $event = new AfterEntityDeletedEvent($entityInstance);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        $responseParameters = $this->configureResponseParameters(KeyValueStore::new([
            'entity' => $context->getEntity(),
        ]));

        $event = new AfterCrudActionEvent($context, $responseParameters);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        return $this->redirect($this->container->get(AdminUrlGeneratorInterface::class)->setController($context->getCrud()->getControllerFqcn())->setAction(Action::INDEX)->unset(EA::ENTITY_ID)->generateUrl());
    }

    /**
     * @param AdminContext<TEntity>   $context
     * @param BatchActionDto<TEntity> $batchActionDto
     */
    public function batchDelete(AdminContext $context, BatchActionDto $batchActionDto): Response
    {
        $event = new BeforeCrudActionEvent($context);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        if (!$this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => Action::BATCH_DELETE, 'entity' => null, 'entityFqcn' => $context->getEntity()->getFqcn()])) {
            throw new ForbiddenActionException($context);
        }

        if (!$this->isCsrfTokenValid('ea-batch-action-'.Action::BATCH_DELETE.'-'.$batchActionDto->getEntityFqcn(), $batchActionDto->getCsrfToken())) {
            return $this->redirectToRoute($context->getDashboardRouteName());
        }

        // the entity FQCN in the batch action DTO comes from the POST body and is
        // attacker-controlled. The FQCN in the admin context comes from the URL-routed
        // CRUD controller. If they disagree, an admin with batch-delete rights on one
        // CRUD could delete rows of any other Doctrine entity. Reject the mismatch.
        if ($batchActionDto->getEntityFqcn() !== $context->getEntity()->getFqcn()) {
            throw new BadRequestHttpException();
        }

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $this->container->get('doctrine')->getManagerForClass($batchActionDto->getEntityFqcn());
        $repository = $entityManager->getRepository($batchActionDto->getEntityFqcn());

        // the submitted IDs are user input, so every entity is authorized before deleting any of
        // them; otherwise a batch mixing allowed and forbidden entities would be deleted partially
        $authorizedEntityIds = [];
        foreach ($batchActionDto->getEntityIds() as $entityId) {
            $entityInstance = $repository->find($entityId);
            if (null === $entityInstance) {
                continue;
            }

            $entityDto = $context->getEntity()->newWithInstance($entityInstance);
            if (!$this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => Action::DELETE, 'entity' => $entityDto, 'entityFqcn' => $context->getEntity()->getFqcn()])) {
                throw new ForbiddenActionException($context);
            }

            // newWithInstance() doesn't evaluate the entity permission, so it must be checked here
            if (!$this->isGranted(Permission::EA_ACCESS_ENTITY, $entityDto)) {
                throw new InsufficientEntityPermissionException($context);
            }

            $authorizedEntityIds[] = $entityId;
        }

        // the authorized entities stay managed until they are deleted, which makes each flush()
        // of deleteEntity() slower as the batch grows; detaching them is not an option because
        // other managed objects (e.g. collections loaded by listeners or voters) may reference them
        foreach ($authorizedEntityIds as $entityId) {
            $entityInstance = $repository->find($entityId);
            if (null === $entityInstance) {
                continue;
            }

            $entityDto = $context->getEntity()->newWithInstance($entityInstance);
            $event = new BeforeEntityDeletedEvent($entityInstance);
            $this->container->get('event_dispatcher')->dispatch($event);
            if ($event->isPropagationStopped()) {
                return $event->getResponse();
            }
            $entityInstance = $event->getEntityInstance();

            try {
                $this->deleteEntity($entityManager, $entityInstance);
            } catch (ForeignKeyConstraintViolationException $e) {
                throw new EntityRemoveException(['entity_name' => (string) $entityDto, 'message' => $e->getMessage()], $e);
            }

            $event = new AfterEntityDeletedEvent($entityInstance);
            $this->container->get('event_dispatcher')->dispatch($event);
            if ($event->isPropagationStopped()) {
                return $event->getResponse();
            }
        }

        $responseParameters = $this->configureResponseParameters(KeyValueStore::new([
            'entity' => $context->getEntity(),
            'batchActionDto' => $batchActionDto,
        ]));

        $event = new AfterCrudActionEvent($context, $responseParameters);
        $this->container->get('event_dispatcher')->dispatch($event);
        if ($event->isPropagationStopped()) {
            return $event->getResponse();
        }

        $redirectUrl = $this->container->get(AdminUrlGeneratorInterface::class)
            // reset the page number to avoid confusing elements after the page reload
            // (we're deleting items, so the original listing pages will change)
            ->unset(EA::PAGE)
            ->setController($context->getCrud()->getControllerFqcn())
            ->setAction(Action::INDEX)
            ->generateUrl();

        return $this->redirect($redirectUrl);
    }

    /**
     * @param AdminContext<TEntity> $context
     */
    public function autocomplete(AdminContext $context): JsonResponse
    {
        // not a typo; we intentionally reuse the INDEX action for permission checks in autocomplete
        if (!$this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => Action::INDEX, 'entity' => null, 'entityFqcn' => $context->getEntity()->getFqcn()])) {
            throw new ForbiddenActionException($context);
        }

        // the index fields are needed so that the search skips the properties that the user can't see
        $queryBuilder = $this->createIndexQueryBuilder($context->getSearch(), $context->getEntity(), new FieldCollection($this->configureFields(Crud::PAGE_INDEX)), new FilterCollection());

        $autocompleteContext = $context->getRequest()->query->all(AssociationField::PARAM_AUTOCOMPLETE_CONTEXT);

        if (!isset($autocompleteContext['originatingPage'], $autocompleteContext['propertyName'])) {
            throw new \RuntimeException('Invalid autocomplete context: missing required parameters "originatingPage" or "propertyName".');
        }

        $crudControllerFqcn = $autocompleteContext[EA::CRUD_CONTROLLER_FQCN] ?? $context->getRequest()->attributes->get(EA::CRUD_CONTROLLER_FQCN) ?? $context->getRequest()->query->get(EA::CRUD_CONTROLLER_FQCN);
        if (!\is_string($crudControllerFqcn)) {
            throw new NotFoundHttpException('Invalid autocomplete context: the CRUD controller must be a class name.');
        }

        $controller = $this->container->get(ControllerFactory::class)->getCrudControllerInstance($crudControllerFqcn, Action::INDEX, $context->getRequest());
        if (null === $controller) {
            throw new NotFoundHttpException(sprintf('The "%s" class is not a CRUD controller.', $crudControllerFqcn));
        }

        $originatingPage = $autocompleteContext['originatingPage'];
        $propertyName = $autocompleteContext['propertyName'];
        $crudControllerPageName = $autocompleteContext[AssociationConfigurator::AUTOCOMPLETE_CONTEXT_PAGE_NAME] ?? $originatingPage;
        $originatingEntityId = $autocompleteContext[EA::ENTITY_ID] ?? null;
        $signature = $autocompleteContext[AssociationConfigurator::AUTOCOMPLETE_CONTEXT_SIGNATURE] ?? '';
        if (!\is_string($originatingPage) || !\is_string($propertyName) || !\is_string($crudControllerPageName) || !\is_string($signature) || (null !== $originatingEntityId && !\is_string($originatingEntityId))) {
            throw new BadRequestHttpException('Invalid autocomplete context: its values must be strings.');
        }

        // custom page names of embedded CRUD forms have no permission to check, so a page name
        // other than the checked one is only accepted when EasyAdmin signed it
        if ($crudControllerPageName !== $originatingPage
            && !$this->container->get(AutocompleteContextSigner::class)->isValid($signature, $crudControllerFqcn, $propertyName, $originatingPage, $crudControllerPageName)) {
            throw new ForbiddenActionException($context);
        }

        // the autocomplete context comes from the query string, so the options of the field that it
        // names are only applied if the user can access the page that displays that field
        if (!$this->isAutocompleteContextGranted($context, $controller::class, $originatingPage, $originatingEntityId)) {
            throw new ForbiddenActionException($context);
        }

        $fields = new FieldCollection($controller->configureFields($crudControllerPageName));
        $fieldsOfDeniedLayoutContainers = FieldFactory::getFieldsOfDeniedLayoutContainers($fields, $this->container->get('security.authorization_checker'));

        // find the first field with matching property that is displayed on the originating page;
        // this ensures we get the correct field when a controller defines more than one field for the
        // same property, each of them displayed only on certain pages (via hideOnIndex(), onlyOnForms(), etc.)
        /** @var FieldDto|null $field */
        $field = null;
        foreach ($fields as $fieldDto) {
            if ($propertyName === $fieldDto->getProperty() && $fieldDto->isDisplayedOn($originatingPage)
                && !isset($fieldsOfDeniedLayoutContainers[$fieldDto->getUniqueId()]) && $this->isGranted(Permission::EA_VIEW_FIELD, $fieldDto)) {
                $field = $fieldDto;
                break;
            }
        }

        /** @var \Closure|null $queryBuilderCallable */
        $queryBuilderCallable = $field?->getCustomOption(AssociationField::OPTION_QUERY_BUILDER_CALLABLE);

        if (null !== $queryBuilderCallable) {
            $queryBuilder = $queryBuilderCallable($queryBuilder) ?? $queryBuilder;

            // the callable can return a new query builder (e.g. created by a repository), but the
            // permission checked above only allows listing the entity of this CRUD controller
            foreach ($queryBuilder->getRootEntities() as $rootEntityFqcn) {
                if (!is_a($rootEntityFqcn, $context->getEntity()->getFqcn(), true)) {
                    throw new ForbiddenActionException($context);
                }
            }
        }

        $callback = $field?->getCustomOption(AssociationField::OPTION_AUTOCOMPLETE_CALLBACK)
            ?? $context->getCrud()?->getAutocompleteCallback();

        $template = $field?->getCustomOption(AssociationField::OPTION_AUTOCOMPLETE_TEMPLATE)
            ?? $context->getCrud()?->getAutocompleteTemplate();

        // at field-level, the option is OPTION_ESCAPE_HTML_CONTENTS, which is "render as HTML" inverted
        $fieldEscapeHtml = $field?->getCustomOption(AssociationField::OPTION_ESCAPE_HTML_CONTENTS);
        $renderAsHtml = (null !== $fieldEscapeHtml && false === $fieldEscapeHtml)
            || (null === $fieldEscapeHtml && $context->getCrud()?->getAutocompleteRenderAsHtml());

        $groupBy = $field?->getFormTypeOption('group_by');
        if (!\is_string($groupBy) && !\is_callable($groupBy) && !$groupBy instanceof PropertyPathInterface) {
            $groupBy = null;
        }

        $paginator = $this->container->get(PaginatorFactory::class)->create($queryBuilder);

        return JsonResponse::fromJsonString($paginator->getResultsAsJson($callback, $template, $renderAsHtml, $groupBy));
    }

    /**
     * @param EntityDto<TEntity> $entityDto
     */
    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        return $this->container->get(EntityRepositoryInterface::class)->createQueryBuilder($searchDto, $entityDto, $fields, $filters);
    }

    /**
     * @param AdminContext<TEntity> $context
     */
    public function renderFilters(AdminContext $context): KeyValueStore
    {
        // not a typo; the filter form is a sub-component of the INDEX page,
        // so we reuse the INDEX action for permission checks here
        if (!$this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => Action::INDEX, 'entity' => null, 'entityFqcn' => $context->getEntity()->getFqcn()])) {
            throw new ForbiddenActionException($context);
        }

        $fields = new FieldCollection($this->configureFields(Crud::PAGE_INDEX));
        $this->container->get(FieldFactory::class)->processFields($context->getEntity(), $fields, Crud::PAGE_INDEX);
        $filters = $this->container->get(FilterFactory::class)->create($context->getCrud()->getFiltersConfig(), $context->getEntity()->getFields(), $context->getEntity());

        /** @var FormInterface<mixed>&FiltersFormType $filtersForm */
        $filtersForm = $this->container->get(FormFactory::class)->createFiltersForm($filters, $context->getRequest());
        $formActionParts = parse_url($filtersForm->getConfig()->getAction());
        $queryString = $formActionParts[EA::QUERY] ?? '';
        parse_str($queryString, $queryStringAsArray);
        unset($queryStringAsArray[EA::FILTERS], $queryStringAsArray[EA::PAGE]);

        $responseParameters = KeyValueStore::new([
            'templateName' => 'crud/filters',
            'filters_form' => $filtersForm,
            'form_action_query_string_as_array' => $queryStringAsArray,
        ]);

        return $this->configureResponseParameters($responseParameters);
    }

    /**
     * @param class-string<TEntity> $entityFqcn
     *
     * @return ?TEntity
     */
    public function createEntity(string $entityFqcn): ?object
    {
        return new $entityFqcn();
    }

    /**
     * @param TEntity $entityInstance
     */
    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $entityManager->persist($entityInstance);
        $entityManager->flush();
    }

    /**
     * @param TEntity $entityInstance
     */
    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $entityManager->persist($entityInstance);
        $entityManager->flush();
    }

    /**
     * @param TEntity $entityInstance
     */
    public function deleteEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $entityManager->remove($entityInstance);
        $entityManager->flush();
    }

    /**
     * @param EntityDto<TEntity>    $entityDto
     * @param AdminContext<TEntity> $context
     *
     * @return FormInterface<mixed>
     */
    public function createEditForm(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormInterface
    {
        return $this->createEditFormBuilder($entityDto, $formOptions, $context)->getForm();
    }

    /**
     * @param EntityDto<TEntity>    $entityDto
     * @param AdminContext<TEntity> $context
     *
     * @return FormBuilderInterface<mixed>
     */
    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->container->get(FormFactory::class)->createEditFormBuilder($entityDto, $formOptions, $context);
    }

    /**
     * @param EntityDto<TEntity>    $entityDto
     * @param AdminContext<TEntity> $context
     *
     * @return FormInterface<mixed>
     */
    public function createNewForm(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormInterface
    {
        return $this->createNewFormBuilder($entityDto, $formOptions, $context)->getForm();
    }

    /**
     * @param EntityDto<TEntity>    $entityDto
     * @param AdminContext<TEntity> $context
     *
     * @return FormBuilderInterface<mixed>
     */
    public function createNewFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->container->get(FormFactory::class)->createNewFormBuilder($entityDto, $formOptions, $context);
    }

    /**
     * Used to add/modify/remove parameters before passing them to the Twig template.
     */
    public function configureResponseParameters(KeyValueStore $responseParameters): KeyValueStore
    {
        return $responseParameters;
    }

    /**
     * @return AdminContext<TEntity>|null
     */
    protected function getContext(): ?AdminContext
    {
        return $this->container->get(AdminContextProviderInterface::class)->getContext();
    }

    /**
     * @param EntityDto<TEntity> $entityDto
     */
    protected function ajaxEdit(EntityDto $entityDto, ?string $propertyName, bool $newValue): AfterCrudActionEvent
    {
        $field = $entityDto->getFields()->getByProperty($propertyName);
        if (null === $field || BooleanField::class !== $field->getFieldFqcn() || true === $field->getFormTypeOption('disabled') || $this->isDisabledInEditForm($entityDto, $field)) {
            throw new AccessDeniedException(sprintf('The field "%s" does not exist, it\'s not a boolean field or it\'s configured as disabled, so it can\'t be modified.', $propertyName));
        }

        $this->container->get(EntityUpdaterInterface::class)->updateProperty($entityDto, $propertyName, $newValue);

        /** @var TEntity $entityInstance */
        $entityInstance = $entityDto->getInstance();
        $event = new BeforeEntityUpdatedEvent($entityInstance);
        $this->container->get('event_dispatcher')->dispatch($event);
        $entityInstance = $event->getEntityInstance();

        $this->updateEntity($this->container->get('doctrine')->getManagerForClass($entityDto->getFqcn()), $entityInstance);

        $this->container->get('event_dispatcher')->dispatch(new AfterEntityUpdatedEvent($entityInstance));

        $entityDto->setInstance($entityInstance);

        $parameters = KeyValueStore::new([
            'action' => Action::EDIT,
            'entity' => $entityDto,
        ]);

        $event = new AfterCrudActionEvent($this->getContext(), $parameters);
        $this->container->get('event_dispatcher')->dispatch($event);

        return $event;
    }

    /**
     * @param FormInterface<mixed> $form
     */
    protected function processUploadedFiles(FormInterface $form): void
    {
        /** @var FormInterface<mixed> $child */
        foreach ($form as $child) {
            $config = $child->getConfig();

            if (!$config->getType()->getInnerType() instanceof FileUploadType) {
                if ($config->getCompound()) {
                    $this->processUploadedFiles($child);
                }

                continue;
            }

            /** @var FileUploadState $state */
            $state = $config->getAttribute('state');

            if (!$state->isModified()) {
                continue;
            }

            $uploadDelete = $config->getOption('upload_delete');
            $replacedFileBehavior = $config->getOption('replaced_file_behavior');

            foreach ($state->getRemovedFiles() as $file) {
                $this->deleteFile($uploadDelete, $file);
            }
            $state->setCurrentFiles($state->getRemainingFiles());

            if ($state->hasCurrentFiles() && ($state->isDelete() || (!$state->isAddAllowed() && $state->hasUploadedFiles()))) {
                if ($state->isDelete() || ReplacedFileBehavior::DELETE === $replacedFileBehavior) {
                    foreach ($state->getCurrentFiles() as $file) {
                        // the files that were not found are NULL
                        if (null !== $file) {
                            $this->deleteFile($uploadDelete, $file);
                        }
                    }
                }
                $state->setCurrentFiles([]);
            }

            $filePaths = (array) $child->getData();
            $uploadDir = $config->getOption('upload_dir');
            $uploadNew = $config->getOption('upload_new');

            // the form data is already relative to the upload dir and was checked to stay inside
            // it, so it must be passed as is (removing the upload dir from it again could turn
            // a safe path into one that leaves the upload dir)
            foreach ($state->getUploadedFiles() as $index => $file) {
                $uploadNew($file, $uploadDir, $filePaths[$index]);

                if (null !== $this->pendingFileChanges) {
                    $this->pendingFileChanges['storedPaths'][] = $uploadDir.$filePaths[$index];
                }
            }
        }
    }

    /**
     * @param AdminContext<TEntity> $context
     */
    protected function getRedirectResponseAfterSave(AdminContext $context, string $action): RedirectResponse
    {
        // forms submitted without clicking any of their buttons (e.g. with form.submit()
        // in JavaScript) don't include the button name; consider them as the main button
        $submitButtonName = $context->getRequest()->request->all()['ea']['newForm']['btn'] ?? Action::SAVE_AND_RETURN;

        $url = match ($submitButtonName) {
            Action::SAVE_AND_CONTINUE => $this->container->get(AdminUrlGeneratorInterface::class)
                ->setAction(Action::EDIT)
                ->setEntityId($context->getEntity()->getPrimaryKeyValue())
                ->generateUrl(),
            Action::SAVE_AND_RETURN => $this->getSaveAndReturnUrl($context),
            Action::SAVE_AND_ADD_ANOTHER => $this->container->get(AdminUrlGeneratorInterface::class)->setAction(Action::NEW)->generateUrl(),
            default => $this->generateUrl($context->getDashboardRouteName()),
        };

        return $this->redirect($url);
    }

    protected function getFieldAssets(FieldCollection $fieldDtos): AssetsDto
    {
        $fieldAssetsDto = new AssetsDto();
        $currentPageName = $this->getContext()?->getCrud()?->getCurrentPage();
        foreach ($fieldDtos as $fieldDto) {
            $fieldAssetsDto = $fieldAssetsDto->mergeWith($fieldDto->getAssets()->loadedOn($currentPageName));
        }

        return $fieldAssetsDto;
    }

    /**
     * Returns to the index page or, when users can't access it (e.g. they can edit their own
     * profile but not list all users), to the first page of the saved entity they can access.
     *
     * @param AdminContext<TEntity> $context
     */
    private function getSaveAndReturnUrl(AdminContext $context): string
    {
        $entityDto = $context->getEntity();
        $adminUrlGenerator = $this->container->get(AdminUrlGeneratorInterface::class);

        if ($this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => Action::INDEX, 'entity' => null, 'entityFqcn' => $entityDto->getFqcn()])) {
            return $adminUrlGenerator->setAction(Action::INDEX)->generateUrl();
        }

        foreach ([Action::DETAIL, Action::EDIT] as $actionName) {
            if ($this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => $actionName, 'entity' => $entityDto, 'entityFqcn' => $entityDto->getFqcn()])) {
                return $adminUrlGenerator->setAction($actionName)->setEntityId($entityDto->getPrimaryKeyValue())->generateUrl();
            }
        }

        return $this->generateUrl($context->getDashboardRouteName());
    }

    /**
     * Save actions don't have their own URL (the entity is saved by the action that renders their buttons),
     * so the permissions and the disabled state of the ones added to the edit page are checked here.
     * When the page has none of them (e.g. they were replaced by custom actions) nothing is checked.
     *
     * @param AdminContext<TEntity> $context
     */
    private function isAnySaveActionGranted(AdminContext $context): bool
    {
        $saveActionNames = $context->getCrud()->getActionsConfig()->getSaveActionNames(Crud::PAGE_EDIT);
        foreach ($saveActionNames as $actionName) {
            if ($this->isGranted(Permission::EA_EXECUTE_ACTION, ['action' => $actionName, 'entity' => $context->getEntity(), 'entityFqcn' => $context->getEntity()->getFqcn()])) {
                return true;
            }
        }

        return [] === $saveActionNames;
    }

    /**
     * The switch doesn't submit the edit form, but it can't change what that form ignores:
     * in Symfony a field is also disabled when its form is (e.g. with Crud::setFormOptions()
     * or in an overridden createEditFormBuilder()) and only the built form knows that.
     * The same is true for the fields that the built form doesn't contain (e.g. removed in an
     * overridden createEditFormBuilder() or in a form event listener) or doesn't map.
     *
     * @param EntityDto<TEntity> $entityDto
     */
    private function isDisabledInEditForm(EntityDto $entityDto, FieldDto $field): bool
    {
        $context = $this->getContext();
        $editForm = $this->createEditForm($entityDto, $context->getCrud()->getEditFormOptions(), $context);

        /** @var FormInterface<mixed> $formField */
        foreach ($editForm as $formField) {
            // compare properties instead of objects because, when a property is configured more than once, the form keeps the last field;
            // forms built without the EasyAdmin form type have no 'ea_field' attribute
            $formFieldProperty = $formField->getConfig()->getAttribute('ea_field')?->getProperty() ?? (string) $formField->getPropertyPath();
            if ($field->getProperty() === $formFieldProperty) {
                return $formField->isDisabled() || !$formField->getConfig()->getMapped();
            }
        }

        return true;
    }

    /**
     * @param FormInterface<mixed> $form
     */
    private function handleFormRequest(FormInterface $form, Request $request): void
    {
        // Symfony marks disabled forms as submitted and valid without checking the CSRF token
        // or the constraints, and ignores their data, so there's nothing to save
        if ($form->isDisabled()) {
            return;
        }

        $form->handleRequest($request);

        // browsers don't send disabled fields nor unchecked checkboxes, so a form without a CSRF token
        // and only those fields posts nothing under its name and Symfony doesn't consider it submitted;
        // the button that saves the form is outside of it, so use it to detect the submission (see #7819)
        if ($form->isSubmitted() || $request->getMethod() !== $form->getConfig()->getMethod()) {
            return;
        }

        if (null === ($request->request->all()['ea']['newForm']['btn'] ?? null)) {
            return;
        }

        $form->submit([], 'PATCH' !== $request->getMethod());
    }

    /**
     * @param AdminContext<TEntity> $context
     */
    private function isAutocompleteContextGranted(AdminContext $context, string $crudControllerFqcn, string $pageName, ?string $entityId): bool
    {
        if ($crudControllerFqcn !== $context->getCrud()?->getControllerFqcn()
            && null === $this->container->get(AdminRouteGeneratorInterface::class)->findRouteName($context->getDashboardControllerFqcn(), $crudControllerFqcn, $pageName)) {
            return false;
        }

        // the permission of some pages depends on the entity (e.g. a voter that decides who can edit each entity);
        // like the page itself, 'new' ignores any entity id
        $entityDto = null;
        if (null !== $entityId && Crud::PAGE_NEW !== $pageName) {
            $entityFqcn = $context->getAdminControllers()->findEntityByCrudController($crudControllerFqcn);
            if (null === $entityFqcn) {
                return false;
            }

            try {
                $entityDto = $this->container->get(EntityFactory::class)->create($entityFqcn, $entityId);
            } catch (EntityNotFoundException) {
                return false;
            }

            // the entities denied by a voter of Permission::EA_ACCESS_ENTITY have no instance, so
            // the checks below would be done as if the page had no entity
            if (!$entityDto->isAccessible()) {
                return false;
            }
        }

        // these pages check the entity permission even without an entity (with a NULL subject), as
        // CrudPermissionCheckerInterface::isGranted() only checks it when an entity is given
        if (\in_array($pageName, [Crud::PAGE_DETAIL, Crud::PAGE_EDIT, Crud::PAGE_NEW], true)
            && !$this->container->get(CrudPermissionChecker::class)->isEntityAccessGranted($context, $crudControllerFqcn, $entityDto?->getInstance())) {
            return false;
        }

        return $this->container->get(CrudPermissionCheckerInterface::class)->isGranted($context, $crudControllerFqcn, $pageName, $entityDto);
    }

    /**
     * In the "edit" and "new" actions, the files removed or replaced in the form are
     * deleted only after the entity is saved, so they still exist if saving it fails.
     */
    private function deleteFile(callable $uploadDelete, File|FlysystemFile $file): void
    {
        if (null === $this->pendingFileChanges) {
            $uploadDelete($file);

            return;
        }

        $this->pendingFileChanges['deleted'][] = [$uploadDelete, $file];
    }

    private function deleteFilesAfterSave(): void
    {
        $fileChanges = $this->pendingFileChanges;
        $this->pendingFileChanges = null;

        foreach ($fileChanges['deleted'] ?? [] as [$uploadDelete, $file]) {
            // a new file stored at the same path (e.g. with ReplacedFileBehavior::KEEP) replaced
            // this file, so deleting it would delete the new file
            if (!\in_array($file->getPathname(), $fileChanges['storedPaths'] ?? [], true)) {
                $uploadDelete($file);
            }
        }
    }
}
