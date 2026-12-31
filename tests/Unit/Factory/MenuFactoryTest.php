<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Factory;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\I18nContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\RequestContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Menu\MenuItemMatcherInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Translation\EntityTranslationIdGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\MenuItemDto;
use EasyCorp\Bundle\EasyAdminBundle\Factory\MenuFactory;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security\FirewallConfig;
use Symfony\Bundle\SecurityBundle\Security\FirewallMap;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\Impersonate\ImpersonateUrlGenerator;
use Symfony\Component\Security\Http\Logout\LogoutUrlGenerator;
use Symfony\Contracts\Translation\TranslatableInterface;

final class MenuFactoryTest extends TestCase
{
    private AdminContextProviderInterface&MockObject $adminContextProvider;
    private AuthorizationCheckerInterface&MockObject $authChecker;
    private LogoutUrlGenerator&MockObject $logoutUrlGenerator;
    private AdminUrlGeneratorInterface&MockObject $adminUrlGenerator;
    private MenuItemMatcherInterface&MockObject $menuItemMatcher;
    private MenuFactory $menuFactory;

    protected function setUp(): void
    {
        $this->adminContextProvider = $this->createMock(AdminContextProviderInterface::class);
        $this->authChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $this->logoutUrlGenerator = $this->createMock(LogoutUrlGenerator::class);
        $this->adminUrlGenerator = $this->createMock(AdminUrlGeneratorInterface::class);
        $this->menuItemMatcher = $this->createMock(MenuItemMatcherInterface::class);

        $this->menuFactory = new MenuFactory(
            $this->adminContextProvider,
            $this->authChecker,
            $this->logoutUrlGenerator,
            $this->adminUrlGenerator,
            $this->menuItemMatcher,
            $this->createStub(EntityTranslationIdGeneratorInterface::class),
        );
    }

    public function testCreateMainMenuReturnsMainMenuDto(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->adminUrlGenerator->method('unsetAll')->willReturnSelf();
        $this->adminUrlGenerator->method('generateUrl')->willReturn('/admin');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createDashboardMenuItem('Home');

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $this->assertCount(1, $result->getItems());
    }

    public function testCreateMainMenuFiltersUnauthorizedItems(): void
    {
        $this->setupAdminContext();
        $this->authChecker
            ->method('isGranted')
            ->willReturnCallback(static function (string $permission, MenuItemDto $item): bool {
                $label = $item->getLabel();
                $labelStr = $label instanceof TranslatableInterface ? $label->getMessage() : $label;

                return 'Secret' !== $labelStr;
            });
        $this->adminUrlGenerator->method('unsetAll')->willReturnSelf();
        $this->adminUrlGenerator->method('generateUrl')->willReturn('/admin');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $publicItem = $this->createDashboardMenuItem('Public');
        $secretItem = $this->createDashboardMenuItem('Secret');

        $result = $this->menuFactory->createMainMenu([$publicItem, $secretItem]);

        $items = $result->getItems();
        $this->assertCount(1, $items);
        $label = $items[0]->getLabel();
        $labelStr = $label instanceof TranslatableInterface ? $label->getMessage() : $label;
        $this->assertStringContainsString('Public', $labelStr);
    }

    public function testCreateMainMenuFiltersUnauthorizedSubitems(): void
    {
        $this->setupAdminContext();
        $this->authChecker
            ->method('isGranted')
            ->willReturnCallback(static function (string $permission, MenuItemDto $item): bool {
                $label = $item->getLabel();
                $labelStr = $label instanceof TranslatableInterface ? $label->getMessage() : $label;

                return 'Secret Sub' !== $labelStr;
            });
        $this->adminUrlGenerator->method('unsetAll')->willReturnSelf();
        $this->adminUrlGenerator->method('generateUrl')->willReturn('/admin');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $parentItem = $this->createSubmenuMenuItem('Parent', [
            $this->createDashboardMenuItem('Public Sub'),
            $this->createDashboardMenuItem('Secret Sub'),
        ]);

        $result = $this->menuFactory->createMainMenu([$parentItem]);

        $items = $result->getItems();
        $this->assertCount(1, $items);
        $subItems = $items[0]->getSubItems();
        $this->assertCount(1, $subItems);
        $label = $subItems[0]->getLabel();
        $labelStr = $label instanceof TranslatableInterface ? $label->getMessage() : $label;
        $this->assertStringContainsString('Public Sub', $labelStr);
    }

