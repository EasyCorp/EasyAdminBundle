<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\RestrictedDashboard;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Used by RestrictedDashboardControllersTest. In GuestDashboardController, this
 * controller only has its "index" page and it's registered after GuestUserCrudController.
 * It's the CRUD controller that EasyAdmin finds for the User entity in that dashboard
 * (e.g. for menu links), but the embedded forms must use GuestUserCrudController,
 * the one with form pages there.
 *
 * @extends AbstractCrudController<User>
 */
#[AdminRoute(allowedDashboards: [SecuredDashboardController::class])]
class UserDirectoryCrudController extends AbstractCrudController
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

    #[AdminRoute(allowedDashboards: [
        SecuredDashboardController::class,
        GuestDashboardController::class,
    ])]
    public function index(AdminContext $context): KeyValueStore|Response
    {
        return parent::index($context);
    }
}
