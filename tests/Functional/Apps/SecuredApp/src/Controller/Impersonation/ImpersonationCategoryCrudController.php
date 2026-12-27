<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\Impersonation;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Http\Impersonate\ImpersonateUrlGenerator;

/**
 * @extends AbstractCrudController<Category>
 */
class ImpersonationCategoryCrudController extends AbstractCrudController
{
    public function __construct(
        #[Autowire(service: 'security.impersonate_url_generator')]
        private readonly ImpersonateUrlGenerator $impersonateUrlGenerator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Category::class;
    }

    public function configureActions(Actions $actions): Actions
    {
        $impersonate = Action::new('impersonate', 'Impersonate')
            ->linkToUrl(fn (): string => $this->impersonateUrlGenerator->generateImpersonationPath('admin'))
            ->createAsGlobalAction();

        return $actions
            ->add(Crud::PAGE_INDEX, $impersonate)
            ->setPermission('impersonate', 'ROLE_SUPER_ADMIN');
    }
}
