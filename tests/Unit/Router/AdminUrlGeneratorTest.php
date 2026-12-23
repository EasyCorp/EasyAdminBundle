<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Router;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\CacheKey;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\DashboardContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\RequestContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\DashboardControllerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Router\AdminRouteGeneratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Provider\AdminContextProvider;
use EasyCorp\Bundle\EasyAdminBundle\Registry\AdminControllerRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\CacheItem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouteCollection;

final class AdminUrlGeneratorTest extends KernelTestCase
{
    private RequestStack $requestStack;

    public function testGenerateEmptyUrl(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        // the foo=bar query params come from the current request (defined in the mock of the setUp() method)
        $this->assertSame('http://localhost/admin?foo=bar', $adminUrlGenerator->generateUrl());
    }

    public function testGetRouteParameters(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $this->assertSame('bar', $adminUrlGenerator->get('foo'));
        $this->assertNull($adminUrlGenerator->get('this_query_param_does_not_exist'));
    }

    public function testSetRouteParameters(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->set('foo', 'not_bar');
        $this->assertSame('http://localhost/admin?foo=not_bar', $adminUrlGenerator->generateUrl());
    }

    public function testNullParameters(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->set('param1', null);
        $adminUrlGenerator->set('param2', 'null');
        $this->assertSame('http://localhost/admin?foo=bar&param2=null', $adminUrlGenerator->generateUrl());
    }

    public function testSetAll(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setAll(['foo1' => 'bar1', 'foo2' => 'bar2']);
        $this->assertSame('http://localhost/admin?foo=bar&foo1=bar1&foo2=bar2', $adminUrlGenerator->generateUrl());
    }

    public function testUnsetAll(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->set('foo1', 'bar1');
        $adminUrlGenerator->unsetAll();
        $this->assertSame('http://localhost/admin', $adminUrlGenerator->generateUrl());
    }

    public function testUnsetAllExcept(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setAll(['foo1' => 'bar1', 'foo2' => 'bar2', 'foo3' => 'bar3', 'foo4' => 'bar4']);
        $adminUrlGenerator->unsetAllExcept('foo3', 'foo2');
        $this->assertSame('http://localhost/admin?foo2=bar2&foo3=bar3', $adminUrlGenerator->generateUrl());
    }

    public function testParametersAreSorted(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setAll(['1_foo' => 'bar', 'a_foo' => 'bar', '2_foo' => 'bar']);
        $this->assertSame('http://localhost/admin?1_foo=bar&2_foo=bar&a_foo=bar&foo=bar', $adminUrlGenerator->generateUrl());

        $adminUrlGenerator->setAll(['2_foo' => 'bar', 'a_foo' => 'bar', '1_foo' => 'bar']);
        $this->assertSame('http://localhost/admin?1_foo=bar&2_foo=bar&a_foo=bar&foo=bar', $adminUrlGenerator->generateUrl());

        $adminUrlGenerator->setAll(['a_foo' => 'bar', '2_foo' => 'bar', '1_foo' => 'bar']);
        $this->assertSame('http://localhost/admin?1_foo=bar&2_foo=bar&a_foo=bar&foo=bar', $adminUrlGenerator->generateUrl());
    }

    public function testUrlParametersDontAffectOtherUrls(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->set('page', '1');
        $adminUrlGenerator->set('sort', ['id' => 'ASC']);
        $this->assertSame('http://localhost/admin?foo=bar&page=1&sort%5Bid%5D=ASC', $adminUrlGenerator->generateUrl());

        $this->assertSame('http://localhost/admin?foo=bar', $adminUrlGenerator->generateUrl());

        $adminUrlGenerator->set('page', '2');
        $this->assertSame('http://localhost/admin?foo=bar&page=2', $adminUrlGenerator->generateUrl());
        $this->assertNull($adminUrlGenerator->get('sort'));
    }

