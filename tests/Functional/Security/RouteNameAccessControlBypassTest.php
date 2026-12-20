<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\RouteNameSourceCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecureRouteController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

/**
 * A custom action (Action::linkToRoute()/MenuItem::linkToRoute()) is dispatched by
 * AdminRouterSubscriber, which swaps the executed controller based on the '?routeName='
 * query parameter on the 'kernel.controller' event. That happens after Symfony's security
 * firewall has already evaluated 'access_control' against the original admin URL, so a
 * path-based rule protecting the target route used to be silently skipped, letting a
 * low-privilege backend user reach a more restricted route.
 *
 * SecuredApp restricts '^/admin/secure' to ROLE_ADMIN and '^/admin' to ROLE_USER, and
 * makes public the requests with a 'public_area' attribute (which no route sets).
 */
final class RouteNameAccessControlBypassTest extends AbstractCrudTestCase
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

    /**
     * Control test: the access_control rule works as expected on direct access.
     */
    public function testProtectedRouteIsDeniedForUserOnDirectAccess(): void
    {
        $this->client->request('GET', '/admin/secure/danger-zone', [], [], ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234']);

        static::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        static::assertStringNotContainsString(SecureRouteController::SECRET, (string) $this->client->getResponse()->getContent());
    }

    public function testProtectedRouteIsAllowedForAdminOnDirectAccess(): void
    {
        $this->client->request('GET', '/admin/secure/danger-zone', [], [], ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => '1234']);

        static::assertResponseIsSuccessful();
        static::assertStringContainsString(SecureRouteController::SECRET, (string) $this->client->getResponse()->getContent());
    }

    /**
     * The bypass: reaching the ROLE_ADMIN route through '?routeName=' as a ROLE_USER must
     * be denied, exactly like direct access is.
     */
    public function testProtectedRouteCannotBeReachedThroughRouteNameByUser(): void
    {
        $this->client->request('GET', '/admin?routeName=secure_danger_zone', [], [], ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234']);

        static::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        static::assertStringNotContainsString(SecureRouteController::SECRET, (string) $this->client->getResponse()->getContent());
    }

    /**
     * The access_control rules of the target route are checked against the attributes set by
     * the router, like on direct access, so the '?routeParams=' values can't make another
     * rule match.
     */
    public function testRouteParamsDoNotChangeTheAccessControlRuleOfTheTargetRoute(): void
    {
        $this->client->request('GET', '/admin?routeName=secure_danger_zone&routeParams[public_area]=yes', [], [], ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234']);

        static::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        static::assertStringNotContainsString(SecureRouteController::SECRET, (string) $this->client->getResponse()->getContent());
    }

    /**
     * The placeholders of the current admin URL are not attributes of the target route
     * either, so they can't make another rule match when '?routeName=' is added to it.
     */
    public function testAdminUrlPlaceholdersDoNotChangeTheAccessControlRuleOfTheTargetRoute(): void
    {
        $this->client->request('GET', '/admin/route-name-source/public-area/yes?routeName=secure_danger_zone', [], [], ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234']);

        static::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        static::assertStringNotContainsString(SecureRouteController::SECRET, (string) $this->client->getResponse()->getContent());
    }

    /**
     * The target controller gets the arguments of the matched route (placeholders and
     * defaults), like on direct access, never the '?routeParams=' values themselves.
     */
    #[DataProvider('provideQueriesOfRoutesWithAudienceArgument')]
    public function testTargetControllerArgumentsComeFromTheMatchedRoute(string $query): void
    {
        $this->client->request('GET', '/admin?'.$query, [], [], ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234']);

        static::assertResponseIsSuccessful();
        static::assertSame('public', $this->client->getResponse()->getContent());
    }

    public static function provideQueriesOfRoutesWithAudienceArgument(): iterable
    {
        yield 'route default' => ['routeName=route_name_target_with_defaults'];
        yield 'route default, overridden in the route params' => ['routeName=route_name_target_with_defaults&routeParams[audience]=internal'];
        yield 'optional argument' => ['routeName=route_name_target_with_optional_argument'];
        yield 'optional argument, set in the route params' => ['routeName=route_name_target_with_optional_argument&routeParams[audience]=internal'];
    }

    /**
     * The target controller doesn't get the placeholders of the current admin URL either,
     * even when they are named like its arguments. Otherwise, access_control would be
     * checked for one value and the controller would be executed with another one.
     */
    #[DataProvider('provideAdminUrlsWithPlaceholdersNamedLikeTargetArguments')]
    public function testTargetControllerArgumentsDoNotComeFromTheAdminUrl(string $adminUrl, string $expectedContent): void
    {
        $this->client->request('GET', $adminUrl, [], [], ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234']);

        static::assertResponseIsSuccessful();
        static::assertSame($expectedContent, $this->client->getResponse()->getContent());
    }

    public static function provideAdminUrlsWithPlaceholdersNamedLikeTargetArguments(): iterable
    {
        yield 'no forward (control)' => ['/admin/route-name-source/argument/internal', RouteNameSourceCrudController::CONTENT];
        yield 'route default' => ['/admin/route-name-source/argument/internal?routeName=route_name_target_with_defaults', 'public'];
        yield 'optional argument' => ['/admin/route-name-source/argument/internal?routeName=route_name_target_with_optional_argument', 'public'];
        if (Kernel::VERSION_ID < 70100) {
            // mapped route parameters require Symfony 7.1 or higher
            return;
        }

        yield 'optional argument, mapped placeholder' => ['/admin/route-name-source/mapped-argument/internal?routeName=route_name_target_with_optional_argument', 'public'];
    }

    public function testMatchedRouteParamsWinOverThePlaceholdersOfTheAdminUrl(): void
    {
        $categoryId = CategoryFactory::createOne()->getId();

        $this->client->request('GET', '/admin/id-placeholder/category/'.$categoryId.'?routeName=route_name_target_with_requirements&routeParams[id]=424242', [], [], ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => '1234']);

        static::assertResponseIsSuccessful();
        static::assertSame('424242', $this->client->getResponse()->getContent());
    }

    /**
     * The '?routeName=' and '?routeParams=' values come straight from the query string
     * (legacy URL from a bookmark, a typo, or a bot probing the admin), so when they
     * don't lead to a valid route, the response must be a client error, not a 500 error.
     */
    #[DataProvider('provideInvalidRouteNameQueries')]
    public function testInvalidRouteNameReturnsClientError(string $query, int $expectedStatusCode): void
    {
        $this->client->request('GET', '/admin?'.$query, [], [], ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => '1234']);

        static::assertResponseStatusCodeSame($expectedStatusCode);
    }

    public static function provideInvalidRouteNameQueries(): iterable
    {
        yield 'route does not exist' => ['routeName=this_route_does_not_exist', Response::HTTP_NOT_FOUND];
        yield 'mandatory parameter is missing' => ['routeName=route_name_target_with_requirements', Response::HTTP_NOT_FOUND];
        yield 'parameter does not meet the requirements' => ['routeName=route_name_target_with_requirements&routeParams[id]=abc', Response::HTTP_NOT_FOUND];
        yield 'route does not allow the GET method' => ['routeName=route_name_target_post_only', Response::HTTP_METHOD_NOT_ALLOWED];
        yield 'route condition does not match' => ['routeName=route_name_target_never_matching', Response::HTTP_NOT_FOUND];
    }

    public function testValidRouteParamsReachTheRoute(): void
    {
        $this->client->request('GET', '/admin?routeName=route_name_target_with_requirements&routeParams[id]=42', [], [], ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => '1234']);

        static::assertResponseIsSuccessful();
        static::assertSame('42', $this->client->getResponse()->getContent());
    }

    /**
     * The fix must not over-restrict: a user with the required role can still reach the
     * route through a custom action.
     */
    public function testProtectedRouteCanBeReachedThroughRouteNameByAdmin(): void
    {
        $this->client->request('GET', '/admin?routeName=secure_danger_zone', [], [], ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => '1234']);

        static::assertResponseIsSuccessful();
        static::assertStringContainsString(SecureRouteController::SECRET, (string) $this->client->getResponse()->getContent());
    }
}
