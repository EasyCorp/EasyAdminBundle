<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Dashboard;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\CategoryCrudController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Multilingual dashboard: the paths of all its routes include the "{_locale}" placeholder.
 */
#[AdminDashboard(
    routePath: '/locale_placeholder_admin/{_locale}',
    routeName: 'locale_placeholder_admin',
    routeOptions: [
        'requirements' => ['_locale' => 'en|es|fr'],
        'defaults' => ['_locale' => 'en'],
    ],
    allowedControllers: [CategoryCrudController::class],
)]
class LocalePlaceholderDashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return parent::index();
    }
}
