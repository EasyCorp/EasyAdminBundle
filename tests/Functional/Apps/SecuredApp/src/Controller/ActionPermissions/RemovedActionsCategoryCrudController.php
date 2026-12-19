<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\ActionPermissions;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\ActionGroup;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use Symfony\Component\HttpFoundation\Response;

/**
 * Used by RemovedActionAccessTest: it removes or replaces custom actions that
 * have a permission or are disabled. None of the custom action methods check
 * permissions themselves, so any denied access comes from EasyAdmin.
 *
 * @extends AbstractCrudController<Category>
 */
class RemovedActionsCategoryCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Category::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->hideOnForm(),
            TextField::new('name'),
        ];
    }

    public function configureActions(Actions $actions): Actions
    {
        $approve = Action::new('approve')->linkToCrudAction('approveCategory');
        $archive = Action::new('archive')->linkToCrudAction('archiveCategory');
        $preview = Action::new('preview')->linkToCrudAction('previewCategory');
        $publishFromIndex = Action::new('publishFromIndex')->linkToCrudAction('publishCategory');
        $publishFromDetail = Action::new('publishFromDetail')->linkToCrudAction('publishCategory');
        $feature = Action::new('feature')->linkToCrudAction('featureCategory');
        $sendReport = Action::new('sendReport')->createAsGlobalAction()->linkToRoute('secured_admin_removed_actions_category_send_report');
        $exportGroup = ActionGroup::new('export')
            ->createAsGlobalActionGroup()
            ->addAction(Action::new('exportCsv')->linkToCrudAction('exportCategories'))
            ->addAction(Action::new('exportXml')->linkToCrudAction('exportCategoriesAsXml'))
            ->removeAction('exportXml');
        $importGroup = ActionGroup::new('import')
            ->createAsGlobalActionGroup()
            ->addAction(Action::new('importCsv')->linkToCrudAction('importCategories'));

        return $actions
            ->add(Crud::PAGE_INDEX, $approve)
            ->add(Crud::PAGE_INDEX, $archive)
            ->add(Crud::PAGE_INDEX, $preview)
            ->add(Crud::PAGE_INDEX, $publishFromIndex)
            ->add(Crud::PAGE_DETAIL, $publishFromDetail)
            ->add(Crud::PAGE_INDEX, $feature)
            ->add(Crud::PAGE_INDEX, $sendReport)
            ->add(Crud::PAGE_INDEX, $exportGroup)
            ->add(Crud::PAGE_INDEX, $importGroup)
            ->setPermission('approve', 'ROLE_ADMIN')
            ->setPermission('publishFromDetail', 'ROLE_ADMIN')
            ->setPermission('feature', 'ROLE_ADMIN')
            ->setPermission('sendReport', 'ROLE_ADMIN')
            ->setPermission('exportXml', 'ROLE_ADMIN')
            ->setPermission('importCsv', 'ROLE_ADMIN')
            ->disable('archive')
            ->remove(Crud::PAGE_INDEX, 'approve')
            ->remove(Crud::PAGE_INDEX, 'archive')
            ->remove(Crud::PAGE_INDEX, 'preview')
            ->remove(Crud::PAGE_INDEX, 'publishFromIndex')
            ->remove(Crud::PAGE_INDEX, 'sendReport')
            ->remove(Crud::PAGE_INDEX, 'import')
            ->update(Crud::PAGE_INDEX, 'feature', static fn (Action $action): Action => $action->linkToCrudAction('highlightCategory'));
    }

    #[AdminRoute]
    public function approveCategory(): Response
    {
        return new Response('Category approved');
    }

    #[AdminRoute]
    public function archiveCategory(): Response
    {
        return new Response('Category archived');
    }

    #[AdminRoute]
    public function previewCategory(): Response
    {
        return new Response('Category previewed');
    }

    #[AdminRoute]
    public function publishCategory(): Response
    {
        return new Response('Category published');
    }

    #[AdminRoute]
    public function featureCategory(): Response
    {
        return new Response('Category featured');
    }

    #[AdminRoute]
    public function highlightCategory(): Response
    {
        return new Response('Category highlighted');
    }

    #[AdminRoute('/send-report', name: 'send_report')]
    public function sendReport(): Response
    {
        return new Response('Report sent');
    }

    #[AdminRoute]
    public function exportCategories(): Response
    {
        return new Response('Categories exported');
    }

    #[AdminRoute]
    public function exportCategoriesAsXml(): Response
    {
        return new Response('Categories exported as XML');
    }

    #[AdminRoute]
    public function importCategories(): Response
    {
        return new Response('Categories imported');
    }
}
