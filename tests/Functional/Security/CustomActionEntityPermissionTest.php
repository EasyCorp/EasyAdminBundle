<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Exception\ForbiddenActionException;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\CreationDeniedCustomActionCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\EntityPermissionCustomActionCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;

/**
 * The entities denied by Crud::setEntityPermission() have no instance in the admin
 * context. The permission of a custom entity action must not be voted with that missing
 * instance (a NULL subject, which voters grant to let users create entities), so these
 * actions can't be run on the entities that the entity permission denies.
 */
final class CustomActionEntityPermissionTest extends AbstractCrudTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return EntityPermissionCustomActionCategoryCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return SecuredDashboardController::class;
    }

    #[TestWith(['archiveCategory', 'Category "Shoes" archived'])]
    #[TestWith(['previewCategory', 'Category previewed'])]
    public function testCustomActionRunsOnAnEntityGrantedByTheEntityPermission(string $crudActionName, string $expectedContent): void
    {
        $categoryId = CategoryFactory::createOne(['name' => 'Shoes', 'active' => true])->getId();

        $this->requestAs('user', $this->getCrudUrl($crudActionName, $categoryId));

        static::assertResponseIsSuccessful();
        static::assertSame($expectedContent, $this->client->getResponse()->getContent());
    }

    #[TestWith(['archiveCategory'])]
    #[TestWith(['previewCategory'])]
    public function testCustomActionIsDeniedOnAnEntityDeniedByTheEntityPermission(string $crudActionName): void
    {
        $categoryId = CategoryFactory::createOne(['active' => false])->getId();

        $this->expectException(ForbiddenActionException::class);
        $this->client->catchExceptions(false);

        $this->requestAs('user', $this->getCrudUrl($crudActionName, $categoryId));
    }

    public function testDeniedCustomActionRendersErrorPage(): void
    {
        $categoryId = CategoryFactory::createOne(['active' => false])->getId();

        $this->requestAs('user', $this->getCrudUrl('archiveCategory', $categoryId));

        static::assertResponseStatusCodeSame(403);
        static::assertSelectorTextContains('.error-message', "can't be performed on this item.");
    }

    public function testCustomActionRunsOnAnEntityGrantedOnlyToAdmins(): void
    {
        $categoryId = CategoryFactory::createOne(['name' => 'Shoes', 'active' => false])->getId();

        $this->requestAs('admin', $this->getCrudUrl('archiveCategory', $categoryId));

        static::assertResponseIsSuccessful();
        static::assertSame('Category "Shoes" archived', $this->client->getResponse()->getContent());
    }

    public function testCustomActionWithoutEntityIsNotRestrictedByTheEntityPermission(): void
    {
        // this entity permission denies the NULL subject, but no entity is denied when the
        // URL has no entity ID, so the action only depends on its own permission
        $this->requestAs('user', $this->getCrudUrl('previewCategory', null, [], null, CreationDeniedCustomActionCategoryCrudController::class));

        static::assertResponseIsSuccessful();
        static::assertSame('Category previewed', $this->client->getResponse()->getContent());
    }

    private function requestAs(string $username, string $url): Crawler
    {
        return $this->client->request('GET', $url, [], [], ['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => '1234']);
    }
}
