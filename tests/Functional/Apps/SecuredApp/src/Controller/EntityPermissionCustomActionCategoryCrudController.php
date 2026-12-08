<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Security\ActiveOrNewCategoryVoter;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\Response;

/**
 * Used by CustomActionEntityPermissionTest. The same voter decides the entity permission
 * and the permission of a custom action; that voter grants the NULL subject of the entities
 * that don't exist yet. The custom action methods don't use the entity of the admin context.
 *
 * @extends AbstractCrudController<Category>
 */
class EntityPermissionCustomActionCategoryCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Category::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityPermission(ActiveOrNewCategoryVoter::MANAGE_ACTIVE_OR_NEW_CATEGORY);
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
        $archive = Action::new('archive')->linkToCrudAction('archiveCategory');
        $preview = Action::new('preview')->linkToCrudAction('previewCategory');

        return $actions
            ->add(Crud::PAGE_INDEX, $archive)
            ->add(Crud::PAGE_INDEX, $preview)
            ->setPermission('archive', ActiveOrNewCategoryVoter::MANAGE_ACTIVE_OR_NEW_CATEGORY);
    }

    #[AdminRoute('/{id}/archive')]
    public function archiveCategory(#[MapEntity] Category $category): Response
    {
        return new Response(sprintf('Category "%s" archived', $category->getName()));
    }

    #[AdminRoute]
    public function previewCategory(): Response
    {
        return new Response('Category previewed');
    }
}
