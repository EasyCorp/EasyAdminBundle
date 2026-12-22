<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dashboard that defines the requirement of a placeholder inline in its route path and
 * overrides it with a stricter one in its route options. All the other routes of the
 * dashboard must use the stricter one too.
 */
#[AdminDashboard(
    routePath: '/overridden-admin/{region<[a-z]{2}>}',
    routeName: 'overridden_admin',
    routeOptions: [
        'requirements' => ['region' => 'eu|us'],
    ],
    allowedControllers: [MultipleRouteCrudController::class],
)]
class OverriddenRequirementDashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return new Response('Overridden Requirement Dashboard');
    }
}
