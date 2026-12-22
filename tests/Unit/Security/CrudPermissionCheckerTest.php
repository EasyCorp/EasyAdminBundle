<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Security;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\CrudContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\DashboardContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\I18nContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\RequestContext;
use EasyCorp\Bundle\EasyAdminBundle\Dto\CrudDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Factory\AdminContextFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\ControllerFactory;
use EasyCorp\Bundle\EasyAdminBundle\Factory\EntityFactory;
use EasyCorp\Bundle\EasyAdminBundle\Security\CrudPermissionChecker;
use EasyCorp\Bundle\EasyAdminBundle\Security\Permission;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class CrudPermissionCheckerTest extends KernelTestCase
{
    public function testThrowsWhenTargetIsNotACrudController(): void
    {
        $checker = $this->buildChecker($this->createMock(AuthorizationCheckerInterface::class));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(sprintf('The "%s" class is not a CRUD controller', DashboardController::class));

        $checker->isGranted($this->buildContext(), DashboardController::class, Action::INDEX);
    }

    public function testThrowsWhenTargetControllerDoesNotExist(): void
    {
        $checker = $this->buildChecker($this->createMock(AuthorizationCheckerInterface::class));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The "App\\Controller\\MissingCrudController" class is not a CRUD controller');

        $checker->isGranted($this->buildContext(), 'App\\Controller\\MissingCrudController', Action::INDEX);
    }

    public function testThrowsWhenDashboardControllerCannotBeResolved(): void
    {
        $checker = $this->buildChecker($this->createMock(AuthorizationCheckerInterface::class));

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The "App\\Controller\\MissingDashboardController" dashboard controller');

        $checker->isGranted($this->buildContext('App\\Controller\\MissingDashboardController'), CategoryCrudController::class, Action::INDEX);
    }

    public function testResolvesCustomActionsWhoseNameIsNotAControllerMethod(): void
    {
        $authChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authChecker->expects($this->once())->method('isGranted')
            ->with(Permission::EA_EXECUTE_ACTION, $this->callback(
                static function (array $subject): bool {
                    self::assertSame('action1', $subject['action']);
                    self::assertSame(CategoryCrudController::class, $subject['crud']->getControllerFqcn());

                    return true;
                },
            ))
            ->willReturn(true);

        $checker = $this->buildChecker($authChecker);

        $this->assertTrue($checker->isGranted($this->buildContext(), CategoryCrudController::class, 'action1'));
    }

    public function testDeniesWhenTargetEntityPermissionDenies(): void
    {
        $targetCrud = new CrudDto();
        $targetCrud->setEntityPermission('ROLE_DENIED');

        $authChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authChecker->method('isGranted')->willReturnCallback(
            static fn ($attribute): bool => 'ROLE_DENIED' !== $attribute,
        );

        $checker = $this->buildChecker($authChecker);
        $this->primeTargetCrudDtoCache($checker, CategoryCrudController::class, Action::DETAIL, $targetCrud);

        $this->assertFalse($checker->isGranted($this->buildContext(), CategoryCrudController::class, Action::DETAIL, $this->buildCategoryDto()));
    }

    #[DataProvider('provideEntityInstances')]
    public function testEntityAccessIsVotedAsThePagesOfTheTargetControllerDo(?Category $entityInstance, bool $isGranted): void
    {
        $targetCrud = new CrudDto();
        $targetCrud->setEntityPermission('ROLE_TARGET');

        $authChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authChecker->expects($this->once())->method('isGranted')
            ->with(Permission::EA_ACCESS_ENTITY, $this->callback(
                static function (EntityDto $subject) use ($entityInstance): bool {
                    self::assertSame(Category::class, $subject->getFqcn());
                    self::assertSame('ROLE_TARGET', $subject->getPermission());
                    self::assertSame($entityInstance, $subject->getInstance());

                    return true;
                },
            ))
            ->willReturn($isGranted);

        $checker = $this->buildChecker($authChecker);
        $this->primeTargetCrudDtoCache($checker, CategoryCrudController::class, Action::EDIT, $targetCrud);

        $this->assertSame($isGranted, $checker->isEntityAccessGranted($this->buildContext(), CategoryCrudController::class, $entityInstance));
    }

    public static function provideEntityInstances(): \Generator
    {
        yield 'existing entity, granted' => [new Category(), true];
        yield 'existing entity, denied' => [new Category(), false];
        yield 'no entity (e.g. the new page), granted' => [null, true];
        yield 'no entity (e.g. the new page), denied' => [null, false];
    }

    public function testSkipsEntityPermissionWithoutEntityInstance(): void
    {
        $targetCrud = new CrudDto();
        $targetCrud->setEntityPermission('ROLE_DENIED');

        $authChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authChecker->expects($this->once())->method('isGranted')
            ->with(Permission::EA_EXECUTE_ACTION, ['crud' => $targetCrud, 'action' => Action::INDEX, 'entity' => null])
            ->willReturn(true);

        $checker = $this->buildChecker($authChecker);
        $this->primeTargetCrudDtoCache($checker, CategoryCrudController::class, Action::INDEX, $targetCrud);

        $this->assertTrue($checker->isGranted($this->buildContext(), CategoryCrudController::class, Action::INDEX));
    }

    public function testDelegatesActionPermissionToTheVoterWithTheTargetCrud(): void
    {
        $targetCrud = new CrudDto();
        $entityDto = $this->buildCategoryDto();

        $authChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authChecker->expects($this->once())->method('isGranted')
            ->with(Permission::EA_EXECUTE_ACTION, ['crud' => $targetCrud, 'action' => Action::DETAIL, 'entity' => $entityDto])
            ->willReturn(false);

        $checker = $this->buildChecker($authChecker);
        $this->primeTargetCrudDtoCache($checker, CategoryCrudController::class, Action::DETAIL, $targetCrud);

        $this->assertFalse($checker->isGranted($this->buildContext(), CategoryCrudController::class, Action::DETAIL, $entityDto));
    }

    public function testResolvesTheTargetCrudFromTheRealControllerAndCachesIt(): void
    {
        $authChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authChecker->method('isGranted')->willReturn(true);

        $checker = $this->buildChecker($authChecker);
        $checker->isGranted($this->buildContext(), CategoryCrudController::class, Action::DETAIL, $this->buildCategoryDto());

        $cache = (new \ReflectionProperty($checker, 'targetCache'))->getValue($checker);

        $key = DashboardController::class.'::'.CategoryCrudController::class.'::'.Action::DETAIL;
        $this->assertArrayHasKey($key, $cache);
        $this->assertInstanceOf(CrudDto::class, $cache[$key][0]);
        $this->assertSame(CategoryCrudController::class, $cache[$key][0]->getControllerFqcn());
        $this->assertSame(Category::class, $cache[$key][1]->getFqcn());

        $checker->reset();

        $this->assertSame([], (new \ReflectionProperty($checker, 'targetCache'))->getValue($checker));
    }

    private function buildChecker(AuthorizationCheckerInterface $authChecker): CrudPermissionChecker
    {
        self::bootKernel();

        return new CrudPermissionChecker(
            static::getContainer()->get(ControllerFactory::class),
            static::getContainer()->get(AdminContextFactory::class),
            $authChecker,
        );
    }

    private function buildContext(string $dashboardControllerFqcn = DashboardController::class): AdminContext
    {
        $request = new Request();
        $request->setLocale('en');

        return AdminContext::forTesting(
            requestContext: RequestContext::forTesting($request),
            crudContext: CrudContext::forTesting(new CrudDto()),
            dashboardContext: DashboardContext::forTesting(dashboardControllerFqcn: $dashboardControllerFqcn),
            i18nContext: I18nContext::forTesting('en'),
        );
    }

    private function buildCategoryDto(): EntityDto
    {
        $reflectedClass = new \ReflectionClass(EntityDto::class);
        $entityDto = $reflectedClass->newInstanceWithoutConstructor();
        $reflectedClass->getProperty('entityInstance')->setValue($entityDto, new Category());

        return $entityDto;
    }

    /**
     * Seeds the target-CrudDto cache so the permission gates run against a controlled CrudDto
     * without exercising the full AdminContext-resolution chain.
     */
    private function primeTargetCrudDtoCache(CrudPermissionChecker $checker, string $crudControllerFqcn, string $crudAction, CrudDto $crudDto): void
    {
        $entityDto = new EntityDto(Category::class, static::getContainer()->get(EntityFactory::class)->getEntityMetadata(Category::class), $crudDto->getEntityPermission());

        $property = new \ReflectionProperty($checker, 'targetCache');
        $cache = $property->getValue($checker);
        $cache[DashboardController::class.'::'.$crudControllerFqcn.'::'.$crudAction] = [$crudDto, $entityDto];
        $property->setValue($checker, $cache);
    }
}
