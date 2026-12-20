<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\BlogPostFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\UserFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\RestrictedDashboard\GuestBlogPostCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\RestrictedDashboard\GuestCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\RestrictedDashboard\GuestDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks that a dashboard which restricts its CRUD controllers with the "allowedControllers"
 * option of #[AdminDashboard] (or whose CRUD controllers restrict their routes with the
 * "allowedDashboards" option of #[AdminRoute]) uses its own CRUD controllers when EasyAdmin
 * has to find the CRUD controller of an entity (e.g. to render an embedded form).
 */
final class RestrictedDashboardControllersTest extends AbstractCrudTestCase
{
    private const AUTH = ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234'];

    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return GuestBlogPostCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return GuestDashboardController::class;
    }

    public function testExcludedControllerIsNotAvailableInRestrictedDashboard(): void
    {
        $this->client->request('GET', '/admin/guest/staff-user', [], [], self::AUTH);

        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testEmbeddedFormUsesCrudControllerOfCurrentDashboard(): void
    {
        $author = UserFactory::createOne(['name' => 'User 1', 'email' => 'user1@example.com']);
        $blogPost = BlogPostFactory::createOne(['author' => $author]);

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($blogPost->getId()), [], [], self::AUTH);

        static::assertResponseIsSuccessful();
        static::assertCount(1, $crawler->filter('[name="BlogPost[author][name]"]'));
        static::assertCount(0, $crawler->filter('[name="BlogPost[author][email]"]'));
    }

    public function testEmbeddedFormDoesNotUseCrudControllerThatOnlySharesAnActionWithCurrentDashboard(): void
    {
        $author = UserFactory::createOne(['name' => 'User 1', 'email' => 'user1@example.com']);
        $blogPost = BlogPostFactory::createOne(['author' => $author]);

        // the only route of SharedActionUserCrudController generated in this dashboard...
        $this->client->request('GET', '/admin/guest/shared-action-user/summary', [], [], self::AUTH);
        static::assertResponseIsSuccessful();

        $this->client->request('GET', sprintf('/admin/guest/shared-action-user/%d/edit', $author->getId()), [], [], self::AUTH);
        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        // ...doesn't make it the CRUD controller of the User entity in this dashboard
        $crawler = $this->client->request('GET', $this->generateEditFormUrl($blogPost->getId()), [], [], self::AUTH);

        static::assertResponseIsSuccessful();
        static::assertCount(1, $crawler->filter('[name="BlogPost[author][name]"]'));
        static::assertCount(0, $crawler->filter('[name="BlogPost[author][email]"]'));
        static::assertStringNotContainsString('user1@example.com', (string) $this->client->getResponse()->getContent());
    }

    public function testFormPagesOnlyDecideTheCrudControllerOfEmbeddedForms(): void
    {
        $author = UserFactory::createOne(['name' => 'User 1', 'email' => 'user1@example.com']);
        $blogPost = BlogPostFactory::createOne(['author' => $author]);

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($blogPost->getId()), [], [], self::AUTH);
        static::assertResponseIsSuccessful();

        // the embedded form uses GuestUserCrudController, the one with form pages in this dashboard...
        static::assertCount(1, $crawler->filter('[name="BlogPost[author][name]"]'));
        static::assertCount(0, $crawler->filter('[name="BlogPost[author][email]"]'));

        // ...but the menu link still points to the last CRUD controller of the User entity registered
        // in this dashboard (UserDirectoryCrudController), which only has its index page in it
        $menuLink = $crawler->filter('#main-menu')->selectLink('Users')->link();
        static::assertSame('/admin/guest/user-directory/index', parse_url($menuLink->getUri(), \PHP_URL_PATH));

        $this->client->request('GET', $menuLink->getUri(), [], [], self::AUTH);
        static::assertResponseIsSuccessful();
        static::assertStringContainsString('user1@example.com', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', sprintf('/admin/guest/user-directory/%d/edit', $author->getId()), [], [], self::AUTH);
        static::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testCollectionEntryFormUsesCrudControllerWithFormPagesInCurrentDashboard(): void
    {
        $category = CategoryFactory::createOne();
        BlogPostFactory::createOne(['categories' => [$category]]);

        // the only page of ReadOnlyBlogPostCrudController generated in this dashboard...
        $this->client->request('GET', '/admin/guest/read-only-blog-post/index', [], [], self::AUTH);
        static::assertResponseIsSuccessful();

        // ...doesn't make it the CRUD controller that builds the forms of the BlogPost entries
        $crawler = $this->client->request('GET', $this->generateEditFormUrl($category->getId(), controllerFqcn: GuestCategoryCrudController::class), [], [], self::AUTH);

        static::assertResponseIsSuccessful();
        static::assertCount(1, $crawler->filter('[name="Category[blogPosts][0][title]"]'));
        static::assertCount(0, $crawler->filter('[name="Category[blogPosts][0][content]"]'));
    }
}
