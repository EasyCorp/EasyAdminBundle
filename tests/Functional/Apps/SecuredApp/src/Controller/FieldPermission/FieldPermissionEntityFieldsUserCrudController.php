<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\FieldPermission;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * The fields of the 'edit' page depend on the entity being edited, so they can't be
 * created in the requests of other pages. That must not break those pages.
 */
class FieldPermissionEntityFieldsUserCrudController extends FieldPermissionOtherPagesUserCrudController
{
    public function configureFields(string $pageName): iterable
    {
        yield from parent::configureFields($pageName);

        if (Crud::PAGE_EDIT === $pageName) {
            yield TextField::new('email')->setHelp('Email of '.$this->getContext()->getEntity()->getInstance()->getName());
        }
    }
}
