<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Form\Type\FiltersFormType;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\BlogPostFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\UserFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission\FieldPermissionBlogPostCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission\FieldPermissionCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission\FieldPermissionEntityFieldsUserCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission\FieldPermissionOtherPagesUserCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission\FieldPermissionSeveralFieldsUserCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission\FieldPermissionUserCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

/**
 * The search, the sort and the filters of the index page must ignore the properties
 * of the fields that the user can't see, because the rows they return (and their
 * order) would reveal the values of those properties.
 */
final class FieldPermissionQueryTest extends AbstractCrudTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return FieldPermissionUserCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return SecuredDashboardController::class;
    }

    /**
     * @param list<string> $expectedNames
     */
    #[DataProvider('provideSearchQueries')]
    public function testIndexSearch(string $username, string $query, array $expectedNames): void
    {
        $this->createUsers();

        $crawler = $this->requestAs($username, $this->generateIndexUrl($query));

        static::assertSame($expectedNames, $this->getNamesOfRows($crawler));
    }

    /**
     * @param list<string> $expectedNames
     */
    #[DataProvider('provideSearchQueries')]
    public function testAutocompleteSearch(string $username, string $query, array $expectedNames): void
    {
        $this->createUsers();

        $this->requestAs($username, $this->getCrudUrl('autocomplete'), [
            'query' => $query,
            'autocompleteContext' => ['originatingPage' => 'index', 'propertyName' => 'name'],
        ]);

        $response = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        static::assertSame($expectedNames, array_column($response['results'], 'entityAsString'));
    }

    public static function provideSearchQueries(): \Generator
    {
        yield 'user, visible field' => ['user', '"User 1"', ['User 1']];
        yield 'user, restricted field' => ['user', 'email-b', []];
        yield 'user, property of a restricted association' => ['user', '"Category B"', []];
        yield 'admin, visible field' => ['admin', '"User 1"', ['User 1']];
        yield 'admin, restricted field' => ['admin', 'email-b', ['User 1']];
        yield 'admin, property of a restricted association' => ['admin', '"Category B"', ['User 1']];
    }

    /**
     * @param list<string> $expectedNames
     */
    #[DataProvider('provideDefaultSearchQueries')]
    public function testIndexSearchInAllProperties(string $username, string $query, array $expectedNames): void
    {
        CategoryFactory::createOne(['name' => 'Category 1', 'slug' => 'first-category', 'description' => 'Description 1', 'priority' => 4242]);
        CategoryFactory::createOne(['name' => 'Category 2', 'slug' => 'second-category', 'description' => 'Description 2', 'priority' => 1]);

        $crawler = $this->requestAs($username, $this->generateIndexUrl($query, controllerFqcn: FieldPermissionCategoryCrudController::class));

        static::assertSame($expectedNames, $this->getNamesOfRows($crawler));
    }

    public static function provideDefaultSearchQueries(): \Generator
    {
        yield 'user, visible field' => ['user', '"Category 1"', ['Category 1']];
        yield 'user, restricted text field' => ['user', '"Description 1"', []];
        yield 'user, restricted integer field' => ['user', '4242', []];
        yield 'admin, restricted text field' => ['admin', '"Description 1"', ['Category 1']];
        yield 'admin, restricted integer field' => ['admin', '4242', ['Category 1']];
    }

    /**
     * @param array<string, string> $sort
     * @param list<string>          $expectedNames
     */
    #[DataProvider('provideSorts')]
    public function testIndexSort(string $username, array $sort, array $expectedNames): void
    {
        $this->createUsers();

        $crawler = $this->requestAs($username, $this->generateIndexUrl(), ['sort' => $sort]);

        static::assertSame($expectedNames, $this->getNamesOfRows($crawler));
    }

    public static function provideSorts(): \Generator
    {
        yield 'user, visible field' => ['user', ['name' => 'DESC'], ['User 2', 'User 1']];
        yield 'user, restricted field' => ['user', ['email' => 'ASC'], ['User 1', 'User 2']];
        yield 'user, restricted association' => ['user', ['favoriteCategory' => 'DESC'], ['User 1', 'User 2']];
        yield 'admin, restricted field' => ['admin', ['email' => 'ASC'], ['User 2', 'User 1']];
        yield 'admin, restricted association' => ['admin', ['favoriteCategory' => 'DESC'], ['User 2', 'User 1']];
    }

    /**
     * @param list<string> $expectedNames
     */
    #[DataProvider('provideFilters')]
    public function testIndexFilters(string $username, string $property, string $value, array $expectedNames): void
    {
        $this->createUsers();

        $filterName = str_replace('.', FiltersFormType::EMBEDDED_PROPERTY_SEPARATOR, $property);
        $crawler = $this->requestAs($username, $this->generateIndexUrl(), [
            'filters' => [$filterName => ['comparison' => 'like', 'value' => $value]],
        ]);

        static::assertSame($expectedNames, $this->getNamesOfRows($crawler));
    }

    public static function provideFilters(): \Generator
    {
        yield 'user, visible field' => ['user', 'name', 'User 2', ['User 2']];
        yield 'user, restricted field' => ['user', 'email', 'email-b', ['User 1', 'User 2']];
        yield 'user, property of a restricted association' => ['user', 'favoriteCategory.name', 'Category B', ['User 1', 'User 2']];
        yield 'admin, restricted field' => ['admin', 'email', 'email-b', ['User 1']];
        yield 'admin, property of a restricted association' => ['admin', 'favoriteCategory.name', 'Category B', ['User 1']];
    }

    /**
     * An association field that defines setSortProperty() sorts by that property of the
     * associated entity, so the sort is ignored when the user can't see that property.
     *
     * @param array<string, string> $sort
     * @param list<string>          $expectedTitles
     */
    #[DataProvider('provideSortsOfAssociationsWithSortProperty')]
    public function testIndexSortOfAssociationWithSortProperty(string $username, array $sort, array $expectedTitles): void
    {
        foreach (['b', 'c', 'a'] as $i => $letter) {
            $author = UserFactory::createOne([
                'email' => sprintf('email-%s@example.com', $letter),
                'favoriteCategory' => CategoryFactory::createOne(['slug' => 'slug-'.$letter]),
            ]);
            BlogPostFactory::createOne(['title' => 'Post '.($i + 1), 'author' => $author]);
        }

        $indexUrl = $this->generateIndexUrl(controllerFqcn: FieldPermissionBlogPostCrudController::class);
        $crawler = $this->requestAs($username, $indexUrl, ['sort' => $sort]);
        $titles = $crawler->filter('tbody tr[data-id] td[data-column="title"]')->each(static fn (Crawler $cell): string => trim($cell->text()));

        static::assertSame($expectedTitles, $titles);
    }

    public static function provideSortsOfAssociationsWithSortProperty(): \Generator
    {
        yield 'user, restricted sort property' => ['user', ['author' => 'ASC'], ['Post 1', 'Post 2', 'Post 3']];
        yield 'user, restricted sort property, reversed' => ['user', ['author' => 'DESC'], ['Post 1', 'Post 2', 'Post 3']];
        yield 'user, restricted sort property of a nested association' => ['user', ['author.favoriteCategory' => 'ASC'], ['Post 1', 'Post 2', 'Post 3']];
        yield 'user, restricted sort property of a nested association, reversed' => ['user', ['author.favoriteCategory' => 'DESC'], ['Post 1', 'Post 2', 'Post 3']];
        yield 'admin, restricted sort property' => ['admin', ['author' => 'ASC'], ['Post 3', 'Post 1', 'Post 2']];
        yield 'admin, restricted sort property, reversed' => ['admin', ['author' => 'DESC'], ['Post 2', 'Post 1', 'Post 3']];
        yield 'admin, restricted sort property of a nested association' => ['admin', ['author.favoriteCategory' => 'ASC'], ['Post 3', 'Post 1', 'Post 2']];
        yield 'admin, restricted sort property of a nested association, reversed' => ['admin', ['author.favoriteCategory' => 'DESC'], ['Post 2', 'Post 1', 'Post 3']];
    }

    /**
     * When a property has several fields, the sort options are those of the field that the
     * user sees in the 'index' page, and not those of the first field of the property.
     *
     * @param array<string, string> $sort
     * @param list<string>          $expectedNames
     */
    #[DataProvider('provideSortsOfPropertyWithSeveralFields')]
    public function testSortOfPropertyWithSeveralFields(string $username, array $sort, array $expectedNames): void
    {
        $this->createUsers();

        $crawler = $this->requestAs($username, $this->generateIndexUrl(controllerFqcn: FieldPermissionSeveralFieldsUserCrudController::class), ['sort' => $sort]);

        static::assertSame(0, $crawler->filter('thead th[data-column="email"] a')->count());
        static::assertSame($expectedNames, $this->getNamesOfRows($crawler));
    }

    public static function provideSortsOfPropertyWithSeveralFields(): \Generator
    {
        yield 'user, sortable field' => ['user', ['name' => 'DESC'], ['User 2', 'User 1']];
        yield 'user, field not sortable in index' => ['user', ['email' => 'ASC'], ['User 1', 'User 2']];
        yield 'admin, field not sortable in index' => ['admin', ['email' => 'ASC'], ['User 1', 'User 2']];
        // the sort property ('name') of the field of the forms would return 'User 1' first
        yield 'user, association sorted by its ID in index' => ['user', ['favoriteCategory' => 'DESC'], ['User 2', 'User 1']];
    }

    /**
     * configureFields() can return the restricted fields only for pages other than 'index'.
     *
     * @param list<string> $expectedNames
     */
    #[DataProvider('provideSearchQueriesOfPropertiesWithoutIndexFields')]
    public function testIndexSearchOfPropertiesWithoutIndexFields(string $username, string $query, array $expectedNames): void
    {
        $this->createUsers();

        $crawler = $this->requestAs($username, $this->generateIndexUrl($query, controllerFqcn: FieldPermissionOtherPagesUserCrudController::class));

        static::assertSame($expectedNames, $this->getNamesOfRows($crawler));
    }

    /**
     * @param list<string> $expectedNames
     */
    #[DataProvider('provideSearchQueriesOfPropertiesWithoutIndexFields')]
    public function testAutocompleteSearchOfPropertiesWithoutIndexFields(string $username, string $query, array $expectedNames): void
    {
        $this->createUsers();

        $this->requestAs($username, $this->getCrudUrl('autocomplete', controllerFqcn: FieldPermissionOtherPagesUserCrudController::class), [
            'query' => $query,
            'autocompleteContext' => ['originatingPage' => 'index', 'propertyName' => 'name'],
        ]);

        $response = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        static::assertSame($expectedNames, array_column($response['results'], 'entityAsString'));
    }

    public static function provideSearchQueriesOfPropertiesWithoutIndexFields(): \Generator
    {
        yield 'user, visible field' => ['user', '"User 1"', ['User 1']];
        yield 'user, restricted field of the detail page' => ['user', 'email-b', []];
        yield 'user, field of a restricted fieldset of the new page' => ['user', '"Category B"', []];
        yield 'admin, restricted field of the detail page' => ['admin', 'email-b', ['User 1']];
        yield 'admin, field of a restricted fieldset of the new page' => ['admin', '"Category B"', ['User 1']];
    }

    /**
     * @param list<string> $expectedNames
     */
    #[DataProvider('provideFiltersOfPropertiesWithoutIndexFields')]
    public function testIndexFiltersOfPropertiesWithoutIndexFields(string $username, string $property, string $value, array $expectedNames): void
    {
        $this->createUsers();

        $filterName = str_replace('.', FiltersFormType::EMBEDDED_PROPERTY_SEPARATOR, $property);
        $crawler = $this->requestAs($username, $this->generateIndexUrl(controllerFqcn: FieldPermissionOtherPagesUserCrudController::class), [
            'filters' => [$filterName => ['comparison' => 'like', 'value' => $value]],
        ]);

        static::assertSame($expectedNames, $this->getNamesOfRows($crawler));
    }

    public static function provideFiltersOfPropertiesWithoutIndexFields(): \Generator
    {
        yield 'user, visible field' => ['user', 'name', 'User 2', ['User 2']];
        yield 'user, restricted field of the detail page' => ['user', 'email', 'email-b', ['User 1', 'User 2']];
        yield 'user, field of a restricted fieldset of the new page' => ['user', 'favoriteCategory.name', 'Category B', ['User 1', 'User 2']];
        yield 'admin, restricted field of the detail page' => ['admin', 'email', 'email-b', ['User 1']];
        yield 'admin, field of a restricted fieldset of the new page' => ['admin', 'favoriteCategory.name', 'Category B', ['User 1']];
    }

    public function testIndexSearchWhenTheFieldsOfOtherPagesNeedAnEntity(): void
    {
        $this->createUsers();

        $crawler = $this->requestAs('user', $this->generateIndexUrl('email-b', controllerFqcn: FieldPermissionEntityFieldsUserCrudController::class));

        static::assertResponseIsSuccessful();
        static::assertSame([], $this->getNamesOfRows($crawler));
    }

    private function createUsers(): void
    {
        UserFactory::createOne(['name' => 'User 1', 'email' => 'email-b@example.com', 'favoriteCategory' => CategoryFactory::createOne(['name' => 'Category B'])]);
        UserFactory::createOne(['name' => 'User 2', 'email' => 'email-a@example.com', 'favoriteCategory' => CategoryFactory::createOne(['name' => 'Category A'])]);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function requestAs(string $username, string $url, array $parameters = []): Crawler
    {
        $crawler = $this->client->request('GET', $url, $parameters, [], ['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => '1234']);
        static::assertResponseIsSuccessful();

        return $crawler;
    }

    /**
     * @return list<string>
     */
    private function getNamesOfRows(Crawler $crawler): array
    {
        return $crawler->filter('tbody tr[data-id] td[data-column="name"]')->each(static fn (Crawler $cell): string => trim($cell->text()));
    }
}
