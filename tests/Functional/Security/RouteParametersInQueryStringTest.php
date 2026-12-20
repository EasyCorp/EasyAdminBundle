<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\BlogPostCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Dashboard\LocalePlaceholderDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Dashboard\SecondDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The dashboard, the CRUD controller and the values of the route placeholders (e.g.
 * "{_locale}") are the ones that the router resolved for the current request. A link
 * to the backend that includes them in its query string must not change where the
 * URLs of the linked page point to.
 */
final class RouteParametersInQueryStringTest extends AbstractCrudTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // in some Symfony versions, the router has no locale until the first request is handled,
        // but these tests generate the URLs of a dashboard with a '{_locale}' placeholder before
        static::getContainer()->get('router')->getContext()->setParameter('_locale', 'en');
    }

    protected function getControllerFqcn(): string
    {
        return CategoryCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    /**
     * @param array<string, mixed> $queryParameters
     */
    #[DataProvider('provideDashboardsAndQueryParameters')]
    public function testUrlsOfTheIndexPagePointToTheCurrentController(string $dashboardFqcn, array $queryParameters): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl(null, $dashboardFqcn).'?'.http_build_query($queryParameters));

        static::assertResponseIsSuccessful();
        // assets/js/app.js loads this URL and inserts its response in the page as HTML
        static::assertSame($this->generateFilterRenderUrl($dashboardFqcn), $crawler->filter('.action-filters-button')->attr('data-href'));
        static::assertSame($this->getCrudUrl(Action::INDEX, null, ['page' => '1'], $dashboardFqcn), $crawler->filter('form.form-action-search')->attr('action'));
    }

    /**
     * @param array<string, mixed> $queryParameters
     */
    #[DataProvider('provideDashboardsAndQueryParameters')]
    public function testFiltersFormIsSubmittedToTheIndexPageOfTheCurrentController(string $dashboardFqcn, array $queryParameters): void
    {
        $crawler = $this->client->request('GET', $this->generateFilterRenderUrl($dashboardFqcn).'?'.http_build_query($queryParameters));

        static::assertResponseIsSuccessful();
        static::assertSame($this->generateIndexUrl(null, $dashboardFqcn), $crawler->filter('form[name="filters"]')->attr('action'));
    }

    public static function provideDashboardsAndQueryParameters(): iterable
    {
        $dashboards = [
            'dashboard' => DashboardController::class,
            'multilingual dashboard' => LocalePlaceholderDashboardController::class,
        ];

        foreach ($dashboards as $dashboardName => $dashboardFqcn) {
            yield $dashboardName.', another CRUD controller' => [$dashboardFqcn, [EA::CRUD_CONTROLLER_FQCN => BlogPostCrudController::class]];
            yield $dashboardName.', unknown CRUD controller' => [$dashboardFqcn, [EA::CRUD_CONTROLLER_FQCN => 'x']];
            yield $dashboardName.', another dashboard' => [$dashboardFqcn, [EA::DASHBOARD_CONTROLLER_FQCN => SecondDashboardController::class]];
            yield $dashboardName.', unknown dashboard' => [$dashboardFqcn, [EA::DASHBOARD_CONTROLLER_FQCN => 'x']];
            yield $dashboardName.', another locale' => [$dashboardFqcn, ['_locale' => 'es']];
            // without a route for the CRUD controller, the URL is the one of the dashboard, where the
            // locale would be the rest of the path (e.g. '/admin/{_locale}' -> '/admin/en/category/autocomplete')
            // special parameters of the Symfony URL generator: the first one would add 'routeName' to the query
            // string of the generated URLs, which redirects them to that route
            yield $dashboardName.', query string of the URL generator' => [$dashboardFqcn, ['_query' => ['routeName' => 'admin_category_autocomplete']]];
            yield $dashboardName.', invalid query string of the URL generator' => [$dashboardFqcn, ['_query' => 'x']];
            yield $dashboardName.', fragment of the URL generator' => [$dashboardFqcn, ['_fragment' => 'x']];
            yield $dashboardName.', unknown CRUD controller and locale with slashes' => [$dashboardFqcn, [EA::CRUD_CONTROLLER_FQCN => 'x', '_locale' => 'en/category/autocomplete']];
        }
    }
}
