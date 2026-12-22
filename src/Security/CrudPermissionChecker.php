<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Security;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Context\AdminContextInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Security\CrudPermissionCheckerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\CrudDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Factory\AdminContextFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\ControllerFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Service\ResetInterface;

final class CrudPermissionChecker implements CrudPermissionCheckerInterface, ResetInterface
{
    /**
     * @var array<string, array{CrudDto, EntityDto<object>}>
     */
    private array $targetCache = [];

    public function __construct(
        private readonly ControllerFactory $controllerFactory,
        private readonly AdminContextFactory $adminContextFactory,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
    ) {
    }

    public function isGranted(AdminContextInterface $context, string $crudControllerFqcn, string $action, ?EntityDto $entityDto = null): bool
    {
        $targetCrud = $this->getTargetCrudDto($context, $crudControllerFqcn, $action);

        $entityPermission = $targetCrud->getEntityPermission();
        $entityInstance = $entityDto?->getInstance();
        if (null !== $entityPermission && null !== $entityInstance
            && !$this->authorizationChecker->isGranted($entityPermission, $entityInstance)) {
            return false;
        }

        return $this->authorizationChecker->isGranted(
            Permission::EA_EXECUTE_ACTION,
            ['crud' => $targetCrud, 'action' => $action, 'entity' => $entityDto],
        );
    }

    /**
     * Checks if the current user can access an entity with the given CRUD controller as its own
     * pages do: with the entity instance in the 'edit' and 'detail' pages and without it in the
     * 'new' page. Those pages vote on Permission::EA_ACCESS_ENTITY, which checks the entity
     * permission (Crud::setEntityPermission()) and is also decided by the voters of the
     * application; voting on the entity permission directly would skip those voters.
     *
     * @internal
     *
     * @param AdminContextInterface<object> $context
     *
     * @throws \InvalidArgumentException if $crudControllerFqcn is not a CRUD controller
     * @throws \LogicException           if the dashboard controller of $context cannot be resolved
     */
    public function isEntityAccessGranted(AdminContextInterface $context, string $crudControllerFqcn, ?object $entityInstance): bool
    {
        $targetEntityDto = $this->getTarget($context, $crudControllerFqcn, Action::EDIT)[1];

        // newWithInstance() is not used because it rejects the instances of other classes, and nested
        // forms can use the CRUD controller of another class of the same inheritance hierarchy;
        // voters must check the instance of the DTO, not its FQCN
        $entityDto = new EntityDto($targetEntityDto->getFqcn(), $targetEntityDto->getClassMetadata(), $targetEntityDto->getPermission(), $entityInstance);

        return $this->authorizationChecker->isGranted(Permission::EA_ACCESS_ENTITY, $entityDto);
    }

    public function reset(): void
    {
        $this->targetCache = [];
    }

    /**
     * The CrudDto is cached because building the target AdminContext once per row
     * (e.g. AssociationField links on an index page) is too expensive.
     *
     * @param AdminContextInterface<object> $context
     */
    private function getTargetCrudDto(AdminContextInterface $context, string $crudControllerFqcn, string $crudAction): CrudDto
    {
        return $this->getTarget($context, $crudControllerFqcn, $crudAction)[0];
    }

    /**
     * @param AdminContextInterface<object> $context
     *
     * @return array{CrudDto, EntityDto<object>} the CrudDto of the target controller and its EntityDto, which
     *                                           has the entity permission of that controller and no instance
     */
    private function getTarget(AdminContextInterface $context, string $crudControllerFqcn, string $crudAction): array
    {
        $dashboardControllerFqcn = $context->getDashboardControllerFqcn();
        $key = $dashboardControllerFqcn.'::'.$crudControllerFqcn.'::'.$crudAction;
        if (isset($this->targetCache[$key])) {
            return $this->targetCache[$key];
        }

        // a fresh Request on purpose: the EA attributes of the current one (entity id, filters, sort)
        // would otherwise leak into the target controller's context
        $request = new Request();
        $request->setLocale($context->getRequest()->getLocale());

        try {
            $dashboardController = $this->controllerFactory->getDashboardControllerInstance($dashboardControllerFqcn, $request);
        } catch (NotFoundHttpException $e) {
            throw new \LogicException(sprintf('The "%s" dashboard controller of the given admin context cannot be resolved.', $dashboardControllerFqcn), previous: $e);
        }

        if (null === $dashboardController) {
            throw new \LogicException(sprintf('The "%s" dashboard controller of the given admin context cannot be resolved.', $dashboardControllerFqcn));
        }

        // resolved through the 'index' method because custom action names don't always match a method name
        try {
            $crudController = $this->controllerFactory->getCrudControllerInstance($crudControllerFqcn, Action::INDEX, $request);
        } catch (NotFoundHttpException $e) {
            throw new \InvalidArgumentException(sprintf('The "%s" class is not a CRUD controller or it doesn\'t exist.', $crudControllerFqcn), previous: $e);
        }

        if (null === $crudController) {
            throw new \InvalidArgumentException(sprintf('The "%s" class is not a CRUD controller or it doesn\'t exist.', $crudControllerFqcn));
        }

        $targetContext = $this->adminContextFactory->create(
            $request,
            $dashboardController,
            $crudController,
            $crudAction,
        );

        $targetCrudDto = $targetContext->getCrud()
            ?? throw new \LogicException(sprintf('The admin context of the "%s" CRUD controller has no CRUD configuration.', $crudControllerFqcn));

        return $this->targetCache[$key] = [$targetCrudDto, $targetContext->getEntity()];
    }
}
