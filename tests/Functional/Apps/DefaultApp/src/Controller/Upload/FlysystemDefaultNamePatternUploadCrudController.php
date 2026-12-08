<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Upload;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\FileField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\FieldTestEntity;

/**
 * @extends AbstractCrudController<FieldTestEntity>
 */
class FlysystemDefaultNamePatternUploadCrudController extends AbstractCrudController
{
    public const UPLOAD_DIR = 'uploads/';

    public static function getEntityFqcn(): string
    {
        return FieldTestEntity::class;
    }

    public function configureFields(string $pageName): iterable
    {
        foreach ([
            FileField::new('fileField'),
            ImageField::new('imageField'),
        ] as $field) {
            yield $field
                ->setFlysystemStorage(FlysystemNameAsDirectoryUploadCrudController::STORAGE)
                ->setFlysystemUrlPrefix('/storage/')
                ->setUploadDir(self::UPLOAD_DIR)
                ->setRequired(false);
        }
    }
}
