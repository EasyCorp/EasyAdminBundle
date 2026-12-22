<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dashboard that defines the requirement of a placeholder inline in its route path and
 * the ones of other placeholders in its route options: the inline ones must be kept.
 */
#[AdminDashboard(
    routePath: '/inline-admin/{region<eu|us>}',
    routeName: 'inline_admin',
    routeOptions: [
        'requirements' => ['subdomain' => 'admin|backoffice'],
        'defaults' => ['subdomain' => 'admin'],
        'host' => '{subdomain}.example.com',
    ],
    allowedControllers: [],
)]
class InlineRequirementsDashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return new Response('Inline Requirements Dashboard');
    }
}
