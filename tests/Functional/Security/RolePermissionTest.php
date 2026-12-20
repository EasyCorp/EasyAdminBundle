<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Exception\ForbiddenActionException;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\ProtectedCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests role-based permission checks for CRUD actions.
 */
final class RolePermissionTest extends AbstractCrudTestCase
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

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->followRedirects();
    }

    #[DataProvider('provideRolesForAdminOnlyAction')]
    public function testAdminOnlyActionPermission(string $username, int $expectedStatusCode): void
    {
        if (Response::HTTP_FORBIDDEN === $expectedStatusCode) {
            $this->expectException(ForbiddenActionException::class);
            $this->client->catchExceptions(false);
        }

        $this->client->request(
            'GET',
            $this->getCrudUrl(CategoryCrudController::ACTION_ADMIN_ONLY),
            [],
            [],
            ['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => '1234']
        );

        static::assertResponseStatusCodeSame($expectedStatusCode);
    }

    /**
     * Anchors the "Security" rules of skills/easyadmin/SKILL.md: action permissions
     * are checked per action, so restricting the index action does not restrict the
     * other actions of the same CRUD controller.
     */
    public function testIndexPermissionDoesNotProtectTheOtherActions(): void
    {
        $category = CategoryFactory::createOne();
        $credentials = ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234'];

        $this->client->request('GET', $this->generateDetailUrl($category->getId(), null, ProtectedCategoryCrudController::class), [], [], $credentials);
        static::assertResponseIsSuccessful();

        $this->expectException(ForbiddenActionException::class);
        $this->client->catchExceptions(false);
        $this->client->request('GET', $this->generateIndexUrl(null, null, ProtectedCategoryCrudController::class), [], [], $credentials);
    }

    public static function provideRolesForAdminOnlyAction(): \Generator
    {
        yield 'user role cannot access admin-only action' => ['user', Response::HTTP_FORBIDDEN];
        yield 'admin role can access admin-only action' => ['admin', Response::HTTP_OK];
        yield 'super_admin role can access admin-only action' => ['super_admin', Response::HTTP_OK];
    }

    public function testUnauthenticatedUserCannotAccessProtectedDashboard(): void
    {
        // securedApp has access_control requiring ROLE_USER for /admin
        $this->client->request('GET', '/admin');

        // should get 401 Unauthorized (HTTP Basic auth challenge)
        static::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testAuthenticatedUserCanAccessDashboard(): void
    {
        $this->client->request(
            'GET',
            '/admin',
            [],
            [],
            ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234']
        );

        static::assertResponseIsSuccessful();
    }

    #[DataProvider('provideRolesForFieldPermission')]
    public function testFieldPermissionHidesFieldForUnauthorizedUsers(string $username, bool $shouldSeeField): void
    {
        // the datagrid (and its column headers) is only rendered when there are rows
        CategoryFactory::createOne();

        $crawler = $this->client->request(
            'GET',
            $this->generateIndexUrl(),
            [],
            [],
            ['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => '1234']
        );

        static::assertCount(1, $crawler->filter('th[data-column="name"]'), 'The unprotected fields should be rendered for every user');
        $fieldHeader = $crawler->filter('th[data-column="activeWithNoPermission"]');

        if ($shouldSeeField) {
            static::assertCount(1, $fieldHeader, 'Super admin should see the field with ROLE_SUPER_ADMIN permission');
        } else {
            static::assertCount(0, $fieldHeader, 'User without ROLE_SUPER_ADMIN should not see the protected field');
        }
    }

    public function testForbiddenActionRendersErrorPage(): void
    {
        $this->client->catchExceptions(true);

        $this->client->request(
            'GET',
            $this->getCrudUrl(CategoryCrudController::ACTION_ADMIN_ONLY),
            [],
            [],
            ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234']
        );

        $this->assertResponseStatusCodeSame(403);
        $this->assertSelectorTextContains('.error-message', "can't be performed on this item.");
    }

    public static function provideRolesForFieldPermission(): \Generator
    {
        yield 'user cannot see protected field' => ['user', false];
        yield 'admin cannot see protected field' => ['admin', false];
        yield 'super_admin can see protected field' => ['super_admin', true];
    }

    #[DataProvider('provideRolesForAutocompleteAction')]
    public function testAutocompleteActionPermission(string $username, int $expectedStatusCode): void
    {
        if (Response::HTTP_FORBIDDEN === $expectedStatusCode) {
            $this->expectException(ForbiddenActionException::class);
            $this->client->catchExceptions(false);
        }

        $autocompleteUrl = $this->getCrudUrl(
            'autocomplete',
            null,
            [
                'autocompleteContext[crudControllerFqcn]' => ProtectedCategoryCrudController::class,
                'autocompleteContext[propertyName]' => 'name',
                'autocompleteContext[originatingPage]' => 'new',
            ],
            SecuredDashboardController::class,
            ProtectedCategoryCrudController::class,
        );

        $this->client->request(
            'GET',
            $autocompleteUrl,
            [],
            [],
            ['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => '1234']
        );

        static::assertResponseStatusCodeSame($expectedStatusCode);
    }

    public static function provideRolesForAutocompleteAction(): \Generator
    {
        yield 'user role cannot access autocomplete without INDEX permission' => ['user', Response::HTTP_FORBIDDEN];
        yield 'admin role can access autocomplete with INDEX permission' => ['admin', Response::HTTP_OK];
        yield 'super_admin role can access autocomplete with INDEX permission' => ['super_admin', Response::HTTP_OK];
    }

    #[DataProvider('provideRolesForRenderFiltersAction')]
    public function testRenderFiltersActionPermission(string $username, int $expectedStatusCode): void
    {
        if (Response::HTTP_FORBIDDEN === $expectedStatusCode) {
            $this->expectException(ForbiddenActionException::class);
            $this->client->catchExceptions(false);
        }

        $renderFiltersUrl = $this->getCrudUrl(
            'renderFilters',
            null,
            [],
            SecuredDashboardController::class,
            ProtectedCategoryCrudController::class,
        );

        $this->client->request(
            'GET',
            $renderFiltersUrl,
            [],
            [],
            ['PHP_AUTH_USER' => $username, 'PHP_AUTH_PW' => '1234']
        );

        static::assertResponseStatusCodeSame($expectedStatusCode);
    }

    public static function provideRolesForRenderFiltersAction(): \Generator
    {
        yield 'user role cannot access renderFilters without INDEX permission' => ['user', Response::HTTP_FORBIDDEN];
        yield 'admin role can access renderFilters with INDEX permission' => ['admin', Response::HTTP_OK];
        yield 'super_admin role can access renderFilters with INDEX permission' => ['super_admin', Response::HTTP_OK];
    }
}
