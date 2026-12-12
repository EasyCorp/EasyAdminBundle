<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Upload;

use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\FileField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Synthetic\FieldTestEntity;

/**
 * Stores each uploaded file in a directory named after it. Add the "failSave" query
 * parameter to make saving the entity fail after the uploaded files are processed, and
 * the "storedFile" query parameter to create new entities that already have that file.
 *
 * @extends AbstractCrudController<FieldTestEntity>
 */
class FileUploadSaveCrudController extends AbstractCrudController
{
    public const STORAGE = 'file_upload_save.storage';
    public const UPLOAD_DIR = 'public/uploads/file_upload_save/';
    public const FLYSYSTEM_UPLOAD_DIR = 'file_upload_save/';

    public static function getEntityFqcn(): string
    {
        return FieldTestEntity::class;
    }

    public function configureFields(string $pageName): iterable
    {
        foreach ([
            FileField::new('fileField'),
            FileField::new('multipleFileField')->setFormTypeOption('multiple', true),
            ImageField::new('imageField'),
        ] as $field) {
            if ($this->getContext()?->getRequest()->query->getBoolean('keepReplacedFiles')) {
                $field->keepReplacedFile();
            }

            if ($this->getContext()?->getRequest()->query->getBoolean('flysystem')) {
                $field
                    ->setFlysystemStorage(self::STORAGE)
                    ->setFlysystemUrlPrefix('/storage/')
                    ->setUploadDir(self::FLYSYSTEM_UPLOAD_DIR);
            } else {
                $field->setUploadDir(self::UPLOAD_DIR);
            }

            yield $field
                ->setUploadedFileNamePattern('[name]/[contenthash].[extension]')
                ->setRequired(false);
        }
    }

    public function createEntity(string $entityFqcn): FieldTestEntity
    {
        $entity = new FieldTestEntity();
        $storedFile = $this->getContext()?->getRequest()->query->getString('storedFile') ?? '';
        if ('' !== $storedFile) {
            $entity->setFileField($storedFile)->setMultipleFileField([$storedFile])->setImageField($storedFile);
        }

        return $entity;
    }

    public function persistEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->failIfRequested();

        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, object $entityInstance): void
    {
        $this->failIfRequested();

        parent::updateEntity($entityManager, $entityInstance);
    }

    private function failIfRequested(): void
    {
        if ($this->getContext()?->getRequest()->query->getBoolean('failSave')) {
            throw new \RuntimeException('Saving the entity failed.');
        }
    }
}
