<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\RestrictedDashboard;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Menu\CrudMenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Used by RestrictedDashboardControllersTest: only the CRUD controllers listed in
 * the "allowedControllers" option are available in this dashboard.
 */
#[AdminDashboard(routePath: '/admin/guest', routeName: 'admin_guest', allowedControllers: [
    GuestBlogPostCrudController::class,
    GuestCategoryCrudController::class,
    GuestUserCrudController::class,
    ReadOnlyBlogPostCrudController::class,
    SharedActionUserCrudController::class,
    UserDirectoryCrudController::class,
])]
class GuestDashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return parent::index();
    }

    public function configureMenuItems(): iterable
    {
        // no CRUD controller is defined on purpose: EasyAdmin has to find it from the entity
        yield new CrudMenuItem('Users', 'fa fa-user', User::class);
    }
}
