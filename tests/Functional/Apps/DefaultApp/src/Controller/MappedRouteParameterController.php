<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Regular Symfony routes with mapped parameters (Symfony 7.1+), used to test
 * that reaching them through '?routeName=' resolves the same entity as their URL.
 */
class MappedRouteParameterController
{
    #[Route('/mapped-route-parameter/{id:category}', name: 'mapped_route_parameter_id')]
    public function byId(Category $category): Response
    {
        return new Response((string) $category->getName());
    }

    #[Route('/mapped-route-parameter/slug/{slug:category.slug}', name: 'mapped_route_parameter_slug')]
    public function bySlug(Category $category): Response
    {
        return new Response((string) $category->getName());
    }
}
