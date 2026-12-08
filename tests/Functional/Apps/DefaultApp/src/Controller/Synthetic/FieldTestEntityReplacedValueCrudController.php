<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\FieldTestEntity;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Field\Configurator\MaskedValueConfigurator;

/**
 * Fields whose stored value is replaced by another value, either
 * by MaskedValueConfigurator or by a formatValue() callable.
 *
 * @extends AbstractCrudController<FieldTestEntity>
 *
 * @see MaskedValueConfigurator
 */
class FieldTestEntityReplacedValueCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return FieldTestEntity::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield ArrayField::new('arrayField')->setCustomOption(MaskedValueConfigurator::OPTION_MASKED, true);
        yield ArrayField::new('multipleChoiceField')->formatValue(static fn (): string => 'Formatted 1');
        // the 'index' page can't display a formatted value that is a list
        yield ArrayField::new('collectionField')->onlyOnDetail()->formatValue(static fn (): array => ['Formatted 1', 'Formatted 2']);
    }
}
