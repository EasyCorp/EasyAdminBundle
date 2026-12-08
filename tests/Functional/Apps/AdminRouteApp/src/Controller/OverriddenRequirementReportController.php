<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller whose routes include a placeholder of the dashboard path: one of them
 * inherits its requirement from the dashboard and the other one defines it in its own
 * options, which win over the ones of the dashboard.
 */
#[AdminRoute(path: '/overridden-report', name: 'overridden_report', allowedDashboards: [OverriddenRequirementDashboardController::class])]
class OverriddenRequirementReportController extends AbstractController
{
    #[AdminRoute(path: '/inherited', name: 'inherited')]
    public function inherited(string $region): Response
    {
        return new Response('Inherited Report: '.$region);
    }

    #[AdminRoute(path: '/own', name: 'own', options: ['requirements' => ['region' => 'ap']])]
    public function own(string $region): Response
    {
        return new Response('Own Report: '.$region);
    }

    #[AdminRoute(path: '/yearly/{year}', name: 'yearly', options: ['requirements' => ['year' => '\d{4}']])]
    public function yearly(string $region, string $year): Response
    {
        return new Response(sprintf('Yearly Report: %s %s', $region, $year));
    }
}
