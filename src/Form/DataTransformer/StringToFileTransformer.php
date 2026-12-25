<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Form\DataTransformer;

use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Model\FileUploadState;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Model\FlysystemFile;
use League\Flysystem\FilesystemOperator;
use Symfony\Component\Form\DataTransformerInterface;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * @author Yonel Ceruto <yonelceruto@gmail.com>
 *
 * @implements DataTransformerInterface<array<string|null>|string, array<File|FlysystemFile|null>|File|FlysystemFile>
 */
class StringToFileTransformer implements DataTransformerInterface
{
    /**
     * @var callable
     */
    private $uploadFilename;
    /**
     * @var callable
     */
    private $uploadValidate;
    /**
     * Stored values whose file wasn't found, in the same order as the NULL values that replace them.
     *
     * @var list<string|null>
     */
    private array $valuesWithoutFile = [];

    public function __construct(
        private readonly string $uploadDir,
        callable $uploadFilename,
        callable $uploadValidate,
        private readonly bool $multiple,
        private readonly ?FilesystemOperator $flysystemStorage = null,
        private readonly ?FileUploadState $state = null,
    ) {
        $this->uploadFilename = $uploadFilename;
        $this->uploadValidate = $uploadValidate;
    }

    /**
     * @return array<File|FlysystemFile|null>|File|FlysystemFile|null
     */
    public function transform(mixed $value): array|File|FlysystemFile|null
    {
        $this->valuesWithoutFile = [];

        if (null === $value || [] === $value) {
            return null;
        }

        if (!$this->multiple) {
            return $this->transformStoredValue($value);
        }

        if (!\is_array($value)) {
            throw new TransformationFailedException('Expected an array or null.');
        }

        return array_map($this->transformStoredValue(...), $value);
    }

    /**
     * @return array<string|null>|string|null
     */
    public function reverseTransform(mixed $value): array|string|null
    {
        // the form can't show a stored value when its file is not found (e.g. the file is missing, the
        // storage is not available or the value is a URL), so keep it unless the user deleted the files
        $valuesWithoutFile = true === $this->state?->isDelete() ? [] : $this->valuesWithoutFile;

        if (null === $value || [] === $value) {
            if ($this->multiple) {
                return [];
            }

            $storedValue = $valuesWithoutFile[0] ?? null;

            // the file could be found when the form was displayed but not when it's submitted,
            // so the user was able to delete it
            return \in_array($storedValue, $this->state?->getDeletedFiles() ?? [], true) ? null : $storedValue;
        }

        if (!$this->multiple) {
            return $this->doReverseTransform($value);
        }

        if (!\is_array($value)) {
            throw new TransformationFailedException('Expected an array or null.');
        }

        $paths = [];
        foreach ($value as $key => $file) {
            $paths[$key] = null === $file ? array_shift($valuesWithoutFile) : $this->doReverseTransform($file);
        }

        return $paths;
    }

    private function transformStoredValue(mixed $value): File|FlysystemFile|null
    {
        if (null === $file = $this->doTransform($value)) {
            $this->valuesWithoutFile[] = $value;
        }

        return $file;
    }

    private function doTransform(mixed $value): File|FlysystemFile|null
    {
        if (null === $value) {
            return null;
        }

        if ($value instanceof File || $value instanceof FlysystemFile) {
            return $value;
        }

        if (!\is_string($value)) {
            throw new TransformationFailedException('Expected a string or null.');
        }

        if (self::isUnsafeStoredPath($value)) {
            return null;
        }

        if (null !== $this->flysystemStorage) {
            $path = $this->uploadDir.$value;
            try {
                if ($this->flysystemStorage->fileExists($path)) {
                    $size = null;
                    try {
                        $size = $this->flysystemStorage->fileSize($path);
                    } catch (\Throwable) {
                    }

                    return new FlysystemFile($path, null, $size);
                }
            } catch (\Throwable) {
            }

            return null;
        }

        if (is_file($this->uploadDir.$value)) {
            return new File($this->uploadDir.$value);
        }

        return null;
    }

    private static function isUnsafeStoredPath(string $value): bool
    {
        // reject empty values or null bytes
        if ('' === $value || str_contains($value, "\0")) {
            return true;
        }

        // reject absolute paths (Unix, UNC, Windows drive letter)
        $normalized = str_replace('\\', '/', $value);
        if (str_starts_with($normalized, '/') || 1 === preg_match('#^[a-zA-Z]:/#', $normalized)) {
            return true;
        }

        $segments = explode('/', $normalized);

        // reject paths that don't end with a file name (e.g. `.`, `subdir/` or `subdir/.`):
        // storages resolve them to the upload dir itself or to one of its subdirectories
        if (\in_array(end($segments), ['', '.'], true)) {
            return true;
        }

        // reject any `..` segment anywhere in the path
        return \in_array('..', $segments, true);
    }

    private static function getSafeStoredPath(string $path): string
    {
        // File::move() and Flysystem consider "\" a directory separator on all platforms, but
        // file_exists() doesn't on non-Windows systems, so the checked and written paths would differ
        $path = preg_replace('#/{2,}#', '/', str_replace('\\', '/', $path));

        if (self::isUnsafeStoredPath($path)) {
            throw new TransformationFailedException(sprintf('The name "%s" generated for the uploaded file is not a relative path inside the upload directory.', $path));
        }

        return $path;
    }

    private function doReverseTransform(mixed $value): ?string
    {
        if (null === $value) {
            return null;
        }

        if ($value instanceof UploadedFile) {
            if (!$value->isValid()) {
                throw new TransformationFailedException($value->getErrorMessage());
            }

            // the stored name is also the path where the file is written, relative to the
            // upload dir, and it can contain values that the user controls (e.g. the
            // client file name), so it's checked before probing the storage and again
            // after the validator has possibly renamed it
            $filename = self::getSafeStoredPath(($this->uploadFilename)($value));
            // Pass the full path (upload dir + filename) to the validator so
            // it can detect existing files and avoid overwriting them. Strip
            // the upload dir afterwards so only the relative name is stored.
            $validatedPath = ($this->uploadValidate)($this->uploadDir.$filename);

            return self::getSafeStoredPath(str_starts_with($validatedPath, $this->uploadDir)
                ? mb_substr($validatedPath, mb_strlen($this->uploadDir))
                : $validatedPath);
        }

        if ($value instanceof FlysystemFile) {
            return str_starts_with($value->getPathname(), $this->uploadDir)
                ? mb_substr($value->getPathname(), mb_strlen($this->uploadDir))
                : $value->getPathname();
        }

        if ($value instanceof File) {
            return str_starts_with($value->getPathname(), $this->uploadDir)
                ? mb_substr($value->getPathname(), mb_strlen($this->uploadDir))
                : $value->getFilename();
        }

        throw new TransformationFailedException('Expected an instance of File, FlysystemFile, or null.');
    }
}
