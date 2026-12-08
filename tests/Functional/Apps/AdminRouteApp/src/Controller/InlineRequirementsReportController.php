<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller whose #[AdminRoute] attribute defines requirements both inline in its route
 * path and in its options: the inline ones (and the ones that the dashboard defines inline
 * in its route path) must be kept.
 */
#[AdminRoute(
    path: '/inline-report/{year}/{page<\d+>}',
    name: 'inline_report',
    options: ['requirements' => ['year' => '\d{4}']],
    allowedDashboards: [InlineRequirementsDashboardController::class],
)]
class InlineRequirementsReportController extends AbstractController
{
    public function __invoke(string $year, string $page): Response
    {
        return new Response(sprintf('Inline Report: %s %s', $year, $page));
    }
}