    public function testParametersOfTheCurrentRouteAreNotInheritedFromQueryString(): void
    {
        // what the router resolved for the current request (the dashboard, the CRUD controller, the
        // action, the entity ID and the values of the route placeholders) can't be replaced by the
        // query string; otherwise, a crafted link could point the URLs of the page to any other path
        $currentRouteParameters = [
            EA::DASHBOARD_CONTROLLER_FQCN => 'App\Controller\Admin\DashboardController',
            EA::CRUD_CONTROLLER_FQCN => 'App\Controller\Admin\SomeCrudController',
            EA::CRUD_ACTION => Action::DETAIL,
            EA::ENTITY_ID => '5',
            '_locale' => 'en',
            'tenant' => 'acme',
        ];
        $adminUrlGenerator = $this->getAdminUrlGenerator(
            requestQueryParameters: [
                'foo' => 'bar',
                EA::DASHBOARD_CONTROLLER_FQCN => 'App\Controller\Admin\CustomHtmlAttributeDashboardController',
                EA::CRUD_CONTROLLER_FQCN => 'App\Controller\Admin\OtherCrudController',
                EA::CRUD_ACTION => 'autocomplete',
                EA::ENTITY_ID => '99',
                '_locale' => 'en/other/path',
                'tenant' => 'other/path',
            ],
            requestAttributes: [...$currentRouteParameters, '_route_params' => $currentRouteParameters],
        );

        $this->assertSame('App\Controller\Admin\DashboardController', $adminUrlGenerator->get(EA::DASHBOARD_CONTROLLER_FQCN));
        $this->assertSame('App\Controller\Admin\SomeCrudController', $adminUrlGenerator->get(EA::CRUD_CONTROLLER_FQCN));
        $this->assertSame(Action::DETAIL, $adminUrlGenerator->get(EA::CRUD_ACTION));
        $this->assertSame('5', $adminUrlGenerator->get(EA::ENTITY_ID));
        $this->assertNull($adminUrlGenerator->get('_locale'));
        $this->assertNull($adminUrlGenerator->get('tenant'));
        $this->assertSame('http://localhost/admin?entityId=5&foo=bar', $adminUrlGenerator->generateUrl());

        // the dashboard, the CRUD controller and the locale are never read from the query string,
        // even if the current route doesn't define them
        $adminUrlGenerator = $this->getAdminUrlGenerator(requestQueryParameters: [
            'foo' => 'bar',
            EA::DASHBOARD_CONTROLLER_FQCN => 'App\Controller\Admin\CustomHtmlAttributeDashboardController',
            EA::CRUD_CONTROLLER_FQCN => 'App\Controller\Admin\OtherCrudController',
            '_locale' => 'en/other/path',
        ]);
        $this->assertNull($adminUrlGenerator->get(EA::DASHBOARD_CONTROLLER_FQCN));
        $this->assertNull($adminUrlGenerator->get(EA::CRUD_CONTROLLER_FQCN));
        $this->assertSame('http://localhost/admin?foo=bar', $adminUrlGenerator->generateUrl());

        // setting them explicitly is still possible
        $this->assertSame('http://localhost/admin?_locale=es&foo=bar&tenant=acme', $adminUrlGenerator->set('_locale', 'es')->set('tenant', 'acme')->generateUrl());
        $this->assertSame('http://localhost/custom_html_attribute_admin?foo=bar', $adminUrlGenerator->setDashboard('App\Controller\Admin\CustomHtmlAttributeDashboardController')->generateUrl());
    }

    public function testRouteParametersDontLeakToNextUrl(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        // generating a URL for a custom route (the linkToRoute() code path) must reset the
        // internal state so its parameters don't leak into the next URL generated in the
        // same request; otherwise the following CRUD URLs lose their filters/page/sort
        $adminUrlGenerator->setRoute('some_route', ['key' => 'value']);
        $adminUrlGenerator->generateUrl();

        $this->assertSame('http://localhost/admin?foo=bar', $adminUrlGenerator->generateUrl());
        $this->assertNull($adminUrlGenerator->get(EA::ROUTE_NAME));
    }

    public function testDashboardLinkDoesNotLeakStateToNextUrl(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        // this is how menu items created with linkToDashboard() generate their URL
        $this->assertSame('http://localhost/admin', $adminUrlGenerator->unsetAll()->generateUrl());

        $this->assertSame('bar', $adminUrlGenerator->get('foo'));
        $this->assertNull($adminUrlGenerator->get(EA::ROUTE_NAME));
    }

