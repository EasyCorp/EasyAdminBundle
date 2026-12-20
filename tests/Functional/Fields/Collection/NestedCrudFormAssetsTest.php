<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Fields\Collection;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm\BlogPostWithTextEditorCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm\CategoryWithAssetFieldsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm\UserWithEditOnlyBodyContentCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm\UserWithManuallyAddedNestedAssetsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\NestedCrudForm\UserWithNestedAssetFieldsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\BlogPostFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\UserFactory;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Tests that the pages that render a form load the assets of the fields of its nested CRUD
 * forms (AssociationField::renderAsEmbeddedForm() and CollectionField::useEntryCrudForm()).
 *
 * In the CRUD controllers used by this test, the user form embeds the form of the favorite
 * category, which has a collection of blog posts. The form of each blog post has a text
 * editor and embeds the form of its author.
 */
final class NestedCrudFormAssetsTest extends AbstractCrudTestCase
{
    protected function getControllerFqcn(): string
    {
        return UserWithNestedAssetFieldsCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    public function testNewPageLoadsTheAssetsOfNestedFieldsOnce(): void
    {
        $crawler = $this->client->request('GET', $this->generateNewFormUrl());
        static::assertResponseIsSuccessful();

        $this->assertNestedFieldAssetsAreLoadedOnce($crawler);
    }

    public function testEditPageLoadsTheAssetsOfNestedFieldsOnce(): void
    {
        $user = $this->createUserWhoseFavoriteCategoryHasABlogPost();

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($user->getId()));
        static::assertResponseIsSuccessful();

        $this->assertNestedFieldAssetsAreLoadedOnce($crawler);
    }

    public function testEditPageRendersTheCollectionNestedInTheEmbeddedForm(): void
    {
        $user = $this->createUserWhoseFavoriteCategoryHasABlogPost();

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($user->getId()));
        static::assertResponseIsSuccessful();

        $collection = $crawler->filter('[data-ea-collection-field]');
        static::assertCount(1, $collection);
        static::assertStringContainsString('trix-editor', $collection->attr('data-prototype'));
        static::assertCount(1, $collection->filter('.field-collection-add-button'));
        static::assertCount(1, $collection->filter('.accordion-item'));
        static::assertCount(1, $collection->filter('.accordion-item .field-collection-delete-button'));
        static::assertCount(1, $collection->filter('.accordion-item trix-editor'));
        static::assertSame('Content 1', $crawler->filter('[name="User[favoriteCategory][blogPosts][0][content]"]')->text());
    }

    /**
     * The form embedded in a collection entry is configured before knowing if the entry
     * has an associated entity, so the page needs the assets of both its NEW and EDIT pages.
     */
    public function testEditPageLoadsTheAssetsOfTheEditPageOfFormsEmbeddedInCollectionEntries(): void
    {
        $user = $this->createUserWhoseFavoriteCategoryHasABlogPost();

        $crawler = $this->client->request('GET', $this->generateEditFormUrl($user->getId()));
        static::assertResponseIsSuccessful();

        static::assertSame('User 1', $crawler->filter('[name="User[favoriteCategory][blogPosts][0][author][name]"]')->attr('value'));
        static::assertSame(1, substr_count($this->client->getResponse()->getContent(), UserWithEditOnlyBodyContentCrudController::BODY_CONTENT));
    }

    public function testIndexPageDoesNotLoadTheAssetsOfNestedFields(): void
    {
        $this->createUserWhoseFavoriteCategoryHasABlogPost();

        $this->client->request('GET', $this->generateIndexUrl());
        static::assertResponseIsSuccessful();

        static::assertSame(0, substr_count($this->client->getResponse()->getContent(), 'data-test-body-content'));
    }

    public function testAssetsAddedByHandToTheParentFieldKeepTheirConfigurationAndOrder(): void
    {
        $crawler = $this->client->request('GET', $this->generateNewFormUrl(controllerFqcn: UserWithManuallyAddedNestedAssetsCrudController::class));
        static::assertResponseIsSuccessful();

        $this->assertNestedFieldAssetsAreLoadedOnce($crawler);
        static::assertCount(1, $crawler->filter('script[src*="/field-text-editor."][data-test-added-by-hand="true"]'));

        $scripts = array_values(preg_grep('#dependency-added-by-hand|field-text-editor#', $crawler->filter('script[src]')->each(static fn (Crawler $script): string => $script->attr('src'))));
        static::assertCount(2, $scripts);
        static::assertStringContainsString(UserWithManuallyAddedNestedAssetsCrudController::DEPENDENCY_JS_FILE, $scripts[0]);
    }

    private function assertNestedFieldAssetsAreLoadedOnce(Crawler $crawler): void
    {
        $scripts = $crawler->filter('script[src]')->each(static fn (Crawler $script): string => $script->attr('src'));
        $stylesheets = $crawler->filter('link[rel="stylesheet"]')->each(static fn (Crawler $link): string => $link->attr('href'));

        static::assertCount(1, preg_grep('#/bundles/easyadmin/field-collection\.[a-f0-9]+\.js#', $scripts));
        static::assertCount(1, preg_grep('#/bundles/easyadmin/field-text-editor\.[a-f0-9]+\.js#', $scripts));
        static::assertCount(1, preg_grep('#/bundles/easyadmin/field-text-editor\.[a-f0-9]+\.css#', $stylesheets));
        // the entries and the prototype of the collection limit this asset to different pages
        static::assertCount(1, preg_grep('#'.preg_quote(BlogPostWithTextEditorCrudController::PAGE_LIMITED_JS_FILE).'#', $scripts));

        $html = $this->client->getResponse()->getContent();
        static::assertSame(1, substr_count($html, CategoryWithAssetFieldsCrudController::BODY_CONTENT));
        static::assertSame(1, substr_count($html, BlogPostWithTextEditorCrudController::BODY_CONTENT));
    }

    private function createUserWhoseFavoriteCategoryHasABlogPost(): User
    {
        $category = CategoryFactory::createOne(['name' => 'Category 1', 'slug' => 'category-1']);
        BlogPostFactory::createOne([
            'title' => 'Blog Post 1',
            'content' => 'Content 1',
            'author' => UserFactory::new(['name' => 'User 1', 'email' => 'user1@example.com']),
            'categories' => [$category],
        ]);
        $user = UserFactory::createOne(['name' => 'User 2', 'email' => 'user2@example.com', 'favoriteCategory' => $category]);

        // needed to load the inverse side of the associations of blog posts
        $this->entityManager->clear();

        return $user;
    }
}
