<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Default\Dashboard;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Pagination\SmallPageSizeCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Tests that the links of the index page don't carry anything from previous requests
 * when the same kernel serves many requests (FrankenPHP worker mode, RoadRunner, Swoole).
 */
final class LongRunningProcessIndexTest extends AbstractCrudTestCase
{
    protected function getControllerFqcn(): string
    {
        return CategoryCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    public function testIndexLinksDoNotCarryParametersOfPreviousRequests(): void
    {
        CategoryFactory::createMany(30);

        $indexUrl = $this->generateIndexUrl();
        $otherIndexUrl = $this->getCrudUrl('index', null, ['page' => 2, 'sort' => ['name' => 'DESC']], null, SmallPageSizeCrudController::class);
        $otherSearchUrl = $this->generateIndexUrl('category', null, SmallPageSizeCrudController::class);
        $missingEntityUrl = $this->generateDetailUrl(\PHP_INT_MAX, null, SmallPageSizeCrudController::class);

        // the first request runs on a new kernel, as in a PHP process that serves a single request
        $expectedLinks = $this->getLinks($this->client->request('GET', $indexUrl));
        static::assertResponseIsSuccessful();
        static::assertNotEmpty($expectedLinks);

        // keep the same kernel (and its services) for the next requests, as a worker does
        $this->client->disableReboot();

        $this->client->request('GET', $otherIndexUrl);
        static::assertResponseIsSuccessful();
        static::assertSelectorTextSame('.page-item.active .page-link', '2');

        $this->client->request('GET', $otherSearchUrl);
        static::assertResponseIsSuccessful();

        $this->client->request('GET', $missingEntityUrl);
        static::assertResponseStatusCodeSame(404);

        $links = $this->getLinks($this->client->request('GET', $indexUrl));
        static::assertResponseIsSuccessful();
        static::assertSame($expectedLinks, $links);
    }

    /**
     * @return list<string>
     */
    private function getLinks(Crawler $crawler): array
    {
        return array_merge(
            $crawler->filter('[href]')->extract(['href']),
            $crawler->filter('[action]')->extract(['action']),
            $crawler->filter('[formaction]')->extract(['formaction']),
        );
    }
}