    public function testAdminRouteDoesNotLeakStateToNextUrl(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator(adminRoutes: ['admin_custom_form_page' => []]);

        // this is how menu items created with linkToRoute() generate their URL
        // when the route is one of the routes generated by EasyAdmin
        $adminUrlGenerator->unsetAll()->setRoute('admin_custom_form_page');
        $this->assertSame('http://localhost/admin/custom-page-with-form', $adminUrlGenerator->generateUrl());

        $this->assertSame('bar', $adminUrlGenerator->get('foo'));
        $this->assertNull($adminUrlGenerator->get(EA::ROUTE_NAME));
    }

    public function testExplicitDashboardController(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setDashboard('App\Controller\Admin\CustomHtmlAttributeDashboardController');
        $this->assertSame('http://localhost/custom_html_attribute_admin?foo=bar', $adminUrlGenerator->generateUrl());
    }

    public function testUnknownExplicitDashboardController(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The given "ThisDashboardControllerDoesNotExist" class is not a valid Dashboard controller. Make sure it extends from "'.AbstractDashboardController::class.'" or implements "'.DashboardControllerInterface::class.'".');

        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setDashboard('ThisDashboardControllerDoesNotExist');
        $adminUrlGenerator->generateUrl();
    }

    public function testDefaultCrudAction(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setController('FooController');
        $this->assertSame('http://localhost/admin?foo=bar', $adminUrlGenerator->generateUrl());

        $adminUrlGenerator->setController('FooController');
        $adminUrlGenerator->setAction(Action::NEW);
        $this->assertSame('http://localhost/admin?foo=bar', $adminUrlGenerator->generateUrl());
    }

    public function testControllerParameterRemovesRouteParameters(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setController('App\Controller\Admin\SomeCrudController');
        $this->assertNull($adminUrlGenerator->get(EA::ROUTE_NAME));
        $this->assertNull($adminUrlGenerator->get(EA::ROUTE_PARAMS));

        $adminUrlGenerator->setRoute('some_route', ['key' => 'value']);
        $adminUrlGenerator->setController('App\Controller\Admin\SomeCrudController');
        $this->assertNull($adminUrlGenerator->get(EA::ROUTE_NAME));
        $this->assertNull($adminUrlGenerator->get(EA::ROUTE_PARAMS));
    }

    public function testActionParameterRemovesRouteParameters(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setAction(Action::INDEX);
        $this->assertNull($adminUrlGenerator->get(EA::ROUTE_NAME));
        $this->assertNull($adminUrlGenerator->get(EA::ROUTE_PARAMS));

        $adminUrlGenerator->setRoute('some_route', ['key' => 'value']);
        $adminUrlGenerator->setAction(Action::INDEX);
        $this->assertNull($adminUrlGenerator->get(EA::ROUTE_NAME));
        $this->assertNull($adminUrlGenerator->get(EA::ROUTE_PARAMS));
    }

    public function testRouteParametersRemoveOtherParameters(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setRoute('some_route', ['key' => 'value']);
        $this->assertNull($adminUrlGenerator->get(EA::CRUD_CONTROLLER_FQCN));

        $adminUrlGenerator->setController('App\Controller\Admin\SomeCrudController');
        $adminUrlGenerator->set('foo', 'bar');
        $adminUrlGenerator->setRoute('some_route', ['key' => 'value']);

        $this->assertNull($adminUrlGenerator->get(EA::CRUD_CONTROLLER_FQCN));
        $this->assertNull($adminUrlGenerator->get('foo'));
    }

    public function testNoReferrerByDefault(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $this->assertStringNotContainsString('referrer', $adminUrlGenerator->generateUrl());
    }

    public function testRelativeUrls(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->set('foo1', 'bar1');
        $adminUrlGenerator->setController('App\Controller\Admin\SomeCrudController');
        $this->assertSame('http://localhost/admin?foo=bar&foo1=bar1', $adminUrlGenerator->generateUrl());
    }

    public function testFragment(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setFragment('tab-1');
        $this->assertSame('http://localhost/admin?foo=bar#tab-1', $adminUrlGenerator->generateUrl());

        $this->assertSame('http://localhost/admin?foo=bar', $adminUrlGenerator->generateUrl(), 'The fragment must not leak to the next URL.');

        $adminUrlGenerator->set('_fragment', 'tab-1');
        $this->assertSame('http://localhost/admin?foo=bar#tab-1', $adminUrlGenerator->generateUrl());
    }

