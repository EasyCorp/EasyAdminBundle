<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\RestrictedDashboard;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\BlogPost;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\SecuredDashboardController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Used by RestrictedDashboardControllersTest. In GuestDashboardController, this
 * controller only has its "index" page and it's registered after GuestBlogPostCrudController.
 * The CRUD forms of collection entries must use GuestBlogPostCrudController, the one
 * with form pages there.
 *
 * @extends AbstractCrudController<BlogPost>
 */
#[AdminRoute(allowedDashboards: [SecuredDashboardController::class])]
class ReadOnlyBlogPostCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return BlogPost::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            TextField::new('title'),
            TextField::new('content'),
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
