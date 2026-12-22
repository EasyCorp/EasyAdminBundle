<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Actions;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests the actions that are rendered as forms and ask for confirmation.
 *
 * @extends AbstractCrudController<Category>
 */
class ConfirmationFormActionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Category::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name');
    }

    public function configureActions(Actions $actions): Actions
    {
        $globalAction = Action::new('globalFormAction', 'Global Form Action')
            ->linkToCrudAction('runGlobalAction')
            ->createAsGlobalAction()
            ->renderAsForm()
            ->askConfirmation('Run the global action?');

        $entityAction = Action::new('entityFormAction', 'Entity Form Action')
            ->linkToCrudAction('runEntityAction')
            ->renderAsForm()
            ->askConfirmation('Run the entity action?');

        return $actions
            ->add(Crud::PAGE_INDEX, $globalAction)
            ->add(Crud::PAGE_INDEX, $entityAction);
    }

    #[AdminRoute('/run-global-action', 'run_global_action', options: ['methods' => ['POST']])]
    public function runGlobalAction(): Response
    {
        $this->addFlash('success', 'The global action was run.');

        return $this->redirectToIndex();
    }

    #[AdminRoute('/{entityId}/run-entity-action', 'run_entity_action', options: ['methods' => ['POST']])]
    public function runEntityAction(AdminContext $context): Response
    {
        $this->addFlash('success', sprintf('The entity action was run on "%s".', $context->getEntity()->getInstance()->getName()));

        return $this->redirectToIndex();
    }

    private function redirectToIndex(): Response
    {
        return $this->redirect($this->container->get(AdminUrlGenerator::class)->setAction(Action::INDEX)->generateUrl());
    }
}