    public function testFragmentInRelativeUrls(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator(absoluteUrls: false);

        $adminUrlGenerator->setFragment('tab-1');
        $this->assertSame('/admin?foo=bar#tab-1', $adminUrlGenerator->generateUrl());
    }

    public function testEmptyFragmentIsNotAddedToUrl(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setFragment('tab-1')->setFragment('');
        $this->assertSame('http://localhost/admin?foo=bar', $adminUrlGenerator->generateUrl());
    }

    public function testUnsetAllRemovesFragment(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setFragment('tab-1')->unsetAll();
        $this->assertSame('http://localhost/admin', $adminUrlGenerator->generateUrl());
    }

    public function testFragmentSetAfterAdminRoute(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator(adminRoutes: ['admin_custom_form_page' => []]);

        $adminUrlGenerator->setRoute('admin_custom_form_page')->setFragment('tab-1');
        $this->assertSame('http://localhost/admin/custom-page-with-form#tab-1', $adminUrlGenerator->generateUrl());

        $adminUrlGenerator->setRoute('admin_custom_form_page', ['_fragment' => 'tab-1'])->setFragment('tab-2');
        $this->assertSame('http://localhost/admin/custom-page-with-form#tab-2', $adminUrlGenerator->generateUrl());

        $adminUrlGenerator->setRoute('admin_custom_form_page', ['_fragment' => 'tab-1'])->setFragment('');
        $this->assertSame('http://localhost/admin/custom-page-with-form', $adminUrlGenerator->generateUrl());

        $adminUrlGenerator->setRoute('admin_custom_form_page', ['_fragment' => 'tab-1']);
        $this->assertSame('http://localhost/admin/custom-page-with-form#tab-1', $adminUrlGenerator->generateUrl());
    }

    public function testFragmentSetAfterNonAdminRoute(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->setRoute('some_route', ['key' => 'value'])->setFragment('tab-1');
        $this->assertSame('http://localhost/admin?routeName=some_route&routeParams%5Bkey%5D=value#tab-1', $adminUrlGenerator->generateUrl());
    }

    public function testRouteRemovesFragmentSetBefore(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator(adminRoutes: ['admin_custom_form_page' => []]);

        $adminUrlGenerator->setFragment('tab-1')->setRoute('admin_custom_form_page');
        $this->assertSame('http://localhost/admin/custom-page-with-form', $adminUrlGenerator->generateUrl());

        $adminUrlGenerator->setFragment('tab-1')->setRoute('some_route');
        $this->assertSame('http://localhost/admin?routeName=some_route', $adminUrlGenerator->generateUrl());
    }

    public function testUnfinishedUrlDoesNotLeakQueryParametersToNextRequest(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();
        $this->startNewRequest(['page' => '3', 'sort' => ['id' => 'DESC']]);

        $this->startUrlThatIsNeverGenerated($adminUrlGenerator);

        // long-running runtimes (FrankenPHP worker mode, RoadRunner, Swoole) keep the services
        // that hold a URL generator, so the same instance serves the next request
        $this->startNewRequest();

        $url = $adminUrlGenerator->setController('App\Controller\Admin\SomeCrudController')->generateUrl();
        $this->assertSame('http://localhost/admin', $url);
    }

    public function testUnfinishedUrlDoesNotLeakDashboardToNextRequest(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();
        $this->startNewRequest(['page' => '3']);

        $this->startUrlThatIsNeverGenerated($adminUrlGenerator);

        $this->startNewRequest(dashboardRouteName: 'custom_html_attribute_admin');

        // unsetAll() removes the route parameters, but not the dashboard of the URL
        $url = $adminUrlGenerator->unsetAll()->setController('App\Controller\Admin\SomeCrudController')->generateUrl();
        $this->assertSame('http://localhost/custom_html_attribute_admin', $url);
    }