    public function testCreateMainMenuGeneratesUrlsForDashboardType(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->adminUrlGenerator->method('unsetAll')->willReturnSelf();
        $this->adminUrlGenerator->method('generateUrl')->willReturn('/admin/dashboard');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createDashboardMenuItem('Dashboard');

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $items = $result->getItems();
        $this->assertSame('/admin/dashboard', $items[0]->getLinkUrl());
    }

    public function testCreateMainMenuGeneratesUrlsForLogoutType(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->logoutUrlGenerator->method('getLogoutPath')->willReturn('/logout');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createLogoutMenuItem('Logout');

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $items = $result->getItems();
        $this->assertSame('/logout', $items[0]->getLinkUrl());
    }

    public function testCreateMainMenuGeneratesUrlsForUrlType(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createUrlMenuItem('External', 'https://example.com');

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $items = $result->getItems();
        $this->assertSame('https://example.com', $items[0]->getLinkUrl());
        $this->assertSame('noopener', $items[0]->getLinkRel());
    }

    public function testCreateMainMenuSetsNoopenerForUrlTypeWithoutRel(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createUrlMenuItem('External', 'https://example.com');

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $items = $result->getItems();
        $this->assertSame('noopener', $items[0]->getLinkRel());
    }

    public function testCreateMainMenuGeneratesUrlsForSectionType(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createSectionMenuItem('Section');

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $items = $result->getItems();
        $this->assertSame('#', $items[0]->getLinkUrl());
    }

    public function testCreateMainMenuGeneratesUrlsForExitImpersonationType(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createExitImpersonationMenuItem('Exit');

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $items = $result->getItems();
        $this->assertSame('?_switch_user=_exit', $items[0]->getLinkUrl());
    }

    /**
     * @param array{parameter: string}|null $switchUserConfig
     */
    #[TestWith([true, ['parameter' => '_custom'], '/admin/category?page=2&_custom=_exit'], 'impersonating')]
    #[TestWith([false, ['parameter' => '_custom'], '?_switch_user=_exit'], 'not impersonating')]
    #[TestWith([true, null, '?_switch_user=_exit'], 'firewall without switch_user')]
    #[TestWith([true, null, '?_switch_user=_exit', false], 'request not covered by any firewall')]
    public function testExitImpersonationUrlUsesTheFirewallConfig(bool $isImpersonating, ?array $switchUserConfig, string $expectedUrl, bool $hasFirewall = true): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $requestStack = new RequestStack();
        $requestStack->push(Request::create('/admin/category?page=2'));

        $firewallMap = $this->createStub(FirewallMap::class);
        $firewallMap->method('getFirewallConfig')->willReturn($hasFirewall ? new FirewallConfig('main', 'user_checker', switchUser: $switchUserConfig) : null);

        $token = new UsernamePasswordToken(new InMemoryUser('admin', null), 'main');
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken($isImpersonating ? new SwitchUserToken(new InMemoryUser('user', null), 'main', [], $token) : $token);

        $menuFactory = new MenuFactory(
            $this->adminContextProvider,
            $this->authChecker,
            $this->logoutUrlGenerator,
            $this->adminUrlGenerator,
            $this->menuItemMatcher,
            $this->createStub(EntityTranslationIdGeneratorInterface::class),
            new ImpersonateUrlGenerator($requestStack, $firewallMap, $tokenStorage),
        );

        $result = $menuFactory->createMainMenu([$this->createExitImpersonationMenuItem('Exit')]);

