<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Form\Extension;

use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

/**
 * Extension that allows using collection_entry_* blocks in form themes.
 * This is the same code added in https://github.com/symfony/symfony/pull/36088
 * which is only available when using Symfony 5.1 or higher.
 *
 * It also tells which entries were added in the browser and are not saved yet, so
 * they can be removed even when the collection doesn't allow deleting items.
 *
 * @author Jules Pietri <heah@heahprod.com>
 */
class CollectionTypeExtension extends AbstractTypeExtension
{
    /**
     * The names of the entries that each submitted collection had before the submit,
     * keyed by the form of the collection.
     *
     * @var \WeakMap<object,array<array-key, true>>|null
     */
    private ?\WeakMap $entryNamesBeforeSubmit = null;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // this option renames the entries when submitting the form, so their previous
        // names say nothing; after a submit, those collections show no entry as unsaved
        if (true === ($options['keep_as_list'] ?? false)) {
            return;
        }

        // the priority makes this run before ResizeFormListener (priority 0) adds the
        // submitted entries; after that, new entries can't be told apart from the others
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event): void {
            // not created in a constructor, which the classes that extend this one wouldn't call
            $this->entryNamesBeforeSubmit ??= new \WeakMap();
            $this->entryNamesBeforeSubmit[$event->getForm()] = array_fill_keys(array_keys($event->getForm()->all()), true);
        }, 1);
    }

    public function finishView(FormView $view, FormInterface $form, array $options): void
    {
        // null when the form wasn't submitted (or its submission was ignored, as in disabled forms)
        $entryNamesBeforeSubmit = $this->entryNamesBeforeSubmit[$form] ?? null;

        $prefixOffset = -2;
        // check if the entry type also defines a block prefix
        /** @var FormInterface<mixed> $entry */
        foreach ($form as $entry) {
            $blockPrefix = $entry->getConfig()->getOption('block_prefix');
            if (null !== $blockPrefix && '' !== $blockPrefix) {
                --$prefixOffset;
            }

            break;
        }

        foreach ($view as $entryName => $entryView) {
            $entryView->vars['ea_is_unsaved_entry'] = null !== $entryNamesBeforeSubmit && !isset($entryNamesBeforeSubmit[$entryName]);

            // needed to avoid 'Unable to render the form because the block names array contains duplicates'
            if (\in_array('collection_entry', $entryView->vars['block_prefixes'], true)) {
                continue;
            }

            array_splice($entryView->vars['block_prefixes'], $prefixOffset, 0, 'collection_entry');
        }

        /** @var FormInterface<mixed>|null $prototype */
        $prototype = $form->getConfig()->getAttribute('prototype');
        if (null !== $prototype) {
            $view->vars['prototype']->vars['ea_is_unsaved_entry'] = true;

            $blockPrefix = $prototype->getConfig()->getOption('block_prefix');
            if ($prefixOffset > -3 && null !== $blockPrefix && '' !== $blockPrefix) {
                --$prefixOffset;
            }

            // needed to avoid 'Unable to render the form because the block names array contains duplicates'
            if (!\in_array('collection_entry', $view->vars['prototype']->vars['block_prefixes'], true)) {
                array_splice($view->vars['prototype']->vars['block_prefixes'], $prefixOffset, 0, 'collection_entry');
            }
        }
    }

    public static function getExtendedTypes(): iterable
    {
        return [CollectionType::class];
    }
}
