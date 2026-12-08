<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ColorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\FieldTestEntity;

/**
 * A color field whose formatted value is HTML that includes another value of the entity.
 *
 * @extends AbstractCrudController<FieldTestEntity>
 */
class FieldTestEntityFormattedColorCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return FieldTestEntity::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield ColorField::new('colorField')
            ->showValue()
            ->formatValue(static fn (?string $value, FieldTestEntity $entity): string => sprintf(
                '<b title="%s">%s</b>',
                htmlspecialchars((string) $entity->getTextField(), \ENT_QUOTES),
                htmlspecialchars((string) $value, \ENT_QUOTES),
            ));
    }
}
