<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\BlogPost;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\BlogPostFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\UserFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\AutocompleteContext\BlogPostsAutocompleteCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\NestedCrudForm\ActionRestrictedCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\NestedCrudForm\BlogPostWithActionRestrictedCategoriesCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\NestedCrudForm\UserWithActionRestrictedFavoriteCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Security\AdminOnlyCategoryAccessVoter;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\UnanimousStrategyKernel;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The entities can also be denied by the voters of Permission::EA_ACCESS_ENTITY defined by the
 * application (with the 'unanimous' strategy, as explained in the docs). The pages of a controller
 * ask them even if it defines no entity permission, so EasyAdmin must ask them too when the entity
 * is accessed from another controller: in the CRUD forms nested in its form
 * (AssociationField::renderAsEmbeddedForm() and CollectionField::useEntryCrudForm()) and in the
 * autocomplete requests sent by the widgets of the page.
 *
 * AdminOnlyCategoryAccessVoter denies one category to the users that are not admins; the
 * controllers define no entity permission.
 */
final class EntityAccessVoterTest extends AbstractCrudTestCase
{
    private const USER = ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234'];
    private const ADMIN = ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => '1234'];

    private int $userId;
    private int $blogPostId;
    private int $deniedCategoryId;
    private int $grantedCategoryId;

    protected static function getKernelClass(): string
    {
        return UnanimousStrategyKernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return UserWithActionRestrictedFavoriteCategoryCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return SecuredDashboardController::class;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $deniedCategory = CategoryFactory::createOne(['name' => 'Category Denied', 'slug' => AdminOnlyCategoryAccessVoter::ADMIN_ONLY_CATEGORY_SLUG]);
        $grantedCategory = CategoryFactory::createOne(['name' => 'Category Granted', 'slug' => 'category-granted']);
        $user = UserFactory::createOne(['name' => 'User 1', 'favoriteCategory' => $deniedCategory]);
        $blogPost = BlogPostFactory::createOne(['title' => 'Blog Post 1', 'author' => $user, 'categories' => [$deniedCategory, $grantedCategory]]);

        $this->userId = $user->getId();
        $this->blogPostId = $blogPost->getId();
        $this->deniedCategoryId = $deniedCategory->getId();
        $this->grantedCategoryId = $grantedCategory->getId();

        $this->entityManager->clear();
    }

    public function testThePagesOfTheNestedFormControllerApplyTheVoter(): void
    {
        $deniedCategoryUrl = $this->generateDetailUrl($this->deniedCategoryId, controllerFqcn: ActionRestrictedCategoryCrudController::class);

        $this->client->request('GET', $deniedCategoryUrl, [], [], self::ADMIN);
        static::assertResponseIsSuccessful();

        $this->client->request('GET', $deniedCategoryUrl, [], [], self::USER);
        static::assertResponseStatusCodeSame(403);

        $this->client->request('GET', $this->generateDetailUrl($this->grantedCategoryId, controllerFqcn: ActionRestrictedCategoryCrudController::class), [], [], self::USER);
        static::assertResponseIsSuccessful();
    }

    /**
     * @param class-string $controllerFqcn
     */
    #[DataProvider('provideNestedForms')]
    public function testEntitiesDeniedByTheVoterAreNotDisplayedNorChanged(string $controllerFqcn, string $rootEntity, string $submittedData): void
    {
        $editUrl = $this->generateEditFormUrl('user' === $rootEntity ? $this->userId : $this->blogPostId, controllerFqcn: $controllerFqcn);

        $this->client->request('GET', $editUrl, [], [], self::ADMIN);
        static::assertResponseIsSuccessful();
        static::assertStringContainsString('Category Denied', $this->client->getResponse()->getContent());

        $crawler = $this->client->request('GET', $editUrl, [], [], self::USER);
        static::assertResponseIsSuccessful();
        static::assertStringNotContainsString('Category Denied', $this->client->getResponse()->getContent());

        $formValues = $crawler->filter($this->getEntityFormSelector())->form()->getPhpValues();
        $formName = array_key_first($formValues);
        parse_str($submittedData, $craftedFormValues);
        $formValues[$formName] = array_replace($formValues[$formName], $craftedFormValues[$formName]);
        $this->client->request('POST', $editUrl, $formValues, [], self::USER);
        static::assertResponseRedirects();

        $this->entityManager->clear();
        static::assertSame('Category Denied', $this->entityManager->find(Category::class, $this->deniedCategoryId)->getName());
        static::assertSame($this->deniedCategoryId, $this->entityManager->find(User::class, $this->userId)->getFavoriteCategory()?->getId());
        static::assertEqualsCanonicalizing(
            [$this->deniedCategoryId, $this->grantedCategoryId],
            $this->entityManager->find(BlogPost::class, $this->blogPostId)->getCategories()->map(static fn (Category $category): int => $category->getId())->toArray(),
        );
    }

    public static function provideNestedForms(): \Generator
    {
        yield 'embedded association changed' => [UserWithActionRestrictedFavoriteCategoryCrudController::class, 'user', 'User[favoriteCategory][name]=Changed'];
        yield 'embedded association emptied' => [UserWithActionRestrictedFavoriteCategoryCrudController::class, 'user', 'User[favoriteCategory]='];
        yield 'collection entry changed' => [BlogPostWithActionRestrictedCategoriesCrudController::class, 'blog_post', 'BlogPost[categories][0][name]=Changed'];
        yield 'collection entries omitted' => [BlogPostWithActionRestrictedCategoriesCrudController::class, 'blog_post', 'BlogPost[categories]='];
    }

    public function testEntitiesGrantedByTheVoterCanBeEdited(): void
    {
        $user = UserFactory::createOne(['name' => 'User 2', 'favoriteCategory' => $this->entityManager->find(Category::class, $this->grantedCategoryId)]);
        $editUrl = $this->generateEditFormUrl($user->getId());

        $crawler = $this->client->request('GET', $editUrl, [], [], self::USER);
        static::assertSame('Category Granted', $crawler->filter('input[name="User[favoriteCategory][name]"]')->attr('value'));

        $form = $crawler->filter($this->getEntityFormSelector())->form(['User[favoriteCategory][name]' => 'Category Granted Changed']);
        $this->client->submit($form, [], self::USER);
        static::assertResponseRedirects();

        $this->entityManager->clear();
        static::assertSame('Category Granted Changed', $this->entityManager->find(Category::class, $this->grantedCategoryId)->getName());
    }

    public function testAutocompleteContextOfAnEntityDeniedByTheVoterIsForbidden(): void
    {
        $autocompleteUrls = [];
        foreach ([$this->deniedCategoryId, $this->grantedCategoryId] as $categoryId) {
            $crawler = $this->client->request('GET', $this->generateEditFormUrl($categoryId, controllerFqcn: BlogPostsAutocompleteCategoryCrudController::class), [], [], self::ADMIN);
            static::assertResponseIsSuccessful();
            $autocompleteUrls[$categoryId] = (string) $crawler->filter('select[data-ea-autocomplete-endpoint-url]')->attr('data-ea-autocomplete-endpoint-url');
            static::assertStringContainsString('autocompleteContext%5BentityId%5D='.$categoryId, $autocompleteUrls[$categoryId]);
        }

        $this->client->request('GET', $autocompleteUrls[$this->deniedCategoryId], [], [], self::ADMIN);
        static::assertResponseIsSuccessful();

        $this->client->request('GET', $autocompleteUrls[$this->deniedCategoryId], [], [], self::USER);
        static::assertResponseStatusCodeSame(403);

        $this->client->request('GET', $autocompleteUrls[$this->grantedCategoryId], [], [], self::USER);
        static::assertResponseIsSuccessful();
    }
}
