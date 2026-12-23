<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Form\Type;

use EasyCorp\Bundle\EasyAdminBundle\Config\Option\ReplacedFileBehavior;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\FileUploadType;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Extension\Validator\ViolationMapper\ViolationMapperInterface;
use Symfony\Component\Form\FormExtensionInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\GroupSequence;
use Symfony\Component\Validator\Validation;

final class FileUploadTypeTest extends TypeTestCase
{
    private string $projectDir;
    private string $externalDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir().'/ea_test_project_'.bin2hex(random_bytes(4));
        mkdir($this->projectDir.'/public/uploads/files', 0777, true);
        $this->externalDir = sys_get_temp_dir().'/ea_test_external_'.bin2hex(random_bytes(4));
        mkdir($this->externalDir, 0777, true);
        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $filesystem = new Filesystem();
        foreach ([$this->projectDir, $this->externalDir] as $dir) {
            if (is_dir($dir)) {
                $filesystem->remove($dir);
            }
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
            new HttpFoundationExtension(),
        ];
    }

    public function testRelativeUploadDirIsResolvedFromProjectDir(): void
    {
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'public/uploads/files',
        ]);

        $this->assertSame($this->projectDir.'/public/uploads/files/', $form->getConfig()->getOption('upload_dir'));
    }

    public function testUploadFilenameNamedLikeAPhpFunctionIsNotCalled(): void
    {
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'public/uploads/files',
            'upload_filename' => 'basename',
        ]);

        $filePath = $this->externalDir.'/report.txt';
        file_put_contents($filePath, 'some contents');
        $uploadFilename = $form->getConfig()->getOption('upload_filename');

        $this->assertSame('basename', $uploadFilename(new UploadedFile($filePath, 'report.txt', null, null, true)));
    }

    public function testUploadFilenameWithoutContentHashSkipsHashingTheFile(): void
    {
        $file = $this->createMock(UploadedFile::class);
        $file->method('getClientOriginalName')->willReturn('report.txt');
        $file->expects($this->never())->method('getRealPath');

        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'public/uploads/files',
            'upload_filename' => '[name]',
        ]);

        $this->assertSame('report', $form->getConfig()->getOption('upload_filename')($file));
    }

    #[TestWith(['[name]', 'page.php.png', 'page-php'])]
    #[TestWith(['[name]', 'page.PHP..png', 'page-PHP-'])]
    #[TestWith(['[name]', '.htaccess.png', '-htaccess'])]
    #[TestWith(['[name]', 'page.png', 'page'])]
    #[TestWith(['uploads.v2/[name]-[slug]', 'page.php.png', 'uploads.v2/page-php-page-php'])]
    #[TestWith(['[name].[extension]', 'page.v2.png', 'page.v2.png'])]
    #[TestWith(['[name]/photo.[extension]', 'page.v2.png', 'page.v2/photo.png'])]
    public function testNamePlaceholderDoesNotTakeTheStoredExtensionFromTheClientFileName(string $pattern, string $clientName, string $expectedName): void
    {
        $filePath = $this->externalDir.'/uploaded';
        file_put_contents($filePath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $file = new UploadedFile($filePath, $clientName, null, null, true);

        foreach ([$pattern, static fn (UploadedFile $file): string => $pattern] as $patternOrCallable) {
            $form = $this->factory->create(FileUploadType::class, null, [
                'upload_dir' => 'public/uploads/files',
                'upload_filename' => $patternOrCallable,
            ]);

            $this->assertSame($expectedName, $form->getConfig()->getOption('upload_filename')($file));
        }
    }

    public function testCallableUploadFilenameCanRequestContentHash(): void
    {
        $filePath = $this->externalDir.'/report.txt';
        file_put_contents($filePath, 'some contents');
        $file = new UploadedFile($filePath, 'report.txt', null, null, true);
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'public/uploads/files',
            'upload_filename' => static fn (UploadedFile $file): string => '[contenthash]-'.$file->getClientOriginalName(),
        ]);

        $this->assertSame(sha1('some contents').'-report.txt', $form->getConfig()->getOption('upload_filename')($file));
    }

    #[DataProvider('provideFileConstraintsAndStoredExtensions')]
    public function testExtensionPlaceholderUsesTheExtensionAllowedByFileConstraints(array $fileConstraints, string $clientFileName, string $expectedFileName): void
    {
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'public/uploads/files',
            'upload_filename' => '[name].[extension]',
            'file_constraints' => $fileConstraints,
        ]);

        $filePath = $this->externalDir.'/upload.tmp';
        file_put_contents($filePath, '<!DOCTYPE html><html><body>Document 1</body></html>');
        $uploadFilename = $form->getConfig()->getOption('upload_filename');

        $this->assertSame($expectedFileName, $uploadFilename(new UploadedFile($filePath, $clientFileName, null, null, true)));
    }

    public static function provideFileConstraintsAndStoredExtensions(): iterable
    {
        // Symfony doesn't know the MIME types of '.ofx' files, so it only checks the extension of
        // the file name; the extension guessed from the unchecked contents would be '.html'
        yield 'extension without MIME types' => [[new File(extensions: ['pdf', 'ofx'])], 'statement.ofx', 'statement.ofx'];
        yield 'extension in uppercase' => [[new File(extensions: ['ofx'])], 'statement.OFX', 'statement.ofx'];
        yield 'extension with an empty list of MIME types' => [[new File(extensions: ['ofx' => []])], 'statement.ofx', 'statement.ofx'];
        yield 'extension in another constraint' => [[new File(maxSize: '1M'), new File(extensions: ['ofx'])], 'statement.ofx', 'statement.ofx'];
        yield 'extension with explicit MIME types' => [[new File(extensions: ['ofx' => ['text/*']])], 'statement.ofx', 'statement.ofx'];
        yield 'extension and MIME types options' => [[new File(mimeTypes: ['application/pdf', 'text/*'], extensions: ['pdf', 'csv'])], 'statement.csv', 'statement.csv'];
        yield 'extension with known MIME types' => [[new File(extensions: ['pdf', 'ofx'])], 'statement.pdf', 'statement.pdf'];

        yield 'no constraints' => [[], 'statement.ofx', 'statement.html'];
        yield 'constraint without extensions' => [[new File(maxSize: '1M')], 'statement.ofx', 'statement.html'];
        yield 'extension that is not allowed' => [[new File(extensions: ['ofx'])], 'statement.cfg', 'statement.html'];
    }

    public function testAbsoluteUploadDirOutsideProjectDirIsKeptAsIs(): void
    {
        // absolute paths outside the project dir must not be re-rooted under it. See issue #7459.
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => $this->externalDir,
        ]);

        $this->assertSame($this->externalDir.'/', $form->getConfig()->getOption('upload_dir'));
    }

    public function testAbsoluteUploadDirInsideProjectDirIsNotPrefixedAgain(): void
    {
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => $this->projectDir.'/public/uploads/files/',
        ]);

        $this->assertSame($this->projectDir.'/public/uploads/files/', $form->getConfig()->getOption('upload_dir'));
    }

    public function testDownloadPathIsRelativeToPublicDir(): void
    {
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => $this->projectDir.'/public/uploads/files/',
        ]);

        $this->assertSame('uploads/files/', $form->getConfig()->getOption('download_path'));
    }

    public function testDownloadPathIsNullForUploadDirsOutsidePublicDir(): void
    {
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => $this->externalDir,
        ]);

        $this->assertNull($form->getConfig()->getOption('download_path'));
    }

    public function testExplicitDownloadPathIsKept(): void
    {
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => $this->externalDir,
            'download_path' => 'custom/path/',
        ]);

        $this->assertSame('custom/path/', $form->getConfig()->getOption('download_path'));
    }

    #[DataProvider('provideDeletionSubmissions')]
    public function testSubmittedDeletionIsIgnoredWhenDeleteIsNotAllowed(bool $multiple, array $submittedData): void
    {
        touch($this->projectDir.'/public/uploads/files/foo.txt');
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'public/uploads/files',
            'multiple' => $multiple,
            'allow_delete' => false,
        ]);
        $form->setData($multiple ? ['foo.txt'] : 'foo.txt');

        $form->submit($submittedData);

        $this->assertTrue($form->isSynchronized());
        $this->assertSame($multiple ? ['foo.txt'] : 'foo.txt', $form->getData());
        $this->assertFalse($form->getConfig()->getAttribute('state')->isModified());
    }

    #[DataProvider('provideDeletionSubmissions')]
    public function testSubmittedDeletionIsAppliedWhenDeleteIsAllowed(bool $multiple, array $submittedData): void
    {
        touch($this->projectDir.'/public/uploads/files/foo.txt');
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'public/uploads/files',
            'multiple' => $multiple,
        ]);
        $form->setData($multiple ? ['foo.txt'] : 'foo.txt');

        $form->submit($submittedData);

        $this->assertTrue($form->isSynchronized());
        $this->assertSame($multiple ? [] : null, $form->getData());
        $this->assertTrue($form->getConfig()->getAttribute('state')->isModified());
    }

    #[DataProvider('provideGeneratedNamesOfExistingFiles')]
    public function testUploadedFileIsNotWrittenOverAnExistingFileThatMustBeKept(string $generatedName, ?string $expectedStoredName): void
    {
        $uploadDir = $this->projectDir.'/public/uploads/files/';
        mkdir($uploadDir.'docs');
        file_put_contents($uploadDir.'pricing.txt', 'existing');
        file_put_contents($uploadDir.'docs/pricing.txt', 'existing');
        $form = $this->factory->create(FileUploadType::class, null, [
            'upload_dir' => 'public/uploads/files',
            'upload_filename' => static fn (UploadedFile $file): string => $generatedName,
            'replaced_file_behavior' => ReplacedFileBehavior::KEEP_OR_FAIL,
        ]);

        $filePath = $this->externalDir.'/pricing.txt';
        file_put_contents($filePath, 'new');
        $file = new UploadedFile($filePath, 'pricing.txt', null, null, true);
        $form->submit(['file' => $file]);

        $this->assertSame(null !== $expectedStoredName, $form->isSynchronized());
        $this->assertSame($expectedStoredName, $form->getData());

        if (null !== $expectedStoredName) {
            $form->getConfig()->getOption('upload_new')($file, $uploadDir, $form->getData());
            $this->assertStringEqualsFile($uploadDir.$expectedStoredName, 'new');
        }

        $this->assertStringEqualsFile($uploadDir.'pricing.txt', 'existing');
        $this->assertStringEqualsFile($uploadDir.'docs/pricing.txt', 'existing');
    }

    public static function provideGeneratedNamesOfExistingFiles(): iterable
    {
        yield 'existing file' => ['docs/pricing.txt', null];
        yield 'existing file, backslash as separator' => ['docs\\pricing.txt', null];
        yield 'existing file, backslash before the separator' => ['docs\\/pricing.txt', null];
        yield 'existing file, trailing slash' => ['docs/pricing.txt/', null];
        yield 'existing file, trailing backslash' => ['docs/pricing.txt\\', null];
        yield 'new file in a subdirectory' => ['other/pricing.txt', 'other/pricing.txt'];
        yield 'new file in a subdirectory, backslash as separator' => ['other\\pricing.txt', 'other/pricing.txt'];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideParentValidationGroups')]
    public function testFileConstraintsRunWithTheValidationGroupsOfTheParentForm(mixed $parentValidationGroups, array $options, bool $expectedIsValid): void
    {
        $form = $this->factory->createBuilder(FormType::class, null, ['validation_groups' => $parentValidationGroups])
            ->add('document', FileUploadType::class, $options + [
                'upload_dir' => $this->externalDir,
                'file_constraints' => [new File(mimeTypes: ['application/pdf'])],
            ])
            ->getForm();

        $filePath = $this->externalDir.'/document.pdf';
        file_put_contents($filePath, '<!DOCTYPE html><html><body>Document 1</body></html>');
        $file = new UploadedFile($filePath, 'document.pdf', 'application/pdf', null, true);

        $form->submit(['document' => ['file' => ($options['multiple'] ?? false) ? [$file] : $file]]);

        $this->assertSame($expectedIsValid, $form->isValid());
        $this->assertCount($expectedIsValid ? 0 : 1, $form->get('document')->getErrors(true));
    }

    #[DataProvider('provideFilesUploadedInTheSameSubmission')]
    public function testFilesUploadedInTheSameSubmissionDontShareTheirName(array $options, array $storedFiles, array $expectedData): void
    {
        // the uploaded files are not stored when the form is submitted, so the names given to
        // the other files of the submission must be considered taken (like the stored ones)
        foreach ($storedFiles as $storedFile) {
            touch($this->externalDir.'/'.$storedFile);
        }
        $form = $this->factory->createBuilder()
            ->add('document', FileUploadType::class, $options + ['upload_dir' => $this->externalDir])
            ->add('signedCopy', FileUploadType::class, $options + ['upload_dir' => $this->externalDir])
            ->add('attachments', FileUploadType::class, $options + ['upload_dir' => $this->externalDir, 'multiple' => true])
            ->add('other', FileUploadType::class, $options + ['upload_dir' => $this->projectDir.'/public/uploads/files'])
            ->getForm();

        $form->submit([
            'document' => ['file' => $this->createUploadedFile('contract.txt')],
            'signedCopy' => ['file' => $this->createUploadedFile('contract.txt')],
            'attachments' => ['file' => [$this->createUploadedFile('contract.txt'), $this->createUploadedFile('contract.txt')]],
            'other' => ['file' => $this->createUploadedFile('contract.txt')],
        ]);

        $this->assertSame($expectedData, array_map(static fn (FormInterface $child): mixed => $child->isSynchronized() ? $child->getData() : false, $form->all()));
    }

    public static function provideFilesUploadedInTheSameSubmission(): iterable
    {
        yield 'default behavior' => [
            [],
            [],
            ['document' => 'contract.txt', 'signedCopy' => 'contract_1.txt', 'attachments' => ['contract_2.txt', 'contract_3.txt'], 'other' => 'contract.txt'],
        ];
        yield 'default behavior and a stored file with the same name' => [
            [],
            ['contract.txt'],
            ['document' => 'contract_1.txt', 'signedCopy' => 'contract_2.txt', 'attachments' => ['contract_3.txt', 'contract_4.txt'], 'other' => 'contract.txt'],
        ];
        yield 'keep or fail' => [
            ['replaced_file_behavior' => ReplacedFileBehavior::KEEP_OR_FAIL],
            [],
            ['document' => 'contract.txt', 'signedCopy' => false, 'attachments' => false, 'other' => 'contract.txt'],
        ];
        yield 'keep (files with the same name are overwritten)' => [
            ['replaced_file_behavior' => ReplacedFileBehavior::KEEP],
            [],
            ['document' => 'contract.txt', 'signedCopy' => 'contract.txt', 'attachments' => ['contract.txt', 'contract.txt'], 'other' => 'contract.txt'],
        ];
        yield 'custom callable that returns relative paths' => [
            ['upload_validate' => basename(...)],
            [],
            ['document' => 'contract.txt', 'signedCopy' => 'contract_1.txt', 'attachments' => ['contract_2.txt', 'contract_3.txt'], 'other' => 'contract.txt'],
        ];
        yield 'custom callable that always returns the same path' => [
            ['upload_validate' => static fn (string $path): string => 'contract.txt'],
            [],
            ['document' => 'contract.txt', 'signedCopy' => false, 'attachments' => false, 'other' => 'contract.txt'],
        ];
    }

    public function testFilesUploadedInTheSameSubmissionDontShareNamesThatOnlyDifferInCase(): void
    {
        // in case-insensitive filesystems both names are the same file
        $form = $this->factory->createBuilder()
            ->add('document', FileUploadType::class, ['upload_dir' => $this->externalDir])
            ->add('signedCopy', FileUploadType::class, ['upload_dir' => $this->externalDir])
            ->getForm();

        $form->submit([
            'document' => ['file' => $this->createUploadedFile('Contract.txt')],
            'signedCopy' => ['file' => $this->createUploadedFile('contract.txt')],
        ]);

        $this->assertSame('Contract.txt', $form->get('document')->getData());
        $this->assertSame('contract_1.txt', $form->get('signedCopy')->getData());
    }

    public function testFilesUploadedInTheSameSubmissionDontShareDifferentSpellingsOfAPath(): void
    {
        $form = $this->factory->createBuilder()
            ->add('document', FileUploadType::class, ['upload_dir' => $this->externalDir])
            ->add('signedCopy', FileUploadType::class, ['upload_dir' => $this->externalDir, 'upload_filename' => static fn (UploadedFile $file): string => './'.$file->getClientOriginalName()])
            ->getForm();

        $form->submit([
            'document' => ['file' => $this->createUploadedFile('contract.txt')],
            'signedCopy' => ['file' => $this->createUploadedFile('contract.txt')],
        ]);

        $this->assertSame('contract.txt', $form->get('document')->getData());
        $this->assertSame('./contract_1.txt', $form->get('signedCopy')->getData());
    }

    public function testFilesUploadedToDifferentFlysystemStoragesCanGetTheSameName(): void
    {
        $options = ['upload_dir' => 'documents/', 'replaced_file_behavior' => ReplacedFileBehavior::KEEP_OR_FAIL];
        $form = $this->factory->createBuilder()
            ->add('document', FileUploadType::class, $options + ['flysystem_storage' => $this->createStub(FilesystemOperator::class)])
            ->add('signedCopy', FileUploadType::class, $options + ['flysystem_storage' => $this->createStub(FilesystemOperator::class)])
            ->getForm();

        $form->submit([
            'document' => ['file' => $this->createUploadedFile('contract.txt')],
            'signedCopy' => ['file' => $this->createUploadedFile('contract.txt')],
        ]);

        $this->assertSame('contract.txt', $form->get('document')->getData());
        $this->assertSame('contract.txt', $form->get('signedCopy')->getData());
    }

    public function testFilesUploadedInDifferentSubmissionsCanGetTheSameName(): void
    {
        foreach ([1, 2] as $submission) {
            $form = $this->factory->createBuilder()
                ->add('document', FileUploadType::class, ['upload_dir' => $this->externalDir])
                ->getForm();

            $form->submit(['document' => ['file' => $this->createUploadedFile('contract.txt')]]);

            $this->assertSame('contract.txt', $form->get('document')->getData(), sprintf('Submission %d', $submission));
        }
    }

    public static function provideParentValidationGroups(): iterable
    {
        yield 'no groups' => [null, [], false];
        yield 'Default group' => [['Default'], [], false];
        yield 'custom group' => [['group1'], [], false];
        yield 'custom group and multiple files' => [['group1'], ['multiple' => true], false];
        yield 'custom group as a string' => ['group1', [], false];
        yield 'custom group returned by a callable' => [static fn (FormInterface $form): array => ['group1'], [], false];
        yield 'group sequence' => [new GroupSequence(['group1', ['group2', 'group3']]), [], false];
        yield 'validation disabled' => [false, [], true];
        yield 'groups defined in the field' => [['group1'], ['validation_groups' => ['group1']], true];
    }

    public static function provideDeletionSubmissions(): iterable
    {
        yield 'single file, delete checkbox' => [false, ['delete' => '1']];
        yield 'single file, deleted files' => [false, ['deleted_files' => '["foo.txt"]']];
        yield 'multiple files, delete checkbox' => [true, ['delete' => '1']];
        yield 'multiple files, deleted files' => [true, ['deleted_files' => '["foo.txt"]']];
    }

    private function createUploadedFile(string $clientName): UploadedFile
    {
        $filePath = tempnam($this->projectDir, 'upload');
        file_put_contents($filePath, 'some contents');

        return new UploadedFile($filePath, $clientName, null, null, true);
    }
}
