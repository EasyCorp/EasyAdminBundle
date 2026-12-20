<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Tests that each user gets the fields and actions of their own permissions when the
 * same kernel serves the requests of many users (FrankenPHP worker mode, RoadRunner, Swoole).
 */
final class LongRunningProcessUserTest extends AbstractCrudTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return CategoryCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return SecuredDashboardController::class;
    }

    public function testPermissionsOfOneUserDoNotLeakToTheNextUser(): void
    {
        CategoryFactory::createMany(3);
        $indexUrl = $this->generateIndexUrl();

        // the first request runs on a new kernel, as in a PHP process that serves a single request
        $expectedPageOfUser = $this->getPageContents($this->requestAs('user', $indexUrl));
        static::assertNotContains('Active With No Permission', $expectedPageOfUser['columns']);
        static::assertNotContains(CategoryCrudController::ACTION_ADMIN_ONLY, $expectedPageOfUser['actions']);

        // keep the same kernel (and its services) for the next requests, as a worker does
        $this->client->disableReboot();

        $pageOfSuperAdmin = $this->getPageContents($this->requestAs('super_admin', $indexUrl));
        static::assertContains('Active With No Permission', $pageOfSuperAdmin['columns']);
        static::assertContains(CategoryCrudController::ACTION_ADMIN_ONLY, $pageOfSuperAdmin['actions']);

        static::assertSame($expectedPageOfUser, $this->getPageContents($this->requestAs('user', $indexUrl)));
        static::assertSame($pageOfSuperAdmin, $this->getPageContents($this->requestAs('super_admin', $indexUrl)));
    }

    private function requestAs(string $username, string $url): Crawler
    {
        // each user is a different browser: without this, the session of the previous user is sent too
        $this->client->getCookieJar()->clear();

        $crawler = $this->client->request('GET', $url, [], [], ['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => '1234']);
        static::assertResponseIsSuccessful();

        return $crawler;
    }

    /**
     * @return array{columns: list<string>, actions: list<string>, links: list<string>}
     */
    private function getPageContents(Crawler $crawler): array
    {
        return [
            'columns' => $crawler->filter('table.datagrid thead th')->each(static fn (Crawler $th): string => trim($th->text())),
            'actions' => $crawler->filter('[data-action-name]')->extract(['data-action-name']),
            'links' => $crawler->filter('[href]')->extract(['href']),
        ];
    }
}
