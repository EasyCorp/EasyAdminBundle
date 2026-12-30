<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Fields\Media;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Upload\FileUploadSaveCrudController;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Form;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The form can't show the stored files that are not found, but
 * saving the entity must not remove them from the database.
 */
final class StoredFileNotFoundTest extends AbstractFieldFunctionalTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=';

    private string $caseDirectory;
    private string $sourceDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->catchExceptions(false);
        $this->client->followRedirects(false);

        // the upload name pattern of the controller stores the uploaded file in a directory with its same name
        $this->caseDirectory = 'case_'.bin2hex(random_bytes(6));
        $this->sourceDir = sys_get_temp_dir().'/stored_file_not_found_'.bin2hex(random_bytes(6));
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

    #[DataProvider('storedValueProvider')]
    public function testStoredValueIsKeptWhenItIsNotChanged(string $property, bool $flysystem, string $storedValue): void
    {
        $storedValue = 'multipleFileField' === $property ? [$this->createStoredFile($flysystem), $storedValue] : $storedValue;

        $savedValue = $this->saveEditForm($property, $flysystem, $storedValue, static function (): void {});

        static::assertSame($storedValue, $savedValue);
    }

    /**
     * @return iterable<string, array{string, bool, string}>
     */
    public static function storedValueProvider(): iterable
    {
        foreach (['fileField', 'multipleFileField', 'imageField'] as $property) {
            foreach ([false, true] as $flysystem) {
                foreach (['missing file' => 'missing.png', 'URL' => 'https://example.com/image.png', 'absolute path' => '/images/image.png'] as $type => $storedValue) {
                    yield $property.' '.$type.($flysystem ? ' with Flysystem' : '') => [$property, $flysystem, $storedValue];
                }
            }
        }
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testUploadedFileReplacesTheMissingOne(bool $flysystem): void
    {
        $savedValue = $this->saveEditForm('imageField', $flysystem, 'missing.png', function (Form $form): void {
            $form['FieldTestEntity[imageField][file]']->upload($this->getSourcePath());
        });

        static::assertSame($this->getStoredPath(), $savedValue);
        static::assertFileExists($this->getUploadDir($flysystem).$this->getStoredPath());
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testUploadedFileIsAddedToTheMissingOnes(bool $flysystem): void
    {
        $existingPath = $this->createStoredFile($flysystem);

        $savedValue = $this->saveEditForm('multipleFileField', $flysystem, ['missing-1.png', $existingPath, 'missing-2.png'], function (Form $form): void {
            $form['FieldTestEntity[multipleFileField][file][0]']->upload($this->getSourcePath());
        });

        static::assertSame(['missing-1.png', $existingPath, 'missing-2.png', $this->getStoredPath()], $savedValue);
        static::assertFileExists($this->getUploadDir($flysystem).$this->getStoredPath());
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testDeletingAFileKeepsTheMissingOnes(bool $flysystem): void
    {
        $existingPath = $this->createStoredFile($flysystem);

        $savedValue = $this->saveEditForm('multipleFileField', $flysystem, ['missing-1.png', $existingPath, 'missing-2.png'], static function (Form $form) use ($existingPath): void {
            $form['FieldTestEntity[multipleFileField][deleted_files]'] = json_encode([$existingPath]);
        });

        static::assertSame(['missing-1.png', 'missing-2.png'], $savedValue);
        static::assertFileDoesNotExist($this->getUploadDir($flysystem).$existingPath);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testDeletingAFileThatDisappearedAfterDisplayingTheForm(bool $flysystem): void
    {
        $existingPath = $this->createStoredFile($flysystem);

        $savedValue = $this->saveEditForm('imageField', $flysystem, $existingPath, function (Form $form) use ($existingPath, $flysystem): void {
            (new Filesystem())->remove($this->getUploadDir($flysystem).$existingPath);
            $form['FieldTestEntity[imageField][deleted_files]'] = json_encode([$existingPath]);
        });

        static::assertNull($savedValue);
    }

    #[TestWith(['imageField', false])]
    #[TestWith(['imageField', true])]
    #[TestWith(['multipleFileField', false])]
    #[TestWith(['multipleFileField', true])]
    public function testDeletingAllFilesDeletesTheMissingOnesToo(string $property, bool $flysystem): void
    {
        $existingPath = $this->createStoredFile($flysystem);
        $multiple = 'multipleFileField' === $property;

        $savedValue = $this->saveEditForm($property, $flysystem, $multiple ? ['missing.png', $existingPath] : 'missing.png', static function (Form $form) use ($property): void {
            $form['FieldTestEntity['.$property.'][delete]']->tick();
        });

        static::assertSame($multiple ? [] : null, $savedValue);
        static::assertSame(!$multiple, is_file($this->getUploadDir($flysystem).$existingPath));
    }

    /**
     * @param string|list<string> $storedValue
     */
    private function saveEditForm(string $property, bool $flysystem, string|array $storedValue, \Closure $fillForm): mixed
    {
        $entity = $this->createFieldTestEntity([$property => $storedValue]);

        $crawler = $this->client->request('GET', $this->getCrudUrl(Action::EDIT, $entity->getId(), ['flysystem' => $flysystem], controllerFqcn: FileUploadSaveCrudController::class));
        static::assertResponseIsSuccessful();
        $form = $crawler->filter('form[name="FieldTestEntity"]')->form();
        $fillForm($form);
        $this->client->submit($form);

        static::assertResponseRedirects();
        $this->entityManager->clear();

        return $this->fieldTestEntities->find($entity->getId())->{'get'.ucfirst($property)}();
    }

    private function createStoredFile(bool $flysystem): string
    {
        $path = $this->caseDirectory.'/existing.png';
        (new Filesystem())->dumpFile($this->getUploadDir($flysystem).$path, base64_decode(self::PNG));

        return $path;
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
}
