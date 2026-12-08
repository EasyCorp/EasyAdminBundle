<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Security\InactiveCategoryVoter;

/**
 * Used by CustomActionEntityPermissionTest. Same custom actions, but the entity permission
 * denies the NULL subject to the users who aren't admins (they can't create categories).
 */
class CreationDeniedCustomActionCategoryCrudController extends EntityPermissionCustomActionCategoryCrudController
{
    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityPermission(InactiveCategoryVoter::MANAGE_INACTIVE_CATEGORY);
    }
}
