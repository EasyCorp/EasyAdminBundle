<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Form\Extension;

use EasyCorp\Bundle\EasyAdminBundle\Form\Extension\CollectionTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Test\TypeTestCase;

final class CollectionTypeExtensionTest extends TypeTestCase
{
    /**
     * @return CollectionTypeExtension[]
     */
    protected function getTypeExtensions(): array
    {
        return [new CollectionTypeExtension()];
    }

    public function testOnlyThePrototypeIsUnsavedBeforeSubmitting(): void
    {
        $view = $this->createCollectionForm()->createView();

        static::assertFalse($view[0]->vars['ea_is_unsaved_entry']);
        static::assertFalse($view[1]->vars['ea_is_unsaved_entry']);
        static::assertTrue($view->vars['prototype']->vars['ea_is_unsaved_entry']);
    }

    public function testEntriesAddedInTheSubmitAreUnsaved(): void
    {
        $form = $this->createCollectionForm();
        $form->submit(['a', 'b', 'c']);
        $view = $form->createView();

        static::assertCount(3, $view);
        static::assertFalse($view[0]->vars['ea_is_unsaved_entry']);
        static::assertFalse($view[1]->vars['ea_is_unsaved_entry']);
        static::assertTrue($view[2]->vars['ea_is_unsaved_entry']);
        static::assertTrue($view->vars['prototype']->vars['ea_is_unsaved_entry']);
    }

    public function testEntriesMissingInTheSubmitAreNotUnsaved(): void
    {
        $form = $this->createCollectionForm();
        $form->submit(['a']);
        $view = $form->createView();

        static::assertCount(2, $view);
        static::assertFalse($view[0]->vars['ea_is_unsaved_entry']);
        static::assertFalse($view[1]->vars['ea_is_unsaved_entry']);
    }

    public function testNoEntryIsUnsavedWhenItemsCannotBeAdded(): void
    {
        $form = $this->createCollectionForm(['allow_add' => false]);
        $form->submit(['a', 'b', 'c']);
        $view = $form->createView();

        static::assertArrayNotHasKey('prototype', $view->vars);
        static::assertCount(2, $view);
        static::assertFalse($view[0]->vars['ea_is_unsaved_entry']);
        static::assertFalse($view[1]->vars['ea_is_unsaved_entry']);
    }

    public function testNewEntriesAreUnsavedAlsoWhenItemsCanBeDeleted(): void
    {
        $form = $this->createCollectionForm(['allow_delete' => true]);
        $form->submit([0 => 'a', 2 => 'c']);
        $view = $form->createView();

        static::assertCount(2, $view);
        static::assertFalse($view[0]->vars['ea_is_unsaved_entry']);
        static::assertTrue($view[2]->vars['ea_is_unsaved_entry']);
    }

    public function testEntriesRenderedInAnotherOrderKeepTheirState(): void
    {
        $form = $this->createCollectionForm(['prototype_options' => ['priority' => 1]]);
        $form->submit(['a', 'b', 'c']);
        $view = $form->createView();

        static::assertSame([2, 0, 1], array_keys($view->children));
        static::assertFalse($view[0]->vars['ea_is_unsaved_entry']);
        static::assertFalse($view[1]->vars['ea_is_unsaved_entry']);
        static::assertTrue($view[2]->vars['ea_is_unsaved_entry']);
    }

    public function testOnlyThePrototypeIsUnsavedWhenTheSubmitRenamesTheEntries(): void
    {
        if (!$this->factory->create(CollectionType::class)->getConfig()->hasOption('keep_as_list')) {
            static::markTestSkipped('The "keep_as_list" option requires Symfony 7.1 or newer.');
        }

        $form = $this->createCollectionForm(['keep_as_list' => true]);
        $form->submit(['a', 'b', 'c']);
        $view = $form->createView();

        static::assertCount(3, $view);
        static::assertFalse($view[0]->vars['ea_is_unsaved_entry']);
        static::assertFalse($view[1]->vars['ea_is_unsaved_entry']);
        static::assertFalse($view[2]->vars['ea_is_unsaved_entry']);
        static::assertTrue($view->vars['prototype']->vars['ea_is_unsaved_entry']);
    }

    public function testFormsCreatedFromTheSameBuilderDoNotShareTheirState(): void
    {
        $builder = $this->factory->createBuilder(CollectionType::class, null, [
            'entry_type' => TextType::class,
            'allow_add' => true,
            'allow_delete' => false,
        ]);
        $submittedForm = $builder->getForm();
        $otherForm = $builder->getForm();

        // the second entry is new in the submitted form and saved in the other one
        $submittedForm->setData(['a']);
        $otherForm->setData(['a', 'b']);
        $submittedForm->submit(['a', 'b']);

        static::assertTrue($submittedForm->createView()[1]->vars['ea_is_unsaved_entry']);
        static::assertFalse($otherForm->createView()[1]->vars['ea_is_unsaved_entry']);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function createCollectionForm(array $options = []): FormInterface
    {
        return $this->factory->create(CollectionType::class, ['a', 'b'], $options + [
            'entry_type' => TextType::class,
            'allow_add' => true,
            'allow_delete' => false,
        ]);
    }
}
