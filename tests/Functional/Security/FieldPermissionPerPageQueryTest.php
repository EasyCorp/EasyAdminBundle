<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Form\Type\FiltersFormType;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Address;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\UserFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission\FieldPermissionPerPageUserCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;

/**
 * When a property has more than one field and the user can't see some of them, the
 * search, the sort and the filters of the index page must ignore that property unless
 * the user sees it on that page. The fields of the other pages (e.g. the one of the
 * 'new' form, which never shows the stored values) don't make the property visible.
 */
final class FieldPermissionPerPageQueryTest extends AbstractCrudTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return FieldPermissionPerPageUserCrudController::class;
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
        yield 'user, field restricted in the forms' => ['user', '"User 1"', ['User 1']];
        yield 'user, field only visible in the new form' => ['user', 'email-b', []];
        yield 'user, field only visible in the forms' => ['user', '"City B"', []];
        yield 'admin, field only visible in the new form' => ['admin', 'email-b', ['User 1']];
        yield 'admin, field only visible in the forms' => ['admin', '"City B"', ['User 1']];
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
        yield 'user, field restricted in the forms' => ['user', ['name' => 'DESC'], ['User 2', 'User 1']];
        yield 'user, field only visible in the new form' => ['user', ['email' => 'ASC'], ['User 1', 'User 2']];
        yield 'user, field only visible in the forms' => ['user', ['address.city' => 'ASC'], ['User 1', 'User 2']];
        yield 'admin, field only visible in the new form' => ['admin', ['email' => 'ASC'], ['User 2', 'User 1']];
        yield 'admin, field only visible in the forms' => ['admin', ['address.city' => 'ASC'], ['User 2', 'User 1']];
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
        yield 'user, field restricted in the forms' => ['user', 'name', 'User 2', ['User 2']];
        yield 'user, field only visible in the new form' => ['user', 'email', 'email-b', ['User 1', 'User 2']];
        yield 'user, field only visible in the forms' => ['user', 'address.city', 'City B', ['User 1', 'User 2']];
        yield 'admin, field only visible in the new form' => ['admin', 'email', 'email-b', ['User 1']];
        yield 'admin, field only visible in the forms' => ['admin', 'address.city', 'City B', ['User 1']];
    }

    private function createUsers(): void
    {
        UserFactory::createOne(['name' => 'User 1', 'email' => 'email-b@example.com', 'address' => (new Address())->setCity('City B')]);
        UserFactory::createOne(['name' => 'User 2', 'email' => 'email-a@example.com', 'address' => (new Address())->setCity('City A')]);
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
