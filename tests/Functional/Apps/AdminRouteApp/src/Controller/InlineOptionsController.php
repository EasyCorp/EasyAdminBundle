<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Entity\Synthetic\AdminRouteTestEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller whose #[AdminRoute] attributes define mapped parameters, requirements and
 * defaults inline in the route path, like the #[Route] attribute of Symfony allows.
 */
#[AdminRoute(path: '/inline-options', name: 'inline_options')]
class InlineOptionsController extends AbstractController
{
    #[AdminRoute('/entity/{name:entity}', 'entity')]
    public function entity(AdminRouteTestEntity $entity): Response
    {
        return new Response('Entity: '.$entity->getName());
    }

    #[AdminRoute('/report/{format}/{page<\d+>?1}', 'report', options: [
        'requirements' => ['format' => 'csv|xlsx'],
        'defaults' => ['section' => 'reports'],
    ])]
    public function report(string $format, int $page): Response
    {
        return new Response(sprintf('Report: %s %d', $format, $page));
    }
}