    public function testUrlStartedInMainRequestCanBeFinishedInSubRequest(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();

        $adminUrlGenerator->set('foo1', 'bar1');
        $this->requestStack->push($this->createAdminRequest(['sub' => 'request'], 'admin'));

        $this->assertSame('http://localhost/admin?foo=bar&foo1=bar1', $adminUrlGenerator->generateUrl());
    }

    public function testUrlCanBeBuiltInSeveralStepsWithoutRequest(): void
    {
        $adminUrlGenerator = $this->getAdminUrlGenerator();
        $this->requestStack->pop();

        $adminUrlGenerator->setDashboard('App\Controller\Admin\DashboardController');
        $adminUrlGenerator->set('foo1', 'bar1');
        $adminUrlGenerator->set('foo2', 'bar2');

        $this->assertSame('http://localhost/admin?foo1=bar1&foo2=bar2', $adminUrlGenerator->generateUrl());
    }

    private function startUrlThatIsNeverGenerated(AdminUrlGeneratorInterface $adminUrlGenerator): void
    {
        try {
            $adminUrlGenerator->setController('App\Controller\Admin\SomeCrudController')->set('object', new \stdClass());
            $this->fail('Objects that are not stringable must be rejected as route parameters.');
        } catch (\InvalidArgumentException) {
        }
    }

    /**
     * @param array<string, mixed> $query
     */
    private function startNewRequest(array $query = [], string $dashboardRouteName = 'admin'): void
    {
        $this->requestStack->pop();
        $this->requestStack->push($this->createAdminRequest($query, $dashboardRouteName));
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $attributes the attributes of the request (e.g. the parameters of its route)
     */
    private function createAdminRequest(array $query, string $dashboardRouteName, bool $absoluteUrls = true, array $attributes = []): Request
    {
        $dashboardDto = Dashboard::new()->getAsDto();
        $dashboardDto->setRouteName($dashboardRouteName);
        $dashboardDto->setAbsoluteUrls($absoluteUrls);

        $adminContext = AdminContext::forTesting(
            requestContext: RequestContext::forTesting(new Request($query, attributes: $attributes)),
            dashboardContext: DashboardContext::forTesting($dashboardDto),
        );

        return new Request(query: $query, attributes: [EA::CONTEXT_REQUEST_ATTRIBUTE => $adminContext]);
    }

    /**
     * @param array<string, array<string, mixed>> $adminRoutes            the routes generated by EasyAdmin, indexed by route name
     * @param array<string, mixed>                $requestQueryParameters the query string parameters of the current request
     * @param array<string, mixed>                $requestAttributes      the attributes of the current request (e.g. the parameters of its route)
     */
    private function getAdminUrlGenerator(bool $absoluteUrls = true, array $adminRoutes = [], array $requestQueryParameters = ['foo' => 'bar'], array $requestAttributes = []): AdminUrlGeneratorInterface
    {
        self::bootKernel();

        $this->requestStack = new RequestStack();
        $this->requestStack->push($this->createAdminRequest($requestQueryParameters, 'admin', $absoluteUrls, $requestAttributes));

        $adminContextProvider = new AdminContextProvider($this->requestStack);

        $registryCache = new ArrayAdapter();
        $item = $registryCache->getItem(CacheKey::DASHBOARD_FQCN_TO_ROUTE);
        $item->set([
            'App\Controller\Admin\DashboardController' => 'admin',
            'App\Controller\Admin\CustomHtmlAttributeDashboardController' => 'custom_html_attribute_admin',
        ]);
        $registryCache->save($item);

        $adminControllers = new AdminControllerRegistry($registryCache);

        $router = self::getContainer()->get('router');

        $adminRouteGenerator = $this->createMock(AdminRouteGeneratorInterface::class);
        $adminRouteGenerator->method('generateAll')->willReturn(new RouteCollection());
        $adminRouteGenerator->method('findRouteName')->willReturn(null);

        $cacheItem = new CacheItem();
        $cacheItem->set($adminRoutes);
        $cacheMock = $this->createMock(CacheItemPoolInterface::class);
        $cacheMock->method('getItem')->willReturn($cacheItem);
        $cacheMock->method('save')->willReturn(true);

        return new AdminUrlGenerator($adminContextProvider, $router, $adminControllers, $adminRouteGenerator, $cacheMock, $this->requestStack);
    }
}
