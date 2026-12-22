<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Form\Type;

use EasyCorp\Bundle\EasyAdminBundle\Config\Option\ReplacedFileBehavior;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\FileUploadType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Model\FlysystemFile;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Extension\Validator\ViolationMapper\ViolationMapperInterface;
use Symfony\Component\Form\FormExtensionInterface;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validation;

final class FileUploadTypeFlysystemTest extends TypeTestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir().'/ea_test_'.bin2hex(random_bytes(4));
        mkdir($this->projectDir.'/public/uploads/files', 0777, true);
        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        if (is_dir($this->projectDir)) {
            (new Filesystem())->remove($this->projectDir);
        }
    }

    /**
     * @return FormExtensionInterface[]
     */
    protected function getExtensions(?ViolationMapperInterface $violationMapper = null): array
    {
        $type = new FileUploadType($this->projectDir, new Filesystem());
        $validator = Validation::createValidator();

        return [
            new PreloadedExtension([$type], []),
            new ValidatorExtension($validator),
        ];
    }

    public function testUploadDirNormalizerSkipsLocalCheckForFlysystem(): void
    {
        $fs = $this->createStub(FilesystemOperator::class);

        // This should not throw even though the directory doesn't exist locally
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'remote/uploads',
            'flysystem_storage' => $fs,
        ]);

        $this->assertSame('remote/uploads/', $form->getConfig()->getOption('upload_dir'));
    }

    public function testUploadDirNormalizerAddsTrailingSlashForFlysystem(): void
    {
        $fs = $this->createStub(FilesystemOperator::class);

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'remote/uploads',
            'flysystem_storage' => $fs,
        ]);

        $this->assertStringEndsWith('/', $form->getConfig()->getOption('upload_dir'));
    }

    public function testDataClassIsNullForSingleFileFlysystem(): void
    {
        $fs = $this->createStub(FilesystemOperator::class);

        // for a single file (multiple => false) with Flysystem storage, the
        // data_class must NOT be File::class, because the model transformer
        // produces a FlysystemFile (which does not extend File). See issue #7694.
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'remote/uploads',
            'flysystem_storage' => $fs,
        ]);

        $this->assertNull($form->getConfig()->getOption('data_class'));
    }

    public function testSingleFileFlysystemAcceptsExistingFlysystemFileAsData(): void
    {
        $fs = $this->createMock(FilesystemOperator::class);
        $fs->method('fileExists')->willReturn(true);
        $fs->method('fileSize')->willReturn(1234);

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'remote/uploads',
            'flysystem_storage' => $fs,
        ]);

        // setting an existing stored path triggers the model transformer to
        // build a FlysystemFile as the form's norm data. Before the fix, Symfony
        // rejected it because data_class was File::class. This must now succeed.
        $form->setData('some/existing.pdf');

        $normData = $form->getNormData();
        $this->assertInstanceOf(FlysystemFile::class, $normData);
        $this->assertSame('remote/uploads/some/existing.pdf', $normData->getPathname());
    }

    public function testUrlPrefixEncodesTheCharactersThatEndTheUrlPath(): void
    {
        $fs = $this->createMock(FilesystemOperator::class);
        $fs->method('fileExists')->willReturn(true);
        $fs->method('fileSize')->willReturn(1234);

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'remote/uploads',
            'flysystem_storage' => $fs,
            'flysystem_url_prefix' => '/storage/',
            'multiple' => true,
        ]);
        $form->setData(['remote/uploads/report.svg?.txt', 'remote/uploads/report.svg#.txt']);

        $view = $form->createView();

        $this->assertSame(['remote/uploads/report.svg?.txt', 'remote/uploads/report.svg#.txt'], $view->vars['currentFileNames']);
        $this->assertSame(['/storage/remote/uploads/report.svg%3F.txt', '/storage/remote/uploads/report.svg%23.txt'], $view->vars['currentFileUrls']);
    }

    public function testFileNamesAndUrlsKeepTheKeysOfTheFiles(): void
    {
        $fs = $this->createMock(FilesystemOperator::class);
        $fs->method('fileExists')->willReturn(true);
        $fs->method('fileSize')->willReturn(1234);

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'remote/uploads',
            'flysystem_storage' => $fs,
            'flysystem_url_prefix' => '/storage/',
            'multiple' => true,
        ]);
        $form->setData([1 => 'file1.png', 2 => 'file2.png']);

        $view = $form->createView();

        $this->assertSame([1, 2], array_keys($view->vars['currentFiles']));
        $this->assertSame([1 => 'file1.png', 2 => 'file2.png'], $view->vars['currentFileNames']);
        $this->assertSame([1 => '/storage/file1.png', 2 => '/storage/file2.png'], $view->vars['currentFileUrls']);
    }

    public function testKeepOrFailFlysystemFileDoesNotExistReturnsFilename(): void
    {
        $fs = $this->createMock(FilesystemOperator::class);
        $fs->method('fileExists')->willReturn(false);

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'remote/uploads',
            'flysystem_storage' => $fs,
            'replaced_file_behavior' => ReplacedFileBehavior::KEEP_OR_FAIL,
        ]);

        // The KEEP_OR_FAIL callable is wired into the StringToFileTransformer in buildForm.
        // Test it via the model transformer: reverseTransform an UploadedFile → should return the filename.
        $tmpFile = tempnam(sys_get_temp_dir(), 'ea_test_');
        file_put_contents($tmpFile, 'test');
        $uploaded = new UploadedFile($tmpFile, 'test.pdf', 'application/pdf', null, true);

        $transformers = $form->getConfig()->getModelTransformers();
        $result = $transformers[0]->reverseTransform($uploaded);

        $this->assertSame('test.pdf', $result);

        @unlink($tmpFile);
    }

    public function testKeepOrFailFlysystemFileExistsThrows(): void
    {
        $fs = $this->createMock(FilesystemOperator::class);
        $fs->method('fileExists')->willReturn(true);

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'remote/uploads',
            'flysystem_storage' => $fs,
            'replaced_file_behavior' => ReplacedFileBehavior::KEEP_OR_FAIL,
        ]);

        $tmpFile = tempnam(sys_get_temp_dir(), 'ea_test_');
        file_put_contents($tmpFile, 'test');
        $uploaded = new UploadedFile($tmpFile, 'test.pdf', 'application/pdf', null, true);

        $transformers = $form->getConfig()->getModelTransformers();

        $this->expectException(TransformationFailedException::class);
        try {
            $transformers[0]->reverseTransform($uploaded);
        } finally {
            @unlink($tmpFile);
        }
    }
}
