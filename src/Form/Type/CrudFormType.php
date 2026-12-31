<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Form\Type;

use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Form\EventListener\FormLayoutSubscriber;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Layout\EaFormColumnCloseType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Layout\EaFormColumnOpenType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Layout\EaFormFieldsetCloseType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Layout\EaFormFieldsetOpenType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Layout\EaFormRowType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Layout\EaFormTabPaneCloseType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\Layout\EaFormTabPaneOpenType;
use Symfony\Bridge\Doctrine\Form\DoctrineOrmTypeGuesser;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Custom form type that deals with some of the logic used to render the
 * forms used to create and edit EasyAdmin entities.
 *
 * @author Maxime Steinhausser <maxime.steinhausser@gmail.com>
 *
 * @extends AbstractType<object>
 */
class CrudFormType extends AbstractType
{
    /**
     * Custom option of the fields that edit other entities with nested CRUD forms: a callable that
     * receives the value of the field and returns FALSE when the entity permission of the CRUD
     * controller of those forms denies any of those entities to the current user.
     *
     * @internal
     */
    public const FIELD_OPTION_IS_ENTITY_GRANTED = 'isEntityGranted';

    public function __construct(
        private readonly DoctrineOrmTypeGuesser $doctrineOrmTypeGuesser,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var EntityDto $entityDto */
        $entityDto = $options['entityDto'];

        foreach ($this->createFormFields($builder->getFormFactory(), $entityDto) as $formField) {
            $builder->add($formField);
        }

        // a CRUD form embedded in another nested CRUD form (e.g. a collection entry) can't know if it creates
        // or edits an entity until it receives its data, so its fields are configured for both cases: it
        // shows the fields of 'entityDto' by default and replaces them by the ones of 'editEntityDto' when editing
        if (null !== $editEntityDto = $options['editEntityDto']) {
            $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($editEntityDto): void {
                if (null === $event->getData()) {
                    return;
                }

                $form = $event->getForm();
                foreach ($form->all() as $name => $child) {
                    if (null !== $child->getConfig()->getAttribute('ea_entity')) {
                        $form->remove((string) $name);
                    }
                }

                foreach ($this->createFormFields($form->getConfig()->getFormFactory(), $editEntityDto) as $formField) {
                    $form->add($formField->setAutoInitialize(false)->getForm());
                }
            });
        }

        // the entities edited by nested CRUD forms are only known when the form receives its data (the
        // nested forms are configured without an entity instance), so they are checked here at every level;
        // the whole field is removed because a removed field leaves its property untouched on submit, while
        // removing single collection entries would unlink (or orphan-remove) the denied entities
        $builder->addEventListener(FormEvents::POST_SET_DATA, static function (FormEvent $event): void {
            $form = $event->getForm();
            foreach ($form->all() as $name => $child) {
                $isEntityGranted = $child->getConfig()->getAttribute('ea_field')?->getCustomOption(self::FIELD_OPTION_IS_ENTITY_GRANTED);
                if (null !== $isEntityGranted && !$isEntityGranted($child->getData())) {
                    $form->remove((string) $name);
                }
            }
        });

        $builder->addEventSubscriber(new FormLayoutSubscriber());
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'allow_extra_fields' => true,
                // the EntityDto with the fields to use instead of the ones of 'entityDto' when the form receives an entity to edit
                'editEntityDto' => null,
                'data_class' => static fn (Options $options, $dataClass) => $dataClass ?? $options['entityDto']->getFqcn(),
            ])
            ->setDefined(['entityDto'])
            ->setRequired(['entityDto'])
            ->setAllowedTypes('editEntityDto', ['null', EntityDto::class]);
    }

    public function getBlockPrefix(): string
    {
        return 'ea_crud';
    }

    /**
     * @return list<FormBuilderInterface<mixed>>
     */
    private function createFormFields(FormFactoryInterface $formFactory, EntityDto $entityDto): array
    {
        $formFields = [];

        /** @var FieldDto $fieldDto */
        foreach ($entityDto->getFields() as $fieldDto) {
            $formFieldOptions = $fieldDto->getFormTypeOptions();

            // the names of embedded Doctrine entities contain dots, which are not allowed
            // in HTML element names. In those cases, fix the name but also update the
            // 'property_path' option to keep the original field name
            if (str_contains($fieldDto->getProperty(), '.')) {
                $formFieldOptions['property_path'] = $fieldDto->getProperty();
                $name = str_replace(['.', '[', ']', '?'], '_', $fieldDto->getProperty());
            } else {
                $name = $fieldDto->getProperty();
            }

            if (null === $formFieldType = $fieldDto->getFormType()) {
                $guessType = $this->doctrineOrmTypeGuesser->guessType($entityDto->getFqcn(), $fieldDto->getProperty());
                $formFieldType = $guessType->getType();
                $formFieldOptions = array_merge($guessType->getOptions(), $formFieldOptions);
            }

            $name = $this->isTypeFormField($formFieldType) ? $fieldDto->getPropertyNameWithSuffix() : $name;

            $formField = $formFactory->createNamedBuilder($name, $formFieldType, null, $formFieldOptions);
            $formField->setAttribute('ea_entity', $entityDto);
            $formField->setAttribute('ea_field', $fieldDto);
            if (\in_array($fieldDto->getFieldFqcn(), [ArrayField::class, CollectionField::class], true)) {
                $formField->addEventListener(FormEvents::SUBMIT, self::reindexList(...));

                // also renumber the rows of the form, so Symfony displays the errors of the items in their rows; this can't be
                // done in other collections, because their items can be entities that would get the values of a different row;
                // the same goes for the items that have their own form, which might not include all their data
                if (ArrayField::class === $fieldDto->getFieldFqcn()) {
                    $formField->addEventListener(FormEvents::PRE_SUBMIT, static function (FormEvent $event): void {
                        if (\is_array($items = $event->getData()) && [] === array_filter($items, \is_array(...))) {
                            self::reindexList($event);
                        }
                    }, 1);
                }
            }

            $formFields[] = $formField;
        }

        return $formFields;
    }

    /**
     * Removing an item leaves a gap in the keys of the submitted array, and JSON columns store the
     * arrays with gaps as objects. Arrays that weren't lists before the submit keep their keys.
     */
    private static function reindexList(FormEvent $event): void
    {
        $items = $event->getData();
        $currentItems = $event->getForm()->getData() ?? [];
        if (\is_array($items) && \is_array($currentItems) && array_is_list($currentItems)) {
            $event->setData(array_values($items));
        }
    }

    private function isTypeFormField(?string $type): bool
    {
        if (null === $type) {
            return false;
        }

        return \in_array($type, [
            EaFormFieldsetOpenType::class,
            EaFormFieldsetCloseType::class,

            EaFormRowType::class,

            EaFormTabPaneOpenType::class,
            EaFormTabPaneCloseType::class,

            EaFormColumnOpenType::class,
            EaFormColumnCloseType::class,
        ], true);
    }
}
