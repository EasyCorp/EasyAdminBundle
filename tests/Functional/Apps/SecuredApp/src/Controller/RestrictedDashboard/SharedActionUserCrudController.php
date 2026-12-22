<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\RestrictedDashboard;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Used by RestrictedDashboardControllersTest. In GuestDashboardController, this
 * controller only has the route of its "summary" action; its CRUD pages are not
 * available there. EasyAdmin must not use it to build the embedded forms of the
 * User entity in that dashboard, even if it's registered after GuestUserCrudController.
 *
 * @extends AbstractCrudController<User>
 */
#[AdminRoute(allowedDashboards: [SecuredDashboardController::class])]
class SharedActionUserCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            TextField::new('name'),
            EmailField::new('email'),
        ];
    }

    #[AdminRoute(path: '/summary', name: 'summary', allowedDashboards: [
        SecuredDashboardController::class,
        GuestDashboardController::class,
    ])]
    public function summary(): Response
    {
        return new Response('Summary of the users');
    }
}
