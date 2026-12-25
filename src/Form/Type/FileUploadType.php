<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Form\Type;

use EasyCorp\Bundle\EasyAdminBundle\Config\Option\ReplacedFileBehavior;
use EasyCorp\Bundle\EasyAdminBundle\Form\DataTransformer\StringToFileTransformer;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Model\FileUploadState;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Model\FlysystemFile;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\UnableToGeneratePublicUrl;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\DataMapperInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\OptionsResolver\Exception\InvalidArgumentException;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\File as FileConstraint;
use Symfony\Component\Validator\Constraints\GroupSequence;

/**
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 *
 * @extends AbstractType<mixed>
 */
class FileUploadType extends AbstractType implements DataMapperInterface
{
    // stored names can contain these characters, which would end the path of the
    // URL and make the link request a different file than the one that was stored
    private const URL_SPECIAL_CHARS = ['?' => '%3F', '#' => '%23'];

    /**
     * Paths given to the files uploaded in a form submission. The map is keyed by
     * root form so that all the fields of a form share them, but no state is shared
     * between different forms (or requests, in long-running PHP runtimes).
     *
     * @var \WeakMap<object,\ArrayObject<string, true>>
     */
    private \WeakMap $submittedPaths;

    public function __construct(
        private readonly string $projectDir,
        private readonly Filesystem $filesystem,
    ) {
        /** @var \WeakMap<object,\ArrayObject<string, true>> $submittedPaths */
        $submittedPaths = new \WeakMap();
        $this->submittedPaths = $submittedPaths;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $uploadDir = $options['upload_dir'];
        $uploadFilename = $options['upload_filename'];
        $uploadValidate = $options['upload_validate'];
        $replacedFileBehavior = $options['replaced_file_behavior'];
        $allowAdd = $options['allow_add'];
        $flysystemStorage = $options['flysystem_storage'];

        if (ReplacedFileBehavior::KEEP === $replacedFileBehavior) {
            $uploadValidate = static fn (string $filename): string => $filename;
        } elseif (ReplacedFileBehavior::KEEP_OR_FAIL === $replacedFileBehavior) {
            if (null !== $flysystemStorage) {
                $uploadValidate = static function (string $filename) use ($flysystemStorage): string {
                    if ($flysystemStorage->fileExists($filename)) {
                        throw new TransformationFailedException(sprintf('The file "%s" already exists.', basename($filename)));
                    }

                    return $filename;
                };
            } else {
                $uploadValidate = static function (string $filename): string {
                    if (file_exists($filename)) {
                        throw new TransformationFailedException(sprintf('The file "%s" already exists.', basename($filename)));
                    }

                    return $filename;
                };
            }
        }

        // uploaded files are stored after the whole form is validated, so the storage can't
        // tell which paths were already given to the other files of the same submission
        // (in this field or in any other field of the form, e.g. the entries of a collection)
        $submittedPaths = new \ArrayObject();
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) use (&$submittedPaths): void {
            $submittedPaths = $this->submittedPaths[$event->getForm()->getRoot()] ??= new \ArrayObject();
        });
        $uploadValidate = static function (string $path) use ($uploadValidate, $uploadDir, $flysystemStorage, $replacedFileBehavior, &$submittedPaths): string {
            return self::getPathNotTakenInThisSubmission($path, $uploadValidate, $uploadDir, $flysystemStorage, $replacedFileBehavior, $submittedPaths);
        };

        $options['constraints'] = (bool) $options['multiple'] && [] !== $options['file_constraints'] ? new All($options['file_constraints']) : $options['file_constraints'];
        // the upload restrictions (mimeTypes(), maxSize(), the default Image constraint, etc.) are
        // in the 'Default' group, so they must also run when the form validates other groups
        $options['validation_groups'] ??= self::getFileValidationGroups(...);
        unset($options['upload_dir'], $options['upload_new'], $options['upload_delete'], $options['upload_filename'], $options['upload_validate'], $options['download_path'], $options['allow_add'], $options['allow_delete'], $options['allow_view'], $options['allow_download'], $options['compound'], $options['file_constraints'], $options['replaced_file_behavior'], $options['flysystem_storage'], $options['flysystem_url_prefix'], $options['risky_inline_render']);

        $builder->add('file', FileType::class, $options);
        $builder->add('delete', CheckboxType::class, ['required' => false]);
        $builder->add('deleted_files', HiddenType::class, ['required' => false, 'mapped' => false]);

        $builder->setDataMapper($this);
        $state = new FileUploadState($allowAdd);
        $builder->setAttribute('state', $state);
        $builder->addModelTransformer(new StringToFileTransformer($uploadDir, $uploadFilename, $uploadValidate, $options['multiple'], $flysystemStorage, $state));
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        /** @var FileUploadState $state */
        $state = $form->getConfig()->getAttribute('state');

        if ([] === $currentFiles = $state->getCurrentFiles()) {
            $data = $form->getNormData();

            if (null !== $data && [] !== $data) {
                $currentFiles = \is_array($data) ? $data : [$data];

                foreach ($currentFiles as $i => $file) {
                    if ($file instanceof UploadedFile) {
                        unset($currentFiles[$i]);
                    }
                }
            }
        }

        // the files that were not found are NULL
        $currentFiles = array_filter($currentFiles, static fn (File|FlysystemFile|null $file): bool => null !== $file);

        $flysystemStorage = $options['flysystem_storage'];
        $flysystemUrlPrefix = $options['flysystem_url_prefix'];
        $currentFileNames = [];
        $currentFileUrls = [];
        foreach ($currentFiles as $i => $file) {
            if ($file instanceof FlysystemFile) {
                $fileName = self::getStoredFileName($file, $options['upload_dir']);
                $currentFileNames[$i] = $fileName;
                $currentFileUrls[$i] = $this->resolveFlysystemFileUrl($flysystemStorage, $flysystemUrlPrefix, $fileName);
            } elseif ($file instanceof File) {
                $currentFileNames[$i] = self::getStoredFileName($file, $options['upload_dir']);
                $currentFileUrls[$i] = null;
            }
        }

        $view->vars['currentFiles'] = $currentFiles;
        $view->vars['currentFileNames'] = $currentFileNames;
        $view->vars['currentFileUrls'] = $currentFileUrls;
        $view->vars['multiple'] = $options['multiple'];
        $view->vars['allow_add'] = $options['allow_add'];
        $view->vars['allow_delete'] = $options['allow_delete'];
        $view->vars['allow_view'] = $options['allow_view'];
        $view->vars['allow_download'] = $options['allow_download'];
        $view->vars['download_path'] = $options['download_path'];
        $view->vars['risky_inline_render'] = $options['risky_inline_render'];
    }

    /**
     * Returns the groups that the form inherits from its parents (as Symfony does when
     * the 'validation_groups' option is not set) plus the 'Default' group.
     *
     * @param FormInterface<mixed> $form
     *
     * @return list<string>
     */
    private static function getFileValidationGroups(FormInterface $form): array
    {
        while (null !== $form = $form->getParent()) {
            $groups = $form->getConfig()->getOption('validation_groups');
            if (null === $groups) {
                continue;
            }

            if (!\is_string($groups) && \is_callable($groups)) {
                $groups = $groups($form);
            }

            $groups = self::flattenValidationGroups($groups);

            // no groups means that validation is disabled
            return [] === $groups ? [] : array_values(array_unique([...$groups, Constraint::DEFAULT_GROUP]));
        }

        return [Constraint::DEFAULT_GROUP];
    }

    /**
     * A form field can't know which step of a group sequence is being validated,
     * so all the groups of the sequence are validated at once.
     *
     * @return list<string>
     */
    private static function flattenValidationGroups(mixed $groups): array
    {
        $flattenedGroups = [];
        foreach ($groups instanceof GroupSequence ? $groups->groups : (array) $groups as $group) {
            $flattenedGroups = [...$flattenedGroups, ...(\is_string($group) ? [$group] : self::flattenValidationGroups($group))];
        }

        return $flattenedGroups;
    }

    /**
     * @param Constraint[] $constraints
     */
    private static function getStoredExtension(UploadedFile $file, array $constraints): ?string
    {
        $clientExtension = strtolower($file->getClientOriginalExtension());
        foreach ($constraints as $constraint) {
            if (!$constraint instanceof FileConstraint) {
                continue;
            }

            // extensions are defined as ['pdf', ...] or as ['pdf' => 'application/pdf', ...]
            foreach ((array) $constraint->extensions as $key => $value) {
                // the constraint only accepts files with this extension in their name, while the
                // guessed one comes from contents that the constraint might not have checked
                if ($clientExtension === (\is_string($key) ? $key : $value)) {
                    return $clientExtension;
                }
            }
        }

        return $file->guessExtension();
    }

    /**
     * Applies the 'upload_validate' callable considering that the paths given to the other
     * files uploaded in the same form submission are taken, although they don't exist yet:
     * the new file gets a numeric suffix or it's rejected, as if the other file were stored.
     *
     * @param \ArrayObject<string, true> $submittedPaths
     */
    private static function getPathNotTakenInThisSubmission(string $path, callable $uploadValidate, string $uploadDir, ?FilesystemOperator $flysystemStorage, string $replacedFileBehavior, \ArrayObject $submittedPaths): string
    {
        // the callable can return a full path or a path relative to the upload dir; paths that
        // only differ in their case are the same file in case-insensitive filesystems, and
        // the same path is a different file in each Flysystem storage
        $getPathKey = static fn (string $validatedPath): string => (null === $flysystemStorage ? '' : spl_object_id($flysystemStorage).':')
            .mb_strtolower(Path::canonicalize(str_starts_with($validatedPath, $uploadDir) ? $validatedPath : $uploadDir.$validatedPath));
        $validatedPath = $uploadValidate($path);

        // files with the same name are overwritten on purpose when replaced files are kept
        if (ReplacedFileBehavior::KEEP !== $replacedFileBehavior) {
            $extension = pathinfo($path, \PATHINFO_EXTENSION);
            $extension = '' === $extension ? '' : '.'.$extension;
            $pathWithoutExtension = substr($path, 0, \strlen($path) - \strlen($extension));

            for ($index = 1; isset($submittedPaths[$getPathKey($validatedPath)]); ++$index) {
                // different names get different paths, so trying one name more than the paths that
                // are taken is enough (unless a custom callable returns the same path for all of them)
                if (ReplacedFileBehavior::KEEP_OR_FAIL === $replacedFileBehavior || $index > \count($submittedPaths) + 1) {
                    throw new TransformationFailedException(sprintf('The file "%s" already exists.', basename($validatedPath)));
                }

                $validatedPath = $uploadValidate(sprintf('%s_%d%s', $pathWithoutExtension, $index, $extension));
            }
        }

        $submittedPaths[$getPathKey($validatedPath)] = true;

        return $validatedPath;
    }

    private static function getStoredFileName(File|FlysystemFile $file, string $uploadDir): string
    {
        if ($file instanceof FlysystemFile) {
            return str_starts_with($file->getPathname(), $uploadDir)
                ? mb_substr($file->getPathname(), mb_strlen($uploadDir))
                : $file->getPathname();
        }

        return str_starts_with($file->getPathname(), $uploadDir)
            ? mb_substr($file->getPathname(), mb_strlen($uploadDir))
            : $file->getFilename();
    }

    private function resolveFlysystemFileUrl(?FilesystemOperator $filesystem, ?string $urlPrefix, string $fileName): ?string
    {
        if (null !== $urlPrefix) {
            return rtrim($urlPrefix, '/').'/'.ltrim(strtr($fileName, self::URL_SPECIAL_CHARS), '/');
        }

        if (null === $filesystem) {
            return null;
        }

        try {
            return $filesystem->publicUrl(ltrim($fileName, '/'));
        } catch (UnableToGeneratePublicUrl) {
            return null;
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $uploadNew = static function (UploadedFile $file, string $uploadDir, string $fileName): void {
            $subDir = \dirname($fileName);
            if ('.' !== $subDir) {
                $uploadDir = rtrim($uploadDir, '/\\').'/'.$subDir;
                $fileName = basename($fileName);
            }
            $file->move($uploadDir, $fileName);
        };

        $uploadDelete = static function (File $file): void {
            unlink($file->getPathname());
        };

        // the return value MUST be a safe relative path:
        //   * no ".." segments
        //   * a file name as the last segment (not empty, not ".")
        //   * no leading "/" or "\"
        //   * no Windows drive letters
        //   * no null bytes
        //
        // "\" is always considered a directory separator and the name is stored with "/",
        // so upload_validate and upload_new receive the same path on all platforms.
        //
        // values that violate this contract are rejected on upload with a form
        // error, before the file is written (see StringToFileTransformer::doReverseTransform),
        // and on read, where the form shows no file but keeps the stored value (see
        // StringToFileTransformer::doTransform). Overrides must preserve this contract.
        $uploadFilename = static fn (UploadedFile $file): string => basename(str_replace('\\', '/', $file->getClientOriginalName()));

        // the upload_validate callable receives the full path (upload_dir + filename)
        // so it can call file_exists() to detect collisions. Its return value may be
        // either a full path inside upload_dir (the leading upload_dir will be stripped
        // by StringToFileTransformer) or a plain relative filename. In both cases the
        // value that is finally stored must satisfy the same safe-path contract as
        // upload_filename (see comment above).
        $uploadValidate = static function (string $filename): string {
            if (!file_exists($filename)) {
                return $filename;
            }

            $index = 1;
            $pathInfo = pathinfo($filename);
            while (file_exists($filename = sprintf('%s/%s_%d.%s', $pathInfo['dirname'], $pathInfo['filename'], $index, $pathInfo['extension']))) {
                ++$index;
            }

            return $filename;
        };

        // files stored outside the public dir are not accessible via web URLs, so
        // no download path can be derived for them (the form theme hides the
        // view/download links when download_path is null)
        $downloadPath = function (Options $options): ?string {
            $publicDir = $this->projectDir.'/public/';

            return str_starts_with($options['upload_dir'], $publicDir)
                ? mb_substr($options['upload_dir'], mb_strlen($publicDir))
                : null;
        };

        $allowAdd = static fn (Options $options): bool => $options['multiple'];

        // null (no class check) for multiple files (data is an array) and for
        // Flysystem storage (data is a FlysystemFile, which is not a File)
        $dataClass = static fn (Options $options): ?string => $options['multiple'] || null !== $options['flysystem_storage'] ? null : File::class;

        $emptyData = static fn (Options $options): ?array => $options['multiple'] ? [] : null;

        $resolver->setDefaults([
            'upload_dir' => $this->projectDir.'/public/uploads/files/',
            'upload_new' => $uploadNew,
            'upload_delete' => $uploadDelete,
            'upload_filename' => $uploadFilename,
            'upload_validate' => $uploadValidate,
            'download_path' => $downloadPath,
            'allow_add' => $allowAdd,
            'allow_delete' => true,
            'allow_view' => true,
            'allow_download' => true,
            'replaced_file_behavior' => ReplacedFileBehavior::DELETE,
            'data_class' => $dataClass,
            'empty_data' => $emptyData,
            'multiple' => false,
            'required' => false,
            'error_bubbling' => false,
            'allow_file_upload' => true,
            'file_constraints' => [],
            'flysystem_storage' => null,
            'flysystem_url_prefix' => null,
            'risky_inline_render' => false,
        ]);

        $resolver->setAllowedTypes('upload_dir', 'string');
        $resolver->setAllowedTypes('upload_new', 'callable');
        $resolver->setAllowedTypes('upload_delete', 'callable');
        $resolver->setAllowedTypes('upload_filename', ['string', 'callable']);
        $resolver->setAllowedTypes('upload_validate', 'callable');
        $resolver->setAllowedTypes('download_path', ['null', 'string']);
        $resolver->setAllowedTypes('allow_add', 'bool');
        $resolver->setAllowedTypes('allow_delete', 'bool');
        $resolver->setAllowedTypes('allow_view', 'bool');
        $resolver->setAllowedTypes('allow_download', 'bool');
        $resolver->setAllowedValues('replaced_file_behavior', [ReplacedFileBehavior::DELETE, ReplacedFileBehavior::KEEP, ReplacedFileBehavior::KEEP_OR_FAIL]);
        $resolver->setAllowedTypes('file_constraints', [Constraint::class, Constraint::class.'[]']);
        $resolver->setAllowedTypes('flysystem_storage', ['null', FilesystemOperator::class]);
        $resolver->setAllowedTypes('flysystem_url_prefix', ['null', 'string']);
        $resolver->setAllowedTypes('risky_inline_render', 'bool');

        $resolver->setNormalizer('upload_dir', function (Options $options, string $value): string {
            if (null !== $options['flysystem_storage']) {
                // For Flysystem, just ensure trailing separator and skip local filesystem checks
                if (\DIRECTORY_SEPARATOR !== mb_substr($value, -1) && '/' !== mb_substr($value, -1)) {
                    $value .= '/';
                }

                return $value;
            }

            if (\DIRECTORY_SEPARATOR !== mb_substr($value, -1) && '/' !== mb_substr($value, -1)) {
                $value .= '/';
            }

            $isLocalFilesystem = false === filter_var($value, \FILTER_VALIDATE_URL);

            if ($isLocalFilesystem && !Path::isAbsolute($value)) {
                $value = $this->projectDir.'/'.$value;
            }

            if ($isLocalFilesystem && !is_dir($value)) {
                $this->filesystem->mkdir($value);
            }

            if ($isLocalFilesystem && !is_writable($value)) {
                throw new InvalidArgumentException(sprintf('The upload directory "%s" is not writable.', $value));
            }

            return $value;
        });
        $resolver->setNormalizer('upload_filename', static function (Options $options, $fileNamePatternOrCallable): \Closure {
            $fileConstraints = $options['file_constraints'];
            $resolvePatternPlaceholders = static function (string $filename, UploadedFile $file) use ($fileConstraints): string {
                $uuid = Uuid::v4();
                $name = pathinfo($file->getClientOriginalName(), \PATHINFO_FILENAME);
                // '[name]' only removes the last extension of the client file name, so when nothing
                // after it defines the extension of the stored file, the client would choose it
                // (e.g. 'page.php.png' would be stored as 'page.php' by the '[name]' pattern)
                if (1 === preg_match('#\[name\][^./]*$#', $filename)) {
                    $name = str_replace('.', '-', $name);
                }

                return strtr($filename, [
                    '[contenthash]' => str_contains($filename, '[contenthash]') ? sha1_file($file->getRealPath()) : '',
                    '[DD]' => date('d'),
                    '[day]' => date('d'),
                    '[extension]' => self::getStoredExtension($file, $fileConstraints),
                    '[hh]' => date('H'),
                    '[mm]' => date('i'),
                    '[MM]' => date('m'),
                    '[month]' => date('m'),
                    '[name]' => $name,
                    '[randomhash]' => bin2hex(random_bytes(20)),
                    '[slug]' => (new AsciiSlugger())
                        ->slug(pathinfo($file->getClientOriginalName(), \PATHINFO_FILENAME))
                        ->lower()
                        ->toString(),
                    '[ss]' => date('s'),
                    '[timestamp]' => time(),
                    '[uuid]' => $uuid->toRfc4122(),
                    '[uuid32]' => $uuid->toBase32(),
                    '[uuid58]' => $uuid->toBase58(),
                    '[ulid]' => new Ulid(),
                    '[YY]' => date('y'),
                    '[YYYY]' => date('Y'),
                    '[year]' => date('Y'),
                ]);
            };

            // strings are always patterns, even if they match the name of a PHP function (e.g. 'time')
            if (!\is_string($fileNamePatternOrCallable) && \is_callable($fileNamePatternOrCallable)) {
                return static function (UploadedFile $file) use ($fileNamePatternOrCallable, $resolvePatternPlaceholders): string {
                    return $resolvePatternPlaceholders($fileNamePatternOrCallable($file), $file);
                };
            }

            $deprecatedPlaceholders = ['[day]' => '[DD]', '[month]' => '[MM]', '[year]' => '[YYYY]'];
            foreach ($deprecatedPlaceholders as $old => $new) {
                if (str_contains($fileNamePatternOrCallable, $old)) {
                    @trigger_deprecation('easycorp/easyadmin-bundle', '5.1.0',
                        'The "%s" placeholder in file upload name patterns is deprecated, use "%s" instead. It will be removed in EasyAdmin 6.0.', $old, $new);
                }
            }

            return static function (UploadedFile $file) use ($fileNamePatternOrCallable, $resolvePatternPlaceholders): string {
                return $resolvePatternPlaceholders($fileNamePatternOrCallable, $file);
            };
        });
        $resolver->setNormalizer('allow_add', static function (Options $options, string $value): bool {
            if ((bool) $value && !$options['multiple']) {
                throw new InvalidArgumentException('Setting "allow_add" option to "true" when "multiple" option is "false" is not supported.');
            }

            return (bool) $value;
        });
        $resolver->setNormalizer('file_constraints', static function (Options $options, $constraints): array {
            return \is_object($constraints) ? [$constraints] : (array) $constraints;
        });
    }

    public function getBlockPrefix(): string
    {
        return 'ea_fileupload';
    }

    /**
     * @param \Traversable<mixed, mixed> $forms
     */
    public function mapDataToForms(mixed $currentFiles, \Traversable $forms): void
    {
        /** @var FormInterface<mixed> $fileForm */
        $fileForm = current(iterator_to_array($forms));
        $fileForm->setData($currentFiles);
    }

    /**
     * @param \Traversable<mixed, mixed> $forms
     */
    public function mapFormsToData(\Traversable $forms, &$currentFiles): void
    {
        /** @var FormInterface<mixed>[] $children */
        $children = iterator_to_array($forms);
        $uploadedFiles = $children['file']->getData();

        $config = $children['file']->getParent()->getConfig();
        /** @var FileUploadState $state */
        $state = $config->getAttribute('state');
        $state->setCurrentFiles($currentFiles);
        $state->setUploadedFiles($uploadedFiles);
        // the 'delete' and 'deleted_files' children exist even when deleting files is not
        // allowed (the form theme only hides their controls), so their values must be ignored
        $allowDelete = true === $config->getOption('allow_delete');
        $state->setDelete($allowDelete && true === $children['delete']->getData());

        $deletedFilesJson = $allowDelete ? $children['deleted_files']->getData() : null;
        $deletedFileNames = \is_string($deletedFilesJson) ? json_decode($deletedFilesJson, true) : [];
        $state->setDeletedFiles(\is_array($deletedFileNames) ? $deletedFileNames : []);
        $state->setRemovedFiles([]);

        if (!$state->isModified()) {
            return;
        }

        if ($state->isDelete()) {
            $currentFiles = $uploadedFiles;
        } elseif ([] !== $state->getDeletedFiles()) {
            $uploadDir = $config->getOption('upload_dir');
            $state->setRemovedFiles(array_values(array_filter(
                $state->getCurrentFiles(),
                static fn (File|FlysystemFile|null $file): bool => null !== $file && \in_array(self::getStoredFileName($file, $uploadDir), $state->getDeletedFiles(), true),
            )));
            $remainingFiles = $state->getRemainingFiles();
            if ($state->isAddAllowed()) {
                $currentFiles = array_merge($remainingFiles, $uploadedFiles);
            } elseif ([] !== $uploadedFiles) {
                $currentFiles = $uploadedFiles;
            } else {
                // in single-file mode, normalize empty result to null
                // (consistent with the delete-all checkbox behavior)
                $currentFiles = [] === $remainingFiles ? null : $remainingFiles;
            }
        } elseif ($state->isAddAllowed()) {
            $currentFiles = array_merge($currentFiles, $uploadedFiles);
        } else {
            $currentFiles = $uploadedFiles;
        }
    }
}
