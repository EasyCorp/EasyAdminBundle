<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Fields\Media;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Upload\FileUploadSaveCrudController;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Form;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The files removed or replaced in the form are deleted only after the entity is
 * saved, so a failed save doesn't leave the database pointing to deleted files.
 */
final class FileUploadSaveTest extends AbstractFieldFunctionalTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=';

    private string $caseDirectory;
    private string $sourceDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->catchExceptions(false);
        $this->client->followRedirects(false);

        // the uploaded file is named after the case directory, so the upload name
        // pattern of the controller stores it inside that directory
        $this->caseDirectory = 'case_'.bin2hex(random_bytes(6));
        $this->sourceDir = sys_get_temp_dir().'/file_upload_save_'.bin2hex(random_bytes(6));
        (new Filesystem())->dumpFile($this->getSourcePath(), base64_decode(self::PNG));
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove([
            $this->sourceDir,
            $this->getUploadDir(false).$this->caseDirectory,
            $this->getUploadDir(true).$this->caseDirectory,
        ]);

        parent::tearDown();
    }

    #[DataProvider('failedSaveProvider')]
    public function testFilesAreKeptWhenSavingTheEntityFails(string $action, string $property, bool $flysystem, string $change): void
    {
        $oldPath = $this->caseDirectory.'/old.png';
        (new Filesystem())->dumpFile($this->getUploadDir($flysystem).$oldPath, base64_decode(self::PNG));
        $query = ['failSave' => true, 'flysystem' => $flysystem];
        $entityId = null;
        if (Action::EDIT === $action) {
            $entityId = $this->createFieldTestEntity([$property => 'multipleFileField' === $property ? [$oldPath] : $oldPath])->getId();
        } else {
            // the controller creates the new entity with this file
            $query['storedFile'] = $oldPath;
        }

        $crawler = $this->client->request('GET', $this->getCrudUrl($action, $entityId, $query, controllerFqcn: FileUploadSaveCrudController::class));
        static::assertResponseIsSuccessful();
        $form = $crawler->filter('form[name="FieldTestEntity"]')->form();
        $fieldName = 'FieldTestEntity['.$property.']';
        if ('delete' === $change) {
            $form[$fieldName.'[delete]']->tick();
        } elseif ('deleted_files' === $change) {
            $card = $crawler->filter(sprintf('#FieldTestEntity_%s_file', $property))->closest('[data-ea-fileupload-field]')->filter('.ea-fileupload-card');
            $form[$fieldName.'[deleted_files]'] = json_encode([$card->attr('data-filename')]);
        } else {
            $form[$this->getFileInputName($property)]->upload($this->getSourcePath());
        }

        $this->submitFormThatFailsToSave($form);

        static::assertFileExists($this->getUploadDir($flysystem).$oldPath);
    }

    #[DataProvider('propertyAndStorageProvider')]
    public function testDeletedFileIsNotDeletedAfterSaveWhenANewFileWasStoredAtItsPath(string $property, bool $flysystem): void
    {
        // the "keep" policy stores the new file with the same name as the existing one
        $storedPath = $this->getStoredPath();
        (new Filesystem())->dumpFile($this->getUploadDir($flysystem).$storedPath, base64_decode(self::PNG));
        $multiple = 'multipleFileField' === $property;
        $entity = $this->createFieldTestEntity([$property => $multiple ? [$storedPath] : $storedPath]);

        $crawler = $this->client->request('GET', $this->getCrudUrl(Action::EDIT, $entity->getId(), ['keepReplacedFiles' => true, 'flysystem' => $flysystem], controllerFqcn: FileUploadSaveCrudController::class));
        static::assertResponseIsSuccessful();
        $form = $crawler->filter('form[name="FieldTestEntity"]')->form();
        $form['FieldTestEntity['.$property.'][delete]']->tick();
        $form[$this->getFileInputName($property)]->upload($this->getSourcePath());
        $this->client->submit($form);

        static::assertResponseRedirects();
        static::assertFileExists($this->getUploadDir($flysystem).$storedPath);
        $this->entityManager->clear();
        $getter = 'get'.ucfirst($property);
        static::assertSame($multiple ? [$storedPath] : $storedPath, $this->fieldTestEntities->find($entity->getId())->{$getter}());
    }

    public static function failedSaveProvider(): iterable
    {
        foreach ([Action::EDIT, Action::NEW] as $action) {
            foreach (self::propertyAndStorageProvider() as $name => [$property, $flysystem]) {
                yield $action.' '.$name.' delete all' => [$action, $property, $flysystem, 'delete'];
                yield $action.' '.$name.' individual deletion' => [$action, $property, $flysystem, 'deleted_files'];
                // a multiple field adds the uploaded file instead of replacing the existing one
                if ('multipleFileField' !== $property) {
                    yield $action.' '.$name.' upload' => [$action, $property, $flysystem, 'upload'];
                }
            }
        }
    }

    public static function propertyAndStorageProvider(): iterable
    {
        foreach (['fileField', 'multipleFileField', 'imageField'] as $property) {
            yield $property => [$property, false];
            yield $property.' with Flysystem' => [$property, true];
        }
    }

    private function submitFormThatFailsToSave(Form $form): void
    {
        try {
            $this->client->submit($form);
            static::fail('Saving the entity was expected to fail.');
        } catch (\RuntimeException $exception) {
            static::assertSame('Saving the entity failed.', $exception->getMessage());
        }
    }

    private function getUploadDir(bool $flysystem): string
    {
        return $flysystem
            ? self::getContainer()->getParameter('test.file_upload_save_storage_dir').'/'.FileUploadSaveCrudController::FLYSYSTEM_UPLOAD_DIR
            : self::getContainer()->getParameter('kernel.project_dir').'/'.FileUploadSaveCrudController::UPLOAD_DIR;
    }

    private function getSourcePath(): string
    {
        return $this->sourceDir.'/'.$this->caseDirectory.'.png';
    }

    private function getStoredPath(): string
    {
        return $this->caseDirectory.'/'.sha1(base64_decode(self::PNG)).'.png';
    }

    private function getFileInputName(string $property): string
    {
        return 'FieldTestEntity['.$property.'][file]'.('multipleFileField' === $property ? '[0]' : '');
    }
}