        $this->assertSame($expectedUrl, $result->getItems()[0]->getLinkUrl());
    }

    #[TestWith([new \TypeError('Wrong type.')])]
    #[TestWith([new RouteNotFoundException('Unknown route.')])]
    public function testExitImpersonationUrlDoesNotHideOtherErrors(\Throwable $error): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);

        $impersonateUrlGenerator = $this->createStub(ImpersonateUrlGenerator::class);
        $impersonateUrlGenerator->method('generateExitPath')->willThrowException($error);

        $menuFactory = new MenuFactory(
            $this->adminContextProvider,
            $this->authChecker,
            $this->logoutUrlGenerator,
            $this->adminUrlGenerator,
            $this->menuItemMatcher,
            $this->createStub(EntityTranslationIdGeneratorInterface::class),
            $impersonateUrlGenerator,
        );

        $this->expectException($error::class);
        $this->expectExceptionMessage($error->getMessage());

        $menuFactory->createMainMenu([$this->createExitImpersonationMenuItem('Exit')]);
    }

    public function testCreateMainMenuGeneratesUrlsForRouteType(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->adminUrlGenerator->method('unsetAll')->willReturnSelf();
        $this->adminUrlGenerator->method('setRoute')->willReturnSelf();
        $this->adminUrlGenerator->method('generateUrl')->willReturn('/admin/custom-route');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createRouteMenuItem('Custom', 'custom_route', ['param' => 'value']);

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $items = $result->getItems();
        $this->assertSame('/admin/custom-route', $items[0]->getLinkUrl());
    }

    public function testCreateUserMenuReturnsUserMenuDto(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->logoutUrlGenerator->method('getLogoutPath')->willReturn('/logout');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $logoutItem = MenuItem::linkToLogout('Logout');
        $userMenu = UserMenu::new()
            ->displayUserName()
            ->setName('John Doe')
            ->addMenuItems([$logoutItem]);

        $result = $this->menuFactory->createUserMenu($userMenu);

        $this->assertSame('John Doe', $result->getName());
        $this->assertTrue($result->isNameDisplayed());
    }

    public function testCreateMainMenuGeneratesUrlsForControllerTypeCrud(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->adminUrlGenerator->method('unsetAll')->willReturnSelf();
        $this->adminUrlGenerator->method('setAll')->willReturnSelf();
        $this->adminUrlGenerator->method('setController')->willReturnSelf();
        $this->adminUrlGenerator->method('setAction')->willReturnSelf();
        $this->adminUrlGenerator->method('generateUrl')->willReturn('/admin/category');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createControllerMenuItem(
            CategoryCrudController::class,
            'Categories',
        );

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $items = $result->getItems();
        $this->assertSame('/admin/category', $items[0]->getLinkUrl());
    }

    public function testCreateMainMenuPassesCustomQueryParametersForControllerType(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->adminUrlGenerator->method('unsetAll')->willReturnSelf();
        $this->adminUrlGenerator->method('setController')->willReturnSelf();
        $this->adminUrlGenerator->method('setAction')->willReturnSelf();
        $this->adminUrlGenerator->method('generateUrl')->willReturn('/admin/category');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $this->adminUrlGenerator->expects($this->once())
            ->method('setAll')
            ->with($this->callback(static function (array $params): bool {
                self::assertSame('value', $params['custom'] ?? null);
                self::assertSame('other', $params['foo'] ?? null);

                return true;
            }))
            ->willReturnSelf();

        $menuItem = $this->createControllerMenuItem(
            CategoryCrudController::class,
            'Categories',
            null,
            ['custom' => 'value', 'foo' => 'other'],
        );

        $this->menuFactory->createMainMenu([$menuItem]);
    }

    public function testCreateMainMenuGeneratesUrlsForControllerTypeDashboard(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->adminUrlGenerator->method('unsetAll')->willReturnSelf();
        $this->adminUrlGenerator->method('setDashboard')->willReturnSelf();
        $this->adminUrlGenerator->method('generateUrl')->willReturn('/admin');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createControllerMenuItem(
            DashboardController::class,
            'Dashboard',
        );

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $items = $result->getItems();
        $this->assertSame('/admin', $items[0]->getLinkUrl());
    }

    public function testCreateMainMenuGeneratesUrlsForControllerTypeWithExplicitAction(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->adminUrlGenerator->method('unsetAll')->willReturnSelf();
        $this->adminUrlGenerator->method('setController')->willReturnSelf();
        $this->adminUrlGenerator->method('setAction')->willReturnSelf();
        $this->adminUrlGenerator->method('generateUrl')->willReturn('/admin/category/new');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createControllerMenuItem(
            CategoryCrudController::class,
            'New Category',
            Action::NEW,
        );

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $items = $result->getItems();
        $this->assertSame('/admin/category/new', $items[0]->getLinkUrl());
    }

    public function testCreateMainMenuGeneratesUrlsForControllerTypeWithEntityId(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->adminUrlGenerator->method('unsetAll')->willReturnSelf();
        $this->adminUrlGenerator->method('setController')->willReturnSelf();
        $this->adminUrlGenerator->method('setAction')->willReturnSelf();
        $this->adminUrlGenerator->method('setEntityId')->willReturnSelf();
        $this->adminUrlGenerator->method('generateUrl')->willReturn('/admin/category/42/edit');
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        $menuItem = $this->createControllerMenuItemWithEntityId(
            CategoryCrudController::class,
            'Edit Category',
            Action::EDIT,
            42,
        );

        $result = $this->menuFactory->createMainMenu([$menuItem]);

        $items = $result->getItems();
        $this->assertSame('/admin/category/42/edit', $items[0]->getLinkUrl());
    }

    public function testControllerTypeThrowsForMultiActionNonInvokableController(): void
    {
        $this->setupAdminContext();
        $this->authChecker->method('isGranted')->willReturn(true);
        $this->adminUrlGenerator->method('unsetAll')->willReturnSelf();
        $this->menuItemMatcher->method('markSelectedMenuItem')->willReturnArgument(0);

        // Use a class that is not a CRUD controller, not a Dashboard, and not invokable
        $menuItem = $this->createControllerMenuItem(
            self::class,
            'Bad Item',
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('must call "->setAction()"');

        $this->menuFactory->createMainMenu([$menuItem]);
    }

    private function setupAdminContext(): void
    {
        $request = new Request();
        $adminContext = AdminContext::forTesting(
            RequestContext::forTesting($request),
            null,
            null,
            I18nContext::forTesting('en', 'ltr')
        );

        $this->adminContextProvider
            ->method('getContext')
            ->willReturn($adminContext);
    }

    private function createDashboardMenuItem(string $label): MenuItemDto
    {
        $item = new MenuItemDto();
        $item->setType(MenuItemDto::TYPE_DASHBOARD);
        $item->setLabel($label);

        return $item;
    }

    private function createLogoutMenuItem(string $label): MenuItemDto
    {
        $item = new MenuItemDto();
        $item->setType(MenuItemDto::TYPE_LOGOUT);
        $item->setLabel($label);

        return $item;
    }

    private function createUrlMenuItem(string $label, string $url): MenuItemDto
    {
        $item = new MenuItemDto();
        $item->setType(MenuItemDto::TYPE_URL);
        $item->setLabel($label);
        $item->setLinkUrl($url);

        return $item;
    }

    private function createSectionMenuItem(string $label): MenuItemDto
    {
        $item = new MenuItemDto();
        $item->setType(MenuItemDto::TYPE_SECTION);
        $item->setLabel($label);

        return $item;
    }

    private function createExitImpersonationMenuItem(string $label): MenuItemDto
    {
        $item = new MenuItemDto();
        $item->setType(MenuItemDto::TYPE_EXIT_IMPERSONATION);
        $item->setLabel($label);

        return $item;
    }

    /**
     * @param array<string, string> $routeParameters
     */
    private function createRouteMenuItem(string $label, string $routeName, array $routeParameters = []): MenuItemDto
    {
        $item = new MenuItemDto();
        $item->setType(MenuItemDto::TYPE_ROUTE);
        $item->setLabel($label);
        $item->setRouteName($routeName);
        $item->setRouteParameters($routeParameters);

        return $item;
    }

    /**
     * @param MenuItemDto[] $subItems
     */
    private function createSubmenuMenuItem(string $label, array $subItems): MenuItemDto
    {
        $item = new MenuItemDto();
        $item->setType(MenuItemDto::TYPE_SUBMENU);
        $item->setLabel($label);
        $item->setSubItems($subItems);

        return $item;
    }

    /**
     * @param array<string, string> $extraQueryParameters
     */
    private function createControllerMenuItem(string $controllerFqcn, string $label, ?string $action = null, array $extraQueryParameters = []): MenuItemDto
    {
        $item = new MenuItemDto();
        $item->setType(MenuItemDto::TYPE_CONTROLLER);
        $item->setLabel($label);
        $item->setRouteParameters(array_merge([
            EA::CRUD_CONTROLLER_FQCN => $controllerFqcn,
            EA::CRUD_ACTION => $action,
            EA::ENTITY_ID => null,
        ], $extraQueryParameters));

        return $item;
    }

    private function createControllerMenuItemWithEntityId(string $controllerFqcn, string $label, string $action, int|string $entityId): MenuItemDto
    {
        $item = new MenuItemDto();
        $item->setType(MenuItemDto::TYPE_CONTROLLER);
        $item->setLabel($label);
        $item->setRouteParameters([
            EA::CRUD_CONTROLLER_FQCN => $controllerFqcn,
            EA::CRUD_ACTION => $action,
            EA::ENTITY_ID => $entityId,
        ]);

        return $item;
    }
}
