<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Registry;

use EasyCorp\Bundle\EasyAdminBundle\Config\Option\CacheKey;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\CrudContext;
use EasyCorp\Bundle\EasyAdminBundle\Context\DashboardContext;
use EasyCorp\Bundle\EasyAdminBundle\Provider\AdminContextProvider;
use EasyCorp\Bundle\EasyAdminBundle\Registry\AdminControllerRegistry;
use EasyCorp\Bundle\EasyAdminBundle\Registry\CrudFormControllerFinder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class CrudFormControllerFinderTest extends TestCase
{
    #[DataProvider('provideCurrentDashboards')]
    public function testFindByEntity(string $currentDashboardFqcn, string $entityFqcn, ?string $expectedCrudControllerFqcn): void
    {
        $cache = new ArrayAdapter();

        // the order matters: the last CRUD controller registered for an entity wins among equals
        $item = $cache->getItem(CacheKey::CRUD_FQCN_TO_ENTITY_FQCN);
        $item->set([
            'App\Controller\GuestUserCrudController' => 'App\Entity\User',
            'App\Controller\InvoiceCrudController' => 'App\Entity\Invoice',
            'App\Controller\UserCrudController' => 'App\Entity\User',
            'App\Controller\ArchivedInvoiceCrudController' => 'App\Entity\Invoice',
        ]);
        $cache->save($item);

        $allPages = static fn (string $prefix): array => ['index' => $prefix.'_index', 'new' => $prefix.'_new', 'edit' => $prefix.'_edit', 'detail' => $prefix.'_detail'];

        $item = $cache->getItem(CacheKey::ROUTE_ATTRIBUTES_TO_NAME);
        $item->set([
            'App\Controller\DashboardController' => [
                '' => ['' => 'admin'],
                'App\Controller\GuestUserCrudController' => $allPages('admin_guest_user'),
                'App\Controller\InvoiceCrudController' => $allPages('admin_invoice'),
                'App\Controller\UserCrudController' => $allPages('admin_user'),
                'App\Controller\ArchivedInvoiceCrudController' => $allPages('admin_archived_invoice'),
            ],
            'App\Controller\GuestDashboardController' => [
                '' => ['' => 'admin_guest'],
                'App\Controller\GuestUserCrudController' => $allPages('admin_guest_guest_user'),
            ],
            'App\Controller\SharedActionDashboardController' => [
                '' => ['' => 'admin_shared_action'],
                'App\Controller\GuestUserCrudController' => $allPages('admin_shared_action_guest_user'),
                'App\Controller\InvoiceCrudController' => ['summary' => 'admin_shared_action_invoice_summary'],
                'App\Controller\UserCrudController' => ['summary' => 'admin_shared_action_user_summary'],
            ],
            'App\Controller\DeniedFormsDashboardController' => [
                '' => ['' => 'admin_denied_forms'],
                'App\Controller\GuestUserCrudController' => $allPages('admin_denied_forms_guest_user'),
                'App\Controller\UserCrudController' => ['index' => 'admin_denied_forms_user_index', 'detail' => 'admin_denied_forms_user_detail'],
            ],
            'App\Controller\DeniedEditDashboardController' => [
                '' => ['' => 'admin_denied_edit'],
                'App\Controller\GuestUserCrudController' => $allPages('admin_denied_edit_guest_user'),
                'App\Controller\UserCrudController' => ['index' => 'admin_denied_edit_user_index', 'new' => 'admin_denied_edit_user_new'],
            ],
            'App\Controller\SplitPagesDashboardController' => [
                '' => ['' => 'admin_split_pages'],
                'App\Controller\GuestUserCrudController' => ['new' => 'admin_split_pages_guest_user_new', 'edit' => 'admin_split_pages_guest_user_edit'],
                'App\Controller\UserCrudController' => ['index' => 'admin_split_pages_user_index'],
            ],
            'App\Controller\ReadOnlyDashboardController' => [
                '' => ['' => 'admin_read_only'],
                'App\Controller\GuestUserCrudController' => ['index' => 'admin_read_only_guest_user_index'],
                'App\Controller\UserCrudController' => ['summary' => 'admin_read_only_user_summary'],
            ],
        ]);
        $cache->save($item);

        $requestStack = new RequestStack();
        $adminContext = AdminContext::forTesting(
            crudContext: CrudContext::forTesting(adminControllers: new AdminControllerRegistry($cache, new AdminContextProvider($requestStack))),
            dashboardContext: DashboardContext::forTesting(dashboardControllerFqcn: $currentDashboardFqcn),
        );
        $requestStack->push(new Request(attributes: [EA::CONTEXT_REQUEST_ATTRIBUTE => $adminContext]));

        $this->assertSame($expectedCrudControllerFqcn, (new CrudFormControllerFinder($cache))->findByEntity($entityFqcn, $adminContext));
    }

    public static function provideCurrentDashboards(): iterable
    {
        yield 'controllers with the same pages: the last registered one' => ['App\Controller\DashboardController', 'App\Entity\User', 'App\Controller\UserCrudController'];
        yield 'controller that only shares a custom action is not preferred over the one with form pages' => ['App\Controller\SharedActionDashboardController', 'App\Entity\User', 'App\Controller\GuestUserCrudController'];
        yield 'controller without form pages is not preferred over the one with form pages' => ['App\Controller\DeniedFormsDashboardController', 'App\Entity\User', 'App\Controller\GuestUserCrudController'];
        yield 'controller with some form page is not preferred over the one with all form pages' => ['App\Controller\DeniedEditDashboardController', 'App\Entity\User', 'App\Controller\GuestUserCrudController'];
        yield 'controller with only the index page is not preferred over the one with only form pages' => ['App\Controller\SplitPagesDashboardController', 'App\Entity\User', 'App\Controller\GuestUserCrudController'];
        yield 'controller that only shares a custom action is not preferred over the one with an index page' => ['App\Controller\ReadOnlyDashboardController', 'App\Entity\User', 'App\Controller\GuestUserCrudController'];
        // ArchivedInvoiceCrudController is registered last and it's not available in this dashboard, so
        // it would be returned if the controller that only shares a custom action were discarded
        yield 'controller that only shares a custom action is still used when it is the only one in the dashboard' => ['App\Controller\SharedActionDashboardController', 'App\Entity\Invoice', 'App\Controller\InvoiceCrudController'];
        yield 'dashboard without a controller for the entity falls back to the application-wide one' => ['App\Controller\GuestDashboardController', 'App\Entity\Invoice', 'App\Controller\ArchivedInvoiceCrudController'];
        yield 'unknown entity returns null' => ['App\Controller\GuestDashboardController', 'App\Entity\Product', null];
    }
}
