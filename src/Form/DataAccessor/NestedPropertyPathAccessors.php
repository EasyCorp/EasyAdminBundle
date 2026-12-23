<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Form\DataAccessor;

use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use Symfony\Component\Form\Extension\Core\DataAccessor\PropertyPathAccessor;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\PropertyAccess\Exception\ExceptionInterface as PropertyAccessExceptionInterface;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * A field with a nested property path (e.g. 'publisher.blogPosts') reads its value from the
 * entity found at the parent path ('publisher') when the form receives its data, but Symfony
 * resolves the whole path again when the form is submitted. If another field of the same form
 * replaced that entity in the meantime, the value would be written in the new entity, whose own
 * value would be unlinked (or orphan-removed) although it was never displayed nor checked
 * against the entity permission or options like 'allow_delete'.
 *
 * That's why the fields that edit other entities only write their value in the entity that it
 * was read from. If there was none (e.g. the entity is created or selected in that same form),
 * the value is only written when it doesn't replace an existing one.
 *
 * @internal
 */
final readonly class NestedPropertyPathAccessors
{
    public function __construct(
        private PropertyAccessorInterface $propertyAccessor,
    ) {
    }

    public function configure(FieldDto $field): void
    {
        // custom accessors are the responsibility of the developer who defines them
        if (null !== $field->getFormTypeOption('getter') || null !== $field->getFormTypeOption('setter')) {
            return;
        }

        $propertyAccessor = $this->propertyAccessor;
        $dataAccessor = new PropertyPathAccessor($propertyAccessor);
        // the same field is used by many forms (e.g. one per collection entry), so the entity
        // that each of them read its value from is stored by form
        /** @var \WeakMap<FormInterface<covariant mixed>, object|null> $owners */
        $owners = new \WeakMap();

        $getOwner = static function (object|array $data, FormInterface $form) use ($propertyAccessor): ?object {
            if (null === $ownerPath = $form->getPropertyPath()?->getParent()) {
                return null;
            }

            try {
                $owner = $propertyAccessor->getValue($data, $ownerPath);
            } catch (PropertyAccessExceptionInterface) {
                // the parent path can't be read (e.g. some entity in it is null), so there's no owner
                return null;
            }

            return \is_object($owner) ? $owner : null;
        };

        $field->setFormTypeOption('getter', static function (object|array $data, FormInterface $form) use ($dataAccessor, $owners, $getOwner): mixed {
            $owners[$form] = $getOwner($data, $form);

            return $dataAccessor->getValue($data, $form);
        });

        $field->setFormTypeOption('setter', static function (object|array &$data, mixed $value, FormInterface $form) use ($dataAccessor, $owners, $getOwner): void {
            $owner = $owners[$form] ?? null;

            // writing through the path again would replace the values of an entity that was neither
            // displayed nor checked (the one read before, if any, is no longer the owner)
            if ($owner !== $getOwner($data, $form)) {
                if (null !== $owner) {
                    return;
                }

                $currentValue = $dataAccessor->getValue($data, $form);
                if (null !== $currentValue && (!is_countable($currentValue) || 0 !== \count($currentValue))) {
                    return;
                }
            }

            $dataAccessor->setValue($data, $value, $form);
        });
    }
}
