<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Exception\ForbiddenActionException;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\ActionPermissions\RemovedActionsCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Checks that removing a custom action (or replacing it by another action) only
 * hides it: its permission and its disabled state are still enforced when the URL
 * of the controller method or route that it was linked to is requested.
 */
final class RemovedActionAccessTest extends AbstractCrudTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return RemovedActionsCategoryCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return SecuredDashboardController::class;
    }

    #[DataProvider('provideRemovedActionAccess')]
    public function testRemovedActionUrlAccess(string $crudActionName, bool $withEntity, string $username, bool $isGranted): void
    {
        $entityId = $withEntity ? CategoryFactory::createOne()->getId() : null;

        if (!$isGranted) {
            $this->expectException(ForbiddenActionException::class);
            $this->client->catchExceptions(false);
        }

        $this->requestAs($username, 'GET', $this->getCrudUrl($crudActionName, $entityId));

        static::assertResponseIsSuccessful();
    }

    public static function provideRemovedActionAccess(): \Generator
    {
        yield 'removed action with a permission, denied' => ['approveCategory', true, 'user', false];
        yield 'removed action with a permission, granted' => ['approveCategory', true, 'admin', true];
        yield 'removed and disabled action, denied even to super admins' => ['archiveCategory', true, 'super_admin', false];
        yield 'removed action without restrictions stays reachable' => ['previewCategory', true, 'user', true];
        yield 'removed action does not grant the method that another action restricts' => ['publishCategory', true, 'user', false];
        yield 'method also linked from an action that is not removed, granted' => ['publishCategory', true, 'admin', true];
        yield 'method that an updated action was linked to, denied' => ['featureCategory', true, 'user', false];
        yield 'method that an updated action was linked to, granted' => ['featureCategory', true, 'admin', true];
        yield 'method that an updated action is linked to, denied' => ['highlightCategory', true, 'user', false];
        yield 'method that an updated action is linked to, granted' => ['highlightCategory', true, 'admin', true];
        yield 'removed action that uses linkToRoute(), denied' => ['sendReport', false, 'user', false];
        yield 'removed action that uses linkToRoute(), granted' => ['sendReport', false, 'admin', true];
        yield 'action removed from an action group, denied' => ['exportCategoriesAsXml', false, 'user', false];
        yield 'action removed from an action group, granted' => ['exportCategoriesAsXml', false, 'admin', true];
        yield 'action of a removed action group, denied' => ['importCategories', false, 'user', false];
        yield 'action of a removed action group, granted' => ['importCategories', false, 'admin', true];
        yield 'action kept in an action group without restrictions stays reachable' => ['exportCategories', false, 'user', true];
    }

    public function testRemovedActionsAreNotRendered(): void
    {
        CategoryFactory::createOne();

        $crawler = $this->requestAs('admin', 'GET', $this->generateIndexUrl());

        static::assertResponseIsSuccessful();
        static::assertCount(0, $crawler->filter('[data-action-name="approve"]'));
        static::assertCount(0, $crawler->filter('[data-action-name="exportXml"]'));
        static::assertCount(0, $crawler->filter('[data-action-name="importCsv"]'));
        static::assertCount(1, $crawler->filter('[data-action-name="exportCsv"]'));
    }

    private function requestAs(string $username, string $method, string $url): Crawler
    {
        return $this->client->request($method, $url, [], [], ['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => '1234']);
    }
}
