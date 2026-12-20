<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Router;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Kernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\Kernel as HttpKernel;

/**
 * A route with mapped parameters ('{id:category}', '{slug:category.slug}') reached
 * through '?routeName=' (e.g. an action configured with linkToRoute()) must resolve
 * the same entity as when browsing its own URL. RouterListener turns the matched
 * parameters into the mapped request attributes, which the entity value resolver
 * relies on since Symfony 8.2.
 */
final class RouteNameMappedParametersTest extends WebTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    #[DataProvider('provideMappedRoutes')]
    public function testRouteNameResolvesTheSameEntityAsTheRouteUrl(string $routeName, string $routeParameter, int $minimumSymfonyVersionId, string $minimumSymfonyVersion): void
    {
        if (HttpKernel::VERSION_ID < $minimumSymfonyVersionId) {
            $this->markTestSkipped(sprintf('This kind of mapped route parameter requires Symfony %s or higher.', $minimumSymfonyVersion));
        }

        $client = static::createClient();
        $category = CategoryFactory::createOne(['name' => 'Mapped category', 'slug' => 'mapped-category']);
        $routeParameters = [$routeParameter => 'id' === $routeParameter ? $category->getId() : $category->getSlug()];

        $router = static::getContainer()->get('router');

        $client->request('GET', $router->generate($routeName, $routeParameters));
        static::assertResponseIsSuccessful('Symfony did not resolve the entity of the route URL.');
        static::assertSame('Mapped category', $client->getResponse()->getContent());

        // not the '/admin' dashboard: its inherited index() action also gets a plain
        // #[Route('/admin')] route in this app, which would answer instead of EasyAdmin
        $client->request('GET', $router->generate('second_admin', ['routeName' => $routeName, 'routeParams' => $routeParameters]));
        static::assertResponseIsSuccessful();
        static::assertSame('Mapped category', $client->getResponse()->getContent());
    }

    public static function provideMappedRoutes(): iterable
    {
        yield 'mapped to the argument' => ['mapped_route_parameter_id', 'id', 70100, '7.1'];
        yield 'mapped to a property of the argument' => ['mapped_route_parameter_slug', 'slug', 70300, '7.3'];
    }
}
