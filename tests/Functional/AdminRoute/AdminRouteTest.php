<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AdminRoute;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\AdvancedOptionsDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\AllowedDashboardsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\BuiltInActionCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\FooController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\IdAliasDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\InvokableController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\MultipleRouteCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\PrefixedController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\RepeatedRouteController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\RouteOptionsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\SecondDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller\TenantDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Entity\Synthetic\AdminRouteTestEntity;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Kernel;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Routing\RouteCompiler;

final class AdminRouteTest extends WebTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function setUp(): void
    {
        parent::setUp();

        static::createClient();

        self::ensureKernelShutdown();
    }

    public function testStringableRouteRequirement(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // like in the #[Route] attribute of Symfony, a requirement can be a Stringable object
        $route = $router->getRouteCollection()->get('admin_stringable_requirement');
        $this->assertNotNull($route);
        $this->assertSame('csv|xlsx', $route->getRequirement('format'));

        $client->request('GET', '/admin/stringable-requirement/csv');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Format: csv', $client->getResponse()->getContent());

        $client->request('GET', '/admin/stringable-requirement/pdf');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testClassAndActionRequirementsAndDefaultsAreMerged(): void
    {
        $client = static::createClient();
        $routes = $client->getContainer()->get('router')->getRouteCollection();

        // the action adds its requirements and defaults to the ones of the class
        $showRoute = $routes->get('admin_merged_options_show');
        $this->assertNotNull($showRoute);
        $this->assertSame('/admin/merged-options/{kind}/{id}', $showRoute->getPath());
        $this->assertSame(['kind' => 'a|b', 'id' => '\d+'], $showRoute->getRequirements());
        $this->assertSame('reports', $showRoute->getDefault('section'));

        // for a key defined in both, the action wins
        $this->assertSame('2', $showRoute->getDefault('page'));

        $redefinedRoute = $routes->get('admin_merged_options_redefined');
        $this->assertNotNull($redefinedRoute);
        $this->assertSame(['kind' => 'c'], $redefinedRoute->getRequirements());
        $this->assertSame('1', $redefinedRoute->getDefault('page'));

        $client->request('GET', '/admin/merged-options/a/12');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Merged Options: a 12', $client->getResponse()->getContent());

        // the requirement of the placeholder of the class path is still applied
        $client->request('GET', '/admin/merged-options/other/12');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testMappedParametersDefinedInTheRoutePathAreKept(): void
    {
        if (Kernel::VERSION_ID < 70100) {
            $this->markTestSkipped('Mapped route parameters require Symfony 7.1 or higher.');
        }

        $client = static::createClient();
        $routes = $client->getContainer()->get('router')->getRouteCollection();

        // the mapped parameter tells Symfony which entity property must be used to load the entity
        $entityRoute = $routes->get('admin_inline_options_entity');
        $this->assertNotNull($entityRoute);
        $this->assertSame('/admin/inline-options/entity/{name}', $entityRoute->getPath());
        $this->assertSame(['name' => 'entity'], $entityRoute->getDefault('_route_mapping'));
    }

    public function testRequirementsAndDefaultsDefinedInTheRoutePathAreKept(): void
    {
        $client = static::createClient();
        $routes = $client->getContainer()->get('router')->getRouteCollection();

        // the options of the attribute are added to the inline ones
        $reportRoute = $routes->get('admin_inline_options_report');
        $this->assertNotNull($reportRoute);
        $this->assertSame('\d+', $reportRoute->getRequirement('page'));
        $this->assertSame('csv|xlsx', $reportRoute->getRequirement('format'));
        $this->assertSame('1', $reportRoute->getDefault('page'));
        $this->assertSame('reports', $reportRoute->getDefault('section'));

        $client->request('GET', '/admin/inline-options/report/csv');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Report: csv 1', $client->getResponse()->getContent());

        $client->request('GET', '/admin/inline-options/report/csv/invalid');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testInvokableControllerRoute(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // test that the invokable controller route exists
        $route = $router->getRouteCollection()->get('admin_custom_invokable');
        $this->assertNotNull($route);
        $this->assertSame('/admin/custom-invokable', $route->getPath());

        $defaults = $route->getDefaults();
        $this->assertArrayHasKey('_controller', $defaults, 'Existing keys are: '.implode(', ', array_keys($defaults)));
        $this->assertSame(
            InvokableController::class.'::__invoke',
            $defaults['_controller']
        );

        $this->assertArrayHasKey('_locale', $defaults, 'Existing keys are: '.implode(', ', array_keys($defaults)));
        $this->assertSame('en', $defaults['_locale']);

        $route2 = $router->getRouteCollection()->get('second_admin_custom_invokable');
        $this->assertNotNull($route2);
        $this->assertSame('/second-admin/custom-invokable', $route2->getPath());
    }

    public function testControllerWithClassAndMethodAttributes(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        $routes = $router->getRouteCollection();
        $adminRoutes = [];
        foreach ($routes as $name => $route) {
            if (str_contains($name, 'foo')) {
                $adminRoutes[$name] = $route->getPath();
            }
        }

        // test the list route (should combine class + method)
        $listRoute = $router->getRouteCollection()->get('admin_foo_list');
        $this->assertNotNull($listRoute, 'Foo routes found: '.json_encode($adminRoutes));
        $this->assertSame('/admin/foo/list', $listRoute->getPath());
        $this->assertSame(
            FooController::class.'::list',
            $listRoute->getDefault('_controller')
        );

        // test the export CSV route
        $exportRoute = $router->getRouteCollection()->get('admin_foo_export_csv');
        $this->assertNotNull($exportRoute);
        $this->assertSame('/admin/foo/export/csv', $exportRoute->getPath());
        $this->assertContains('GET', $exportRoute->getMethods());
        $this->assertContains('POST', $exportRoute->getMethods());

        // test public export route (overrides dashboard restrictions)
        $publicRoute = $router->getRouteCollection()->get('admin_foo_public_export');
        $this->assertNotNull($publicRoute);
        $this->assertSame('/admin/foo/public-export', $publicRoute->getPath());

        // the second dashboard should also have the public export route
        $publicRoute2 = $router->getRouteCollection()->get('second_admin_foo_public_export');
        $this->assertNotNull($publicRoute2);
        $this->assertSame('/second-admin/foo/public-export', $publicRoute2->getPath());

        // but the second dashboard should NOT have the restricted routes
        $this->assertNull($router->getRouteCollection()->get('second_admin_foo_list'));
        $this->assertNull($router->getRouteCollection()->get('second_admin_foo_export_csv'));
    }

    public function testControllerWithPartialClassConfiguration(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // reportsController is restricted to SecondDashboardController
        // so it should NOT have routes for the main dashboard
        $this->assertNull($router->getRouteCollection()->get('admin_sales_report'));
        $this->assertNull($router->getRouteCollection()->get('admin_inventory_report'));

        // but it SHOULD have routes for the second dashboard
        $salesRoute = $router->getRouteCollection()->get('second_admin_sales_report');
        $this->assertNotNull($salesRoute);
        $this->assertSame('/second-admin/reports/sales', $salesRoute->getPath());

        $inventoryRoute = $router->getRouteCollection()->get('second_admin_inventory_report');
        $this->assertNotNull($inventoryRoute);
        $this->assertSame('/second-admin/reports/inventory', $inventoryRoute->getPath());
    }

    public function testStandaloneMethodRoutes(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // standalone methods should create routes for all dashboards
        $action1Route = $router->getRouteCollection()->get('admin_standalone_action1');
        $this->assertNotNull($action1Route);
        $this->assertSame('/admin/standalone/action1', $action1Route->getPath());

        $action2Route = $router->getRouteCollection()->get('admin_standalone_action2');
        $this->assertNotNull($action2Route);
        $this->assertSame('/admin/standalone/action2', $action2Route->getPath());
        $this->assertContains('POST', $action2Route->getMethods());

        // should also exist for second dashboard
        $action1Route2 = $router->getRouteCollection()->get('second_admin_standalone_action1');
        $this->assertNotNull($action1Route2);
        $this->assertSame('/second-admin/standalone/action1', $action1Route2->getPath());

        // #[AdminRoute] applied only to the method should not create a route for the class
        $this->assertNull($router->getRouteCollection()->get('admin_standalone'));
    }

    public function testDeniedDashboardsOfStandaloneMethods(): void
    {
        $client = static::createClient();

        $client->request('GET', '/admin/standalone/not-in-second');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Standalone Not In Second', $client->getResponse()->getContent());

        $client->request('GET', '/second-admin/standalone/not-in-second');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testStandaloneMethodCrudRoutes(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // standalone CRUD methods should create routes for all dashboards
        $action1Route = $router->getRouteCollection()->get('admin_standalone_methods_crud_action1');
        $this->assertNotNull($action1Route);
        $this->assertSame('/admin/standalone-methods/crud/action1', $action1Route->getPath());

        $action2Route = $router->getRouteCollection()->get('admin_standalone_methods_crud_action2');
        $this->assertNotNull($action2Route);
        $this->assertSame('/admin/standalone-methods/crud/action2', $action2Route->getPath());
        $this->assertContains('POST', $action2Route->getMethods());

        // should also exist for second dashboard
        $action1Route2 = $router->getRouteCollection()->get('second_admin_standalone_methods_crud_action1');
        $this->assertNotNull($action1Route2);
        $this->assertSame('/second-admin/standalone-methods/crud/action1', $action1Route2->getPath());

        // #[AdminRoute] applied only to the method should not create a route for the class
        $this->assertNull($router->getRouteCollection()->get('admin_standalone_methods'));
    }

    public function testRouteAccessibility(): void
    {
        $client = static::createClient();

        // test invokable controller
        $client->request('GET', '/admin/custom-invokable');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Invokable Controller Response', $client->getResponse()->getContent());

        // test foo list
        $client->request('GET', '/admin/foo/list');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Foo List', $client->getResponse()->getContent());

        // test standalone action
        $client->request('GET', '/admin/standalone/action1');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Standalone Action 1', $client->getResponse()->getContent());

        // test reports (should work on second dashboard)
        $client->request('GET', '/second-admin/reports/sales');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Sales Report', $client->getResponse()->getContent());
    }

    public function testRouteNamesAreCorrectlyGenerated(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');
        $routes = $router->getRouteCollection();

        // collect all AdminRoute-generated routes
        $adminRoutes = [];
        foreach ($routes as $name => $route) {
            if ($route->hasDefault(EA::ROUTE_CREATED_BY_EASYADMIN)) {
                $adminRoutes[$name] = $route;
            }
        }

        // check expected route names exist
        $expectedRoutes = [
            // invokable controller routes
            'admin_custom_invokable',
            'second_admin_custom_invokable',

            // foo routes (only for main dashboard except public_export)
            'admin_foo_list',
            'admin_foo_export_csv',
            'admin_foo_public_export',
            'second_admin_foo_public_export',

            // reports routes (only for second dashboard)
            'second_admin_sales_report',
            'second_admin_inventory_report',

            // standalone routes (for all dashboards)
            'admin_standalone_action1',
            'admin_standalone_action2',
            'second_admin_standalone_action1',
            'second_admin_standalone_action2',
        ];

        foreach ($expectedRoutes as $routeName) {
            $this->assertArrayHasKey($routeName, $adminRoutes, "Expected route '$routeName' not found");
        }
    }

    public function testRepeatedAdminRouteAttributes(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // test that repeated AdminRoute attributes on the same method generate multiple routes
        $route1 = $router->getRouteCollection()->get('admin_route1');
        $this->assertNotNull($route1, 'admin_route1 route should exist');
        $this->assertSame('/admin/route1/{id}', $route1->getPath());
        $this->assertSame(
            RepeatedRouteController::class.'::twoRoutes',
            $route1->getDefault('_controller')
        );

        $route2 = $router->getRouteCollection()->get('admin_route2');
        $this->assertNotNull($route2, 'admin_route2 route should exist');
        $this->assertSame('/admin/route2/{id}', $route2->getPath());
        $this->assertSame(
            RepeatedRouteController::class.'::twoRoutes',
            $route2->getDefault('_controller')
        );

        // test multiple routes pointing to the same action
        $route1 = $router->getRouteCollection()->get('admin_multiple_route1');
        $this->assertNotNull($route1, 'Multiple route 1 should exist');
        $this->assertSame('/admin/multiple/route1', $route1->getPath());

        $route2 = $router->getRouteCollection()->get('admin_multiple_route2');
        $this->assertNotNull($route2, 'Multiple route 2 should exist');
        $this->assertSame('/admin/multiple/route2', $route2->getPath());

        $route3 = $router->getRouteCollection()->get('admin_multiple_route3');
        $this->assertNotNull($route3, 'Multiple route 3 should exist');
        $this->assertSame('/admin/multiple/route3', $route3->getPath());

        // all three routes should point to the same controller action
        $this->assertSame(
            RepeatedRouteController::class.'::multipleRoutes',
            $route1->getDefault('_controller')
        );
        $this->assertSame(
            RepeatedRouteController::class.'::multipleRoutes',
            $route2->getDefault('_controller')
        );
        $this->assertSame(
            RepeatedRouteController::class.'::multipleRoutes',
            $route3->getDefault('_controller')
        );

        // test that routes work for second dashboard too
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_route1'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_route2'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_multiple_route1'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_multiple_route2'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_multiple_route3'));
    }

    public function testMethodRoutesWithSameName(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // test that custom routes with same name in different CRUD controllers are generated for both dashboards
        $this->assertNotNull($router->getRouteCollection()->get('admin_same_action_one_same_action_name'));
        $this->assertNotNull($router->getRouteCollection()->get('admin_same_action_two_same_action_name'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_same_action_one_same_action_name'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_same_action_two_same_action_name'));
    }

    public function testRepeatedRoutesAreAccessible(): void
    {
        $client = static::createClient();

        $client->request('GET', '/admin/route1/123');
        $this->assertResponseIsSuccessful();
        $this->assertSame('ID: 123', $client->getResponse()->getContent());

        $client->request('GET', '/admin/route2/456');
        $this->assertResponseIsSuccessful();
        $this->assertSame('ID: 456', $client->getResponse()->getContent());

        $client->request('GET', '/admin/multiple/route1');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Multiple routes to same action', $client->getResponse()->getContent());

        $client->request('GET', '/admin/multiple/route2');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Multiple routes to same action', $client->getResponse()->getContent());

        $client->request('GET', '/admin/multiple/route3');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Multiple routes to same action', $client->getResponse()->getContent());
    }

    public function testClassLevelAdminRouteAsPrefix(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // test that class-level AdminRoute acts as a prefix when methods have AdminRoute
        $usersRoute = $router->getRouteCollection()->get('admin_api_users');
        $this->assertNotNull($usersRoute, 'API users route should exist');
        $this->assertSame('/admin/api/users', $usersRoute->getPath());
        $this->assertSame(
            PrefixedController::class.'::listUsers',
            $usersRoute->getDefault('_controller')
        );

        $userDetailRoute = $router->getRouteCollection()->get('admin_api_user_detail');
        $this->assertNotNull($userDetailRoute, 'API user detail route should exist');
        $this->assertSame('/admin/api/users/{id}', $userDetailRoute->getPath());
        $this->assertSame(
            PrefixedController::class.'::getUserDetail',
            $userDetailRoute->getDefault('_controller')
        );

        // test that routes work for second dashboard too
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_api_users'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_api_user_detail'));
    }

    public function testClassLevelRoutesAreAccessible(): void
    {
        $client = static::createClient();

        // test prefixed routes
        $client->request('GET', '/admin/api/users');
        $this->assertResponseIsSuccessful();
        $this->assertSame('User list', $client->getResponse()->getContent());

        $client->request('GET', '/admin/api/users/789');
        $this->assertResponseIsSuccessful();
        $this->assertSame('User detail: 789', $client->getResponse()->getContent());
    }

    public function testMultipleAdminRoutesOnSameCrudAction(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // test that multiple AdminRoute attributes on the same CRUD action generate multiple routes

        // customAction1 with two routes
        $action1Route = $router->getRouteCollection()->get('admin_multiple_route_action1');
        $this->assertNotNull($action1Route, 'Action1 route should exist');
        $this->assertSame('/admin/multiple-route/action1', $action1Route->getPath());
        $this->assertSame(
            MultipleRouteCrudController::class.'::customAction1',
            $action1Route->getDefault('_controller')
        );

        $action1AltRoute = $router->getRouteCollection()->get('admin_multiple_route_action1_alt');
        $this->assertNotNull($action1AltRoute, 'Action1 alt route should exist');
        $this->assertSame('/admin/multiple-route/action1-alt', $action1AltRoute->getPath());
        $this->assertSame(
            MultipleRouteCrudController::class.'::customAction1',
            $action1AltRoute->getDefault('_controller')
        );

        // customAction2 with three routes and different HTTP methods
        $action2Path1Route = $router->getRouteCollection()->get('admin_multiple_route_action2_path1');
        $this->assertNotNull($action2Path1Route, 'Action2 path1 route should exist');
        $this->assertSame('/admin/multiple-route/action2/path1', $action2Path1Route->getPath());
        $this->assertEquals(['GET'], $action2Path1Route->getMethods());
        $this->assertSame(
            MultipleRouteCrudController::class.'::customAction2',
            $action2Path1Route->getDefault('_controller')
        );

        $action2Path2Route = $router->getRouteCollection()->get('admin_multiple_route_action2_path2');
        $this->assertNotNull($action2Path2Route, 'Action2 path2 route should exist');
        $this->assertSame('/admin/multiple-route/action2/path2', $action2Path2Route->getPath());
        $this->assertEquals(['GET'], $action2Path2Route->getMethods());

        $action2Path3Route = $router->getRouteCollection()->get('admin_multiple_route_action2_path3');
        $this->assertNotNull($action2Path3Route, 'Action2 path3 route should exist');
        $this->assertSame('/admin/multiple-route/action2/path3', $action2Path3Route->getPath());
        $this->assertContains('GET', $action2Path3Route->getMethods());
        $this->assertContains('POST', $action2Path3Route->getMethods());

        // customAction3 with entity ID parameter
        $action3Route = $router->getRouteCollection()->get('admin_multiple_route_action3');
        $this->assertNotNull($action3Route, 'Action3 route should exist');
        $this->assertSame('/admin/multiple-route/action3/{entityId}', $action3Route->getPath());

        $action3AltRoute = $router->getRouteCollection()->get('admin_multiple_route_action3_alt');
        $this->assertNotNull($action3AltRoute, 'Action3 alt route should exist');
        $this->assertSame('/admin/multiple-route/action3-alt/{entityId}', $action3AltRoute->getPath());

        // customAction4, where one of the routes doesn't define its path, only its name
        $action4Route = $router->getRouteCollection()->get('admin_multiple_route_action4');
        $this->assertNotNull($action4Route, 'Action4 route should exist');
        $this->assertSame('/admin/multiple-route/action4/{entityId}', $action4Route->getPath());

        $action4AltRoute = $router->getRouteCollection()->get('admin_multiple_route_custom_action4');
        $this->assertNotNull($action4AltRoute, 'Action4 alt route should exist with an autogenerated route name based on the method name');
        $this->assertSame('/admin/multiple-route/action4-alt/{entityId}', $action4AltRoute->getPath());

        // customAction5, where one of the routes doesn't define its name, only its path
        $action5Route = $router->getRouteCollection()->get('admin_multiple_route_action5');
        $this->assertNotNull($action5Route, 'Action5 route should exist');
        $this->assertSame('/admin/multiple-route/action5', $action5Route->getPath());

        $action5AltRoute = $router->getRouteCollection()->get('admin_multiple_route_action5_alt');
        $this->assertNotNull($action5AltRoute, 'Action5 alt route should exist with an autogenerated route path based on the method name');
        $this->assertSame('/admin/multiple-route/custom-action5', $action5AltRoute->getPath());

        // customAction6, where one of the routes doesn't define neither its name nor path
        $action6Route = $router->getRouteCollection()->get('admin_multiple_route_action6');
        $this->assertNotNull($action6Route, 'Action6 route should exist');
        $this->assertSame('/admin/multiple-route/action6', $action6Route->getPath());

        $action6AltRoute = $router->getRouteCollection()->get('admin_multiple_route_custom_action6');
        $this->assertNotNull($action6AltRoute, 'Action6 alt route should exist with an autogenerated route name and path based on the method name');
        $this->assertSame('/admin/multiple-route/custom-action6', $action6AltRoute->getPath());

        // test that routes work for second dashboard too
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_multiple_route_action1'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_multiple_route_action1_alt'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_multiple_route_action2_path1'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_multiple_route_action2_path2'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_multiple_route_action2_path3'));
    }

    public function testBuiltInActionsWithCustomRouteNames(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // test that when built-in actions have custom route names, only the custom routes are generated
        // and the default routes are NOT generated (avoiding duplicates)

        // 'index' action was customized with route name 'list' (path not customized, so it uses the default '/')
        $indexCustomRoute = $router->getRouteCollection()->get('admin_built_in_action_list');
        $this->assertNotNull($indexCustomRoute, 'Custom route for index action should exist');
        $this->assertSame('/admin/built-in-action/index', $indexCustomRoute->getPath());
        $this->assertSame(
            BuiltInActionCrudController::class.'::index',
            $indexCustomRoute->getDefault('_controller')
        );

        // the default 'index' route should NOT exist
        $indexDefaultRoute = $router->getRouteCollection()->get('admin_built_in_action_index');
        $this->assertNull($indexDefaultRoute, 'Default route for index action should NOT exist when overridden');

        // 'new' action was customized with route name 'create' and path '/create'
        $newCustomRoute = $router->getRouteCollection()->get('admin_built_in_action_create');
        $this->assertNotNull($newCustomRoute, 'Custom route for new action should exist');
        $this->assertSame('/admin/built-in-action/create', $newCustomRoute->getPath());
        $this->assertSame(
            BuiltInActionCrudController::class.'::new',
            $newCustomRoute->getDefault('_controller')
        );

        // the default 'new' route should NOT exist
        $newDefaultRoute = $router->getRouteCollection()->get('admin_built_in_action_new');
        $this->assertNull($newDefaultRoute, 'Default route for new action should NOT exist when overridden');

        // 'edit' action was customized with route name 'update' (path not customized, so it auto-generates based on action name)
        $editCustomRoute = $router->getRouteCollection()->get('admin_built_in_action_update');
        $this->assertNotNull($editCustomRoute, 'Custom route for edit action should exist');
        $this->assertSame('/admin/built-in-action/edit', $editCustomRoute->getPath());
        $this->assertSame(
            BuiltInActionCrudController::class.'::edit',
            $editCustomRoute->getDefault('_controller')
        );

        // the default 'edit' route should NOT exist
        $editDefaultRoute = $router->getRouteCollection()->get('admin_built_in_action_edit');
        $this->assertNull($editDefaultRoute, 'Default route for edit action should NOT exist when overridden');

        // 'detail' action was customized with route name 'show' (path not customized, so it auto-generates based on action name)
        $detailCustomRoute = $router->getRouteCollection()->get('admin_built_in_action_show');
        $this->assertNotNull($detailCustomRoute, 'Custom route for detail action should exist');
        $this->assertSame('/admin/built-in-action/detail', $detailCustomRoute->getPath());
        $this->assertSame(
            BuiltInActionCrudController::class.'::detail',
            $detailCustomRoute->getDefault('_controller')
        );

        // the default 'detail' route should NOT exist
        $detailDefaultRoute = $router->getRouteCollection()->get('admin_built_in_action_detail');
        $this->assertNull($detailDefaultRoute, 'Default route for detail action should NOT exist when overridden');

        // 'delete' action was NOT customized, so it should use the default route
        $deleteDefaultRoute = $router->getRouteCollection()->get('admin_built_in_action_delete');
        $this->assertNotNull($deleteDefaultRoute, 'Default route for delete action should exist when NOT overridden');
        $this->assertSame('/admin/built-in-action/{entityId}/delete', $deleteDefaultRoute->getPath());
        $this->assertSame(
            BuiltInActionCrudController::class.'::delete',
            $deleteDefaultRoute->getDefault('_controller')
        );

        // test that routes work for second dashboard too
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_built_in_action_list'));
        $this->assertNull($router->getRouteCollection()->get('second_admin_built_in_action_index'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_built_in_action_create'));
        $this->assertNull($router->getRouteCollection()->get('second_admin_built_in_action_new'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_built_in_action_update'));
        $this->assertNull($router->getRouteCollection()->get('second_admin_built_in_action_edit'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_built_in_action_show'));
        $this->assertNull($router->getRouteCollection()->get('second_admin_built_in_action_detail'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_built_in_action_delete'));
    }

    public function testCrudRoutesDoNotSetLocaleDefault(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // CRUD routes should NOT have '_locale' in defaults (regression test for #6842)
        $crudRoute = $router->getRouteCollection()->get('admin_built_in_action_list');
        $this->assertNotNull($crudRoute);
        $this->assertArrayNotHasKey('_locale', $crudRoute->getDefaults(),
            'CRUD routes must not set _locale in defaults, otherwise i18n prefix routing breaks');

        // but routes with explicit '_locale' via #[AdminRoute] options should still have it
        $invokableRoute = $router->getRouteCollection()->get('admin_custom_invokable');
        $this->assertNotNull($invokableRoute);
        $this->assertSame('en', $invokableRoute->getDefault('_locale'),
            'Routes with explicit _locale in #[AdminRoute] options should keep it');
    }

    public function testCrudControllerNamedController(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // test that ControllerCrudController generates routes with "controller" as the path segment
        // (this was previously broken because str_replace removed "Controller" from the middle of the name)
        $indexRoute = $router->getRouteCollection()->get('admin_controller_index');
        $this->assertNotNull($indexRoute, 'Route "admin_controller_index" should exist');
        $this->assertSame('/admin/controller', $indexRoute->getPath());

        $detailRoute = $router->getRouteCollection()->get('admin_controller_detail');
        $this->assertNotNull($detailRoute, 'Route "admin_controller_detail" should exist');
        $this->assertSame('/admin/controller/{entityId}', $detailRoute->getPath());

        // test that routes also exist for the second dashboard
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_controller_index'));
        $this->assertNotNull($router->getRouteCollection()->get('second_admin_controller_detail'));
    }

    public function testAdminDashboardAdvancedRouteOptions(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');
        $route = $router->getRouteCollection()->get('advanced_admin');

        $this->assertNotNull($route, 'Route "advanced_admin" should exist');
        $this->assertSame('/advanced-admin', $route->getPath());
        $this->assertSame('admin.example.com', $route->getHost());
        $this->assertSame(['https'], $route->getSchemes());
        $this->assertSame(['GET', 'HEAD'], $route->getMethods());
        $this->assertSame(['foo' => '.*'], $route->getRequirements());
        $this->assertSame(RouteCompiler::class, $route->getOption('compiler_class'));
        $this->assertTrue($route->getOption('utf8'));
        $this->assertSame('context.getMethod() in ["GET", "HEAD"]', $route->getCondition());

        $defaults = $route->getDefaults();
        $this->assertArrayHasKey('foo', $defaults, 'Existing keys are: '.implode(', ', array_keys($defaults)));
        $this->assertSame('bar', $defaults['foo']);
        $this->assertArrayHasKey('_locale', $defaults, 'Existing keys are: '.implode(', ', array_keys($defaults)));
        $this->assertSame('en', $defaults['_locale']);
        $this->assertArrayHasKey('_format', $defaults, 'Existing keys are: '.implode(', ', array_keys($defaults)));
        $this->assertSame('html', $defaults['_format']);
        $this->assertTrue($defaults['_stateless']);
        $this->assertTrue($defaults['routeCreatedByEasyAdmin']);
        $this->assertArrayHasKey('dashboardControllerFqcn', $defaults, 'Existing keys are: '.implode(', ', array_keys($defaults)));
        $this->assertSame(
            AdvancedOptionsDashboardController::class,
            $defaults['dashboardControllerFqcn']
        );
    }

    public function testCrudControllerRouteOptions(): void
    {
        $client = static::createClient();
        $routes = $client->getContainer()->get('router')->getRouteCollection();

        // class-level options reach the built-in actions and the custom actions that don't override them
        foreach (['index', 'new', 'batch_delete', 'autocomplete', 'render_filters', 'edit', 'delete', 'detail', 'inherited'] as $routeName) {
            $route = $routes->get('admin_route_options_'.$routeName);
            $this->assertNotNull($route, sprintf('Route "admin_route_options_%s" should exist', $routeName));
            $this->assertSame('intranet.example.com', $route->getHost());
            $this->assertSame(['https'], $route->getSchemes());
            $this->assertSame('sales', $route->getDefault('department'));
            $this->assertStringStartsWith(RouteOptionsCrudController::class.'::', $route->getDefault('_controller'), 'The defaults set by EasyAdmin cannot be overridden.');
        }

        $this->assertSame('intranet.example.com', $routes->get('second_admin_route_options_index')->getHost());

        // the class-level 'methods' option is ignored: each CRUD action keeps its own HTTP methods
        $this->assertSame(['GET'], $routes->get('admin_route_options_index')->getMethods());
        $this->assertSame(['GET', 'POST', 'PATCH'], $routes->get('admin_route_options_edit')->getMethods());
        $this->assertSame(['POST'], $routes->get('admin_route_options_delete')->getMethods());
        $this->assertSame(['GET', 'POST'], $routes->get('admin_route_options_inherited')->getMethods());

        // the requirements and defaults defined inline in the route path are kept
        $inheritedRoute = $routes->get('admin_route_options_inherited');
        $this->assertSame('/admin/route-options/inherited/{page}', $inheritedRoute->getPath());
        $this->assertSame('\d+', $inheritedRoute->getRequirement('page'));
        $this->assertSame('1', $inheritedRoute->getDefault('page'));

        // action-level options override the class-level ones
        $exportRoute = $routes->get('admin_route_options_export');
        $this->assertSame('reports.example.com', $exportRoute->getHost());
        $this->assertSame(['https'], $exportRoute->getSchemes());
        $this->assertSame(['GET'], $exportRoute->getMethods());
        $this->assertSame('csv|xlsx', $exportRoute->getRequirement('format'));
        $this->assertSame('request.headers.get("X-Internal") == "1"', $exportRoute->getCondition());

        // except the defaults (and requirements), which are merged with the class-level ones
        $this->assertSame('emea', $exportRoute->getDefault('region'));
        $this->assertSame('sales', $exportRoute->getDefault('department'));

        // CRUD controllers that don't define route options are not restricted
        $route = $routes->get('admin_built_in_action_list');
        $this->assertSame('', $route->getHost());
        $this->assertSame([], $route->getSchemes());
        $this->assertSame('', $route->getCondition());
    }

    public function testCrudControllerRouteOptionsRestrictTheMatchedRequests(): void
    {
        $client = static::createClient();

        $client->request('GET', 'https://intranet.example.com/admin/route-options/inherited');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Inherited Options', $client->getResponse()->getContent());

        $client->request('GET', 'https://www.example.com/admin/route-options/inherited');
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', 'https://www.example.com/admin/route-options');
        $this->assertResponseStatusCodeSame(404);

        // the '?routeName=' forward matches the target route again, so it's restricted too
        $client->request('GET', 'https://www.example.com/admin?routeName=admin_route_options_inherited');
        $this->assertResponseStatusCodeSame(404);

        // the action that overrides the host also has to meet its own requirements and condition
        $client->request('GET', 'https://reports.example.com/admin/route-options/export/csv', server: ['HTTP_X_INTERNAL' => '1']);
        $this->assertResponseIsSuccessful();
        $this->assertSame('Overridden Options: csv', $client->getResponse()->getContent());

        $client->request('GET', 'https://intranet.example.com/admin/route-options/export/csv', server: ['HTTP_X_INTERNAL' => '1']);
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', 'https://reports.example.com/admin/route-options/export/exe', server: ['HTTP_X_INTERNAL' => '1']);
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', 'https://reports.example.com/admin/route-options/export/csv');
        $this->assertResponseStatusCodeSame(404);
    }

    public function testDashboardRestrictionsOfCrudControllers(): void
    {
        $client = static::createClient();
        $routes = $client->getContainer()->get('router')->getRouteCollection();

        // the class-level restriction applies to the built-in actions and to the custom actions that don't override it
        foreach (['index', 'new', 'edit', 'delete', 'batch_delete', 'autocomplete', 'render_filters', 'inherited'] as $routeName) {
            $this->assertNull($routes->get('admin_allowed_dashboards_'.$routeName), sprintf('Route "admin_allowed_dashboards_%s" should not exist', $routeName));
            $this->assertNotNull($routes->get('second_admin_allowed_dashboards_'.$routeName), sprintf('Route "second_admin_allowed_dashboards_%s" should exist', $routeName));
        }

        // a built-in action with its own restriction doesn't get its default route in the other dashboards
        $this->assertNotNull($routes->get('admin_allowed_dashboards_show'));
        $this->assertNull($routes->get('second_admin_allowed_dashboards_show'));
        $this->assertNull($routes->get('admin_allowed_dashboards_detail'));
        $this->assertNull($routes->get('second_admin_allowed_dashboards_detail'));

        // action-level options override the class-level ones
        $this->assertNotNull($routes->get('admin_allowed_dashboards_only_first'));
        $this->assertNull($routes->get('second_admin_allowed_dashboards_only_first'));
        $this->assertNotNull($routes->get('admin_allowed_dashboards_everywhere'));
        $this->assertNotNull($routes->get('second_admin_allowed_dashboards_everywhere'));
        $this->assertNotNull($routes->get('admin_allowed_dashboards_not_in_second'));
        $this->assertNull($routes->get('second_admin_allowed_dashboards_not_in_second'));

        // 'deniedDashboards' at the class level; each option is inherited on its own, so allowing
        // a dashboard in an action doesn't remove the class-level denial of that dashboard
        foreach (['index', 'new', 'edit', 'delete', 'detail', 'batch_delete', 'autocomplete', 'render_filters'] as $routeName) {
            $this->assertNull($routes->get('admin_denied_dashboards_'.$routeName), sprintf('Route "admin_denied_dashboards_%s" should not exist', $routeName));
            $this->assertNotNull($routes->get('second_admin_denied_dashboards_'.$routeName), sprintf('Route "second_admin_denied_dashboards_%s" should exist', $routeName));
        }
        $this->assertNull($routes->get('admin_denied_dashboards_still_denied'));
        $this->assertNull($routes->get('second_admin_denied_dashboards_still_denied'));
        $this->assertNotNull($routes->get('admin_denied_dashboards_not_denied'));
        $this->assertNotNull($routes->get('second_admin_denied_dashboards_not_denied'));

        // 'allowedDashboards: []' allows no dashboard
        foreach ($routes->all() as $routeName => $route) {
            $this->assertStringNotContainsString('no_dashboards', $routeName);
        }

        // the 'allowedControllers' option of the dashboard is checked first and can't be overridden
        $this->assertNull($routes->get('id_alias_admin_allowed_dashboards_everywhere'));
        $this->assertNull($routes->get('advanced_admin_allowed_dashboards_everywhere'));
    }

    public function testDashboardRestrictionsOfCrudControllersRestrictTheMatchedRequests(): void
    {
        $client = static::createClient();

        $client->request('GET', '/second-admin/allowed-dashboards/inherited');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Inherited', $client->getResponse()->getContent());

        $client->request('GET', '/admin/allowed-dashboards/inherited');
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', '/admin/allowed-dashboards');
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', '/admin/allowed-dashboards/only-first');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Only First', $client->getResponse()->getContent());

        $client->request('GET', '/second-admin/allowed-dashboards/only-first');
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', '/admin/denied-dashboards/still-denied');
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', '/admin/denied-dashboards/not-denied');
        $this->assertResponseIsSuccessful();

        $client->request('GET', '/admin/no-dashboards/custom');
        $this->assertResponseStatusCodeSame(404);
        $client->request('GET', '/second-admin/no-dashboards/custom');
        $this->assertResponseStatusCodeSame(404);

        // the query string parameters can't select a CRUD controller that isn't routed in the dashboard:
        // the dashboard index() runs instead (it fails because this app doesn't have its template)
        $client->request('GET', '/admin', [EA::CRUD_CONTROLLER_FQCN => AllowedDashboardsCrudController::class, EA::CRUD_ACTION => 'inherited']);
        $this->assertNotSame('Inherited', $client->getResponse()->getContent());
        $this->assertStringContainsString('page/dashboard.html.twig', urldecode((string) $client->getResponse()->headers->get('X-Debug-Exception')));
    }

    public function testUrlsOfCrudActionsNotRoutedInTheDashboard(): void
    {
        $client = static::createClient();
        $client->getContainer()->get('router')->getRouteCollection();

        /** @var AdminUrlGenerator $urlGenerator */
        $urlGenerator = static::getContainer()->get(AdminUrlGenerator::class);

        $url = $urlGenerator
            ->setDashboard(SecondDashboardController::class)
            ->setController(AllowedDashboardsCrudController::class)
            ->setAction('inherited')
            ->generateUrl();
        $this->assertStringEndsWith('/second-admin/allowed-dashboards/inherited', $url);

        // like for the controllers excluded by 'allowedControllers', the URL points to the dashboard
        $url = $urlGenerator
            ->setDashboard(DashboardController::class)
            ->setController(AllowedDashboardsCrudController::class)
            ->setAction('inherited')
            ->generateUrl();
        $this->assertSame('http://localhost/admin', $url);
    }

    public function testDashboardRouteRestrictionsApplyToAllItsRoutes(): void
    {
        $client = static::createClient();
        $routes = $client->getContainer()->get('router')->getRouteCollection();

        // CRUD routes, a custom CRUD action, an invokable #[AdminRoute] controller and a method #[AdminRoute]
        foreach (['tenant_admin_multiple_route_index', 'tenant_admin_multiple_route_delete', 'tenant_admin_multiple_route_action1', 'tenant_admin_custom_invokable', 'tenant_admin_standalone_action1'] as $routeName) {
            $route = $routes->get($routeName);
            $this->assertNotNull($route, sprintf('Route "%s" should exist', $routeName));
            $this->assertSame('acme|globex', $route->getRequirement('tenant'), $routeName);
            $this->assertSame('{subdomain}.example.com', $route->getHost(), $routeName);
            $this->assertSame('admin|backoffice', $route->getRequirement('subdomain'), $routeName);
            $this->assertSame('admin', $route->getDefault('subdomain'), $routeName);
            $this->assertSame(['https'], $route->getSchemes(), $routeName);
            $this->assertSame('request.headers.get("X-Admin") == "1"', $route->getCondition(), $routeName);
        }

        // the HTTP methods are not inherited: each route keeps its own
        $this->assertSame(['POST'], $routes->get('tenant_admin_multiple_route_delete')->getMethods());

        // the options of #[AdminRoute] win over the ones of the dashboard, except the conditions, which are combined
        $exportRoute = $routes->get('tenant_admin_route_options_export');
        $this->assertSame('reports.example.com', $exportRoute->getHost());
        $this->assertSame('acme|globex', $exportRoute->getRequirement('tenant'));
        $this->assertSame('csv|xlsx', $exportRoute->getRequirement('format'));
        $this->assertSame('(request.headers.get("X-Admin") == "1") and (request.headers.get("X-Internal") == "1")', $exportRoute->getCondition());

        $reportRoute = $routes->get('tenant_admin_tenant_report');
        $this->assertSame(['tenant' => 'acme|globex', 'subdomain' => 'admin|backoffice', 'year' => '\d{4}'], $reportRoute->getRequirements());
        $this->assertSame('(request.headers.get("X-Admin") == "1") and (request.query.has("token"))', $reportRoute->getCondition());

        // the requirements and schemes of #[AdminRoute] replace the ones of the dashboard, even for its placeholders
        $httpReportRoute = $routes->get('tenant_admin_tenant_report_http');
        $this->assertSame('initech', $httpReportRoute->getRequirement('tenant'));
        $this->assertSame(['http'], $httpReportRoute->getSchemes());
        $this->assertSame('{subdomain}.example.com', $httpReportRoute->getHost());
        $this->assertSame('request.headers.get("X-Admin") == "1"', $httpReportRoute->getCondition());

        // the routes of the other dashboards are not affected
        $route = $routes->get('admin_multiple_route_index');
        $this->assertSame('', $route->getHost());
        $this->assertSame([], $route->getSchemes());
        $this->assertSame('', $route->getCondition());
    }

    public function testDashboardRouteRestrictionsRestrictTheMatchedRequests(): void
    {
        $client = static::createClient();
        $adminHeaders = ['HTTP_X_ADMIN' => '1'];

        $client->request('GET', 'https://admin.example.com/tenant-admin/acme', server: $adminHeaders);
        $this->assertResponseIsSuccessful();
        $this->assertSame('Tenant Dashboard', $client->getResponse()->getContent());

        $client->request('GET', 'https://admin.example.com/tenant-admin/acme/multiple-route/action1', server: $adminHeaders);
        $this->assertResponseIsSuccessful();
        $this->assertSame('Custom Action 1', $client->getResponse()->getContent());

        $client->request('GET', 'https://backoffice.example.com/tenant-admin/globex/custom-invokable', server: $adminHeaders);
        $this->assertResponseIsSuccessful();
        $this->assertSame('Invokable Controller Response', $client->getResponse()->getContent());

        // requests rejected by the dashboard route are also rejected by its other routes...
        foreach ([
            'https://admin.example.com/tenant-admin/initech/multiple-route/action1',
            'https://admin.example.com/tenant-admin/ACME/multiple-route/action1',
            'https://www.example.com/tenant-admin/acme/multiple-route/action1',
            'https://admin.example.com/tenant-admin/initech/custom-invokable',
            'https://www.example.com/tenant-admin/acme/custom-invokable',
        ] as $url) {
            $client->request('GET', $url, server: $adminHeaders);
            $this->assertResponseStatusCodeSame(404, $url);
        }

        // ...when the condition is not met...
        $client->request('GET', 'https://admin.example.com/tenant-admin/acme/multiple-route/action1');
        $this->assertResponseStatusCodeSame(404);
        $client->request('GET', 'https://admin.example.com/tenant-admin/acme/custom-invokable');
        $this->assertResponseStatusCodeSame(404);

        // ...and with other schemes
        $client->request('GET', 'http://admin.example.com/tenant-admin/acme/multiple-route/action1', server: $adminHeaders);
        $this->assertResponseRedirects('https://admin.example.com/tenant-admin/acme/multiple-route/action1', 301);

        // the conditions of the dashboard and of the #[AdminRoute] attribute must be both met
        $client->request('GET', 'https://admin.example.com/tenant-admin/acme/tenant-report/2026?token=1', server: $adminHeaders);
        $this->assertResponseIsSuccessful();
        $this->assertSame('Tenant Report: 2026', $client->getResponse()->getContent());

        $client->request('GET', 'https://admin.example.com/tenant-admin/acme/tenant-report/2026?token=1');
        $this->assertResponseStatusCodeSame(404);
        $client->request('GET', 'https://admin.example.com/tenant-admin/initech/tenant-report/2026?token=1', server: $adminHeaders);
        $this->assertResponseStatusCodeSame(404);

        $client->request('GET', 'https://reports.example.com/tenant-admin/acme/route-options/export/csv', server: $adminHeaders + ['HTTP_X_INTERNAL' => '1']);
        $this->assertResponseIsSuccessful();
        $client->request('GET', 'https://reports.example.com/tenant-admin/acme/route-options/export/csv', server: ['HTTP_X_INTERNAL' => '1']);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testDashboardRequirementsWinOverTheInlineOnesOfItsPath(): void
    {
        $client = static::createClient();
        $routes = $client->getContainer()->get('router')->getRouteCollection();

        // as in Symfony, the requirement of the route options overrides the one defined inline in the dashboard path
        $this->assertSame(['region' => 'eu|us'], $routes->get('overridden_admin')->getRequirements());

        // CRUD routes, a custom CRUD action, an invokable #[AdminRoute] controller and a method #[AdminRoute]: their paths
        // start with the dashboard path, but its inline requirement must not replace the one that the dashboard applies
        foreach (['overridden_admin_multiple_route_index', 'overridden_admin_multiple_route_new', 'overridden_admin_multiple_route_action1', 'overridden_admin_custom_invokable', 'overridden_admin_overridden_report_inherited', 'overridden_admin_overridden_report_yearly'] as $routeName) {
            $route = $routes->get($routeName);
            $this->assertNotNull($route, sprintf('Route "%s" should exist', $routeName));
            $this->assertSame('eu|us', $route->getRequirement('region'), $routeName);
        }

        // the requirements that #[AdminRoute] defines in its own options still win over the ones of the dashboard
        $this->assertSame('ap', $routes->get('overridden_admin_overridden_report_own')->getRequirement('region'));

        $client->request('GET', '/overridden-admin/eu');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Overridden Requirement Dashboard', $client->getResponse()->getContent());

        $client->request('GET', '/overridden-admin/us/multiple-route/action1');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Custom Action 1', $client->getResponse()->getContent());

        $client->request('GET', '/overridden-admin/eu/overridden-report/inherited');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Inherited Report: eu', $client->getResponse()->getContent());

        $client->request('GET', '/overridden-admin/ap/overridden-report/own');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Own Report: ap', $client->getResponse()->getContent());

        // values accepted by the inline requirement but rejected by the dashboard route are also rejected by its other routes
        foreach ([
            '/overridden-admin/fr',
            '/overridden-admin/fr/multiple-route',
            '/overridden-admin/fr/multiple-route/new',
            '/overridden-admin/fr/multiple-route/action1',
            '/overridden-admin/fr/custom-invokable',
            '/overridden-admin/fr/overridden-report/inherited',
            '/overridden-admin/fr/overridden-report/yearly/2026',
            '/overridden-admin/eu/overridden-report/own',
        ] as $url) {
            $client->request('GET', $url);
            $this->assertResponseStatusCodeSame(404, $url);
        }
    }

    public function testInlineRequirementsOfRoutePathsAreKept(): void
    {
        $client = static::createClient();
        $routes = $client->getContainer()->get('router')->getRouteCollection();

        // the requirements of the route options are added to the ones defined inline in the dashboard path
        $dashboardRoute = $routes->get('inline_admin');
        $this->assertNotNull($dashboardRoute);
        $this->assertSame(['region' => 'eu|us', 'subdomain' => 'admin|backoffice'], $dashboardRoute->getRequirements());

        // the same happens in #[AdminRoute], for the inline requirements of both its path and the dashboard path
        $reportRoute = $routes->get('inline_admin_inline_report');
        $this->assertNotNull($reportRoute);
        $this->assertSame(['region' => 'eu|us', 'subdomain' => 'admin|backoffice', 'page' => '\d+', 'year' => '\d{4}'], $reportRoute->getRequirements());

        $client->request('GET', 'http://admin.example.com/inline-admin/us');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Inline Requirements Dashboard', $client->getResponse()->getContent());

        $client->request('GET', 'http://admin.example.com/inline-admin/us/inline-report/2026/3');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Inline Report: 2026 3', $client->getResponse()->getContent());

        // values rejected by the inline requirements don't match the routes
        foreach ([
            'http://admin.example.com/inline-admin/asia',
            'http://admin.example.com/inline-admin/asia/inline-report/2026/3',
            'http://admin.example.com/inline-admin/eu/inline-report/2026/last',
        ] as $url) {
            $client->request('GET', $url);
            $this->assertResponseStatusCodeSame(404, $url);
        }
    }

    public function testUrlsOfRoutesThatInheritTheDashboardHost(): void
    {
        $client = static::createClient();
        $client->getContainer()->get('router')->getRouteCollection();

        /** @var AdminUrlGenerator $urlGenerator */
        $urlGenerator = static::getContainer()->get(AdminUrlGenerator::class);

        $url = $urlGenerator
            ->setDashboard(TenantDashboardController::class)
            ->setController(MultipleRouteCrudController::class)
            ->setAction('index')
            ->set('tenant', 'acme')
            ->generateUrl();
        $this->assertSame('https://admin.example.com/tenant-admin/acme/multiple-route', $url);
    }

    public function testEntityIdAliasRoutesAreGenerated(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // custom actions can use the "{id}" placeholder (alias of "{entityId}")
        $safeDeleteRoute = $router->getRouteCollection()->get('admin_multiple_route_safe_delete_id');
        $this->assertNotNull($safeDeleteRoute, 'Route for the "{id}" custom action should exist');
        $this->assertSame('/admin/multiple-route/safe-delete-id/{id}', $safeDeleteRoute->getPath());
        $this->assertSame(['POST'], $safeDeleteRoute->getMethods());

        $detailByIdRoute = $router->getRouteCollection()->get('admin_multiple_route_detail_by_id');
        $this->assertNotNull($detailByIdRoute, 'Route for the "{id}" detail custom action should exist');
        $this->assertSame('/admin/multiple-route/detail-by-id/{id}', $detailByIdRoute->getPath());

        // a built-in 'detail' action can also be overridden with the "{id}" placeholder; this used to
        // throw a RuntimeException because only the literal "{entityId}" placeholder was accepted
        $idDetailRoute = $router->getRouteCollection()->get('admin_id_detail_detail');
        $this->assertNotNull($idDetailRoute, 'Built-in detail action overridden with "{id}" should generate a route');
        $this->assertSame('/admin/id-detail/{id}', $idDetailRoute->getPath());

        // the "{id}" alias is also accepted in the 'routes' option of the #[AdminDashboard] attribute
        // (see IdAliasDashboardController); this used to throw a RuntimeException too
        $dashboardDetailRoute = $router->getRouteCollection()->get('id_alias_admin_multiple_route_detail');
        $this->assertNotNull($dashboardDetailRoute, 'Dashboard-level detail route customized with "{id}" should exist');
        $this->assertSame('/id-alias-admin/multiple-route/{id}', $dashboardDetailRoute->getPath());

        $dashboardEditRoute = $router->getRouteCollection()->get('id_alias_admin_multiple_route_edit');
        $this->assertNotNull($dashboardEditRoute, 'Dashboard-level edit route customized with "{id}" should exist');
        $this->assertSame('/id-alias-admin/multiple-route/{id}/edit', $dashboardEditRoute->getPath());

        // the existing "{entityId}" routes keep working unchanged (BC)
        $action3Route = $router->getRouteCollection()->get('admin_multiple_route_action3');
        $this->assertNotNull($action3Route);
        $this->assertSame('/admin/multiple-route/action3/{entityId}', $action3Route->getPath());
    }

    public function testEntityIdAliasUrlGeneration(): void
    {
        $client = static::createClient();
        // make sure the admin routes (and their cached metadata) are loaded before generating URLs
        $client->getContainer()->get('router')->getRouteCollection();

        /** @var AdminUrlGenerator $urlGenerator */
        $urlGenerator = static::getContainer()->get(AdminUrlGenerator::class);

        // for an "{id}" route, the entity ID set via setEntityId() fills the "{id}" placeholder
        // instead of leaking into the query string as "?entityId=..."
        $url = $urlGenerator
            ->setDashboard(DashboardController::class)
            ->setController(MultipleRouteCrudController::class)
            ->setAction('safeDeleteById')
            ->setEntityId(123)
            ->generateUrl();
        $this->assertStringEndsWith('/admin/multiple-route/safe-delete-id/123', $url);
        $this->assertStringNotContainsString('entityId', $url);

        // the new setId() alias produces the same URL on an "{id}" route... (setId() is called first
        // in the chain because, unlike the other setters, it's defined only on the concrete class)
        $url = $urlGenerator
            ->setId(456)
            ->setDashboard(DashboardController::class)
            ->setController(MultipleRouteCrudController::class)
            ->setAction('safeDeleteById')
            ->generateUrl();
        $this->assertStringEndsWith('/admin/multiple-route/safe-delete-id/456', $url);
        $this->assertStringNotContainsString('entityId', $url);

        // ...and also works on an "{entityId}" route (the built-in 'edit' action), because it sets
        // the canonical "entityId" parameter that fills the "{entityId}" placeholder
        $url = $urlGenerator
            ->setId(789)
            ->setDashboard(DashboardController::class)
            ->setController(MultipleRouteCrudController::class)
            ->setAction('edit')
            ->generateUrl();
        $this->assertStringEndsWith('/admin/multiple-route/789/edit', $url);
        $this->assertStringNotContainsString('entityId', $url);

        // setFragment() can be called at any point of the chain, also after the setters that
        // return the interface, and the fragment is added after the path and the query string
        $url = $urlGenerator
            ->setDashboard(DashboardController::class)
            ->setController(MultipleRouteCrudController::class)
            ->setAction('edit')
            ->setEntityId(123)
            ->setFragment('tab-inventory')
            ->generateUrl();
        $this->assertStringEndsWith('/admin/multiple-route/123/edit#tab-inventory', $url);

        // on an "{id}" route, the entity ID wins over an "id" parameter (e.g. one that comes from
        // the query string of the current request)
        $url = $urlGenerator
            ->setDashboard(IdAliasDashboardController::class)
            ->setController(MultipleRouteCrudController::class)
            ->setAction('edit')
            ->set('id', 999)
            ->setEntityId(123)
            ->generateUrl();
        $this->assertStringEndsWith('/id-alias-admin/multiple-route/123/edit', $url);
    }

    public function testEntityIdAliasResolvesTheEntity(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = $container->get(EntityManagerInterface::class);

        // the test app uses an in-memory SQLite database with no schema, so create it on the fly
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($metadata);

        $entity = new AdminRouteTestEntity();
        $entity->setName('Entity 1');
        $entityManager->persist($entity);
        $entityManager->flush();

        // request a custom action whose route uses the "{id}" placeholder: EasyAdmin must load the
        // entity from the "id" route parameter and expose it through AdminContext::getEntity()
        $client->request('GET', sprintf('/admin/multiple-route/detail-by-id/%d', $entity->getId()));

        $this->assertResponseIsSuccessful();
        $this->assertSame(
            sprintf('Detail by id: %d:Entity 1', $entity->getId()),
            $client->getResponse()->getContent()
        );
    }

    public function testEntityIdAliasCatchAllDetailRouteIsSortedLast(): void
    {
        $client = static::createClient();
        $router = $client->getContainer()->get('router');

        // when a dashboard customizes the 'detail' route path with the "{id}" alias (see
        // IdAliasDashboardController), the resulting route is still a catch-all pattern, so it must
        // be registered after the routes of the rest of the actions to not shadow them
        $multipleRouteRouteNames = [];
        foreach (array_keys($router->getRouteCollection()->all()) as $name) {
            if (str_starts_with($name, 'id_alias_admin_multiple_route_')) {
                $multipleRouteRouteNames[] = $name;
            }
        }

        $this->assertNotEmpty($multipleRouteRouteNames);
        $this->assertSame(
            'id_alias_admin_multiple_route_detail',
            end($multipleRouteRouteNames),
            'The catch-all detail route ("/{id}") must be the last route of its CRUD controller'
        );

        // since the catch-all detail route is registered last, the URL of a custom action
        // matches the custom action route instead of the detail route with id = 'action1'
        $client->request('GET', '/id-alias-admin/multiple-route/action1');
        $this->assertResponseIsSuccessful();
        $this->assertSame('Custom Action 1', $client->getResponse()->getContent());
    }
}
