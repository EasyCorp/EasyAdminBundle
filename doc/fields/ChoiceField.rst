EasyAdmin Choice Field
======================

This field displays the contents of a property whose value can only be one of
the values included in a given set.

In :ref:`form pages (edit and new) <crud-pages>` this field is rendered in many
different ways depending on its configuration (see details later in this page). By
default, it displays a widget that filters the choices while you type:

.. image:: ../images/fields/field-choice-autocomplete.png
   :alt: Default style of EasyAdmin choice field

Basic Information
-----------------

* **PHP Class**: ``EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField``
* **Doctrine DBAL Type** used to store this value: ``string`` or any
  other type that you use for the possible values (e.g. ``integer``)
* **Symfony Form Type** used to render the field: `ChoiceType`_
* **Rendered as**:

  .. code-block:: html

    <!-- this field is rendered either as a group of checkboxes, a set of
         radiobuttons or an advanced widget created with JavaScript.
         It all depends on the field configuration, as explained below -->

Options
-------

``allowMultipleChoices``
~~~~~~~~~~~~~~~~~~~~~~~~

By default, in form pages (``edit`` and ``new``) you can only select one of the
possible values of the field. Use this option to allow selecting an unlimited
number of items::

    yield ChoiceField::new('...')->allowMultipleChoices();

When using this option, the entity property must store an array (e.g. using the
``json`` or ``simple_array`` types of Doctrine).

``escapeHtml``
~~~~~~~~~~~~~~

By default, the HTML contents of the choice labels are escaped in the list of
possible values of the autocomplete widget, but they are rendered as HTML in the
``index`` and ``detail`` pages and in the checkboxes and radio buttons displayed
when using the ``renderExpanded`` option. This allows you to use HTML in the
labels that you define in your code.

If the choice labels come from data stored in the database (e.g. category names
created by other users), call this option to escape the labels in those places
too::

    yield ChoiceField::new('...')->escapeHtml();

If your labels have HTML contents and you want to render them in the
autocomplete widget too, pass ``false`` to this option::

    yield ChoiceField::new('...')->escapeHtml(false);

``renderAsBadges``
~~~~~~~~~~~~~~~~~~

When using this kind of field, it's common for listings to represent the selected
value(s) as badges (e.g. the paid/unpaid status of an invoice). Badges are
rendered with the :doc:`Badge component </components>`. This option provides many
different ways of turning your choices into badges in read-only pages (``index``
and ``detail``)::

    use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;

    // all values are rendered with the same badge style (Bootstrap's 'secondary' style)
    yield ChoiceField::new('...')->renderAsBadges();

    // you can assign different badge styles per value using an array
    // there's no need to assign styles for all values; unassigned values will
    // be rendered with the 'secondary' style
    yield ChoiceField::new('...')->renderAsBadges([
        // $value => $badgeStyleName
        'paid' => 'success',
        'pending' => 'warning',
        'refunded' => 'danger',
    ]);

    // in addition to an array, you can also use a callback; this callback receives
    // the choice value as its first argument and the FieldDto as its second one
    // (unlike when using arrays, when using callables you must return a badge
    // style for all possible values)
    yield ChoiceField::new('...')->renderAsBadges(
        static fn (mixed $value, FieldDto $field): string => $value < 10 ? 'warning' : 'primary'
    );

    // no badges are displayed for any value (this is the default behavior)
    yield ChoiceField::new('...')->renderAsBadges(false);

The built-in badge styles are the same as Bootstrap: ``'success'``,
``'warning'``, ``'danger'``, ``'info'``, ``'primary'``, ``'secondary'``,
``'light'``, ``'dark'``.

``renderAsNativeWidget``
~~~~~~~~~~~~~~~~~~~~~~~~

By default, when the field values are not rendered expanded (see ``renderExpanded``
option) it uses an advanced JavaScript widget based on `TomSelect`_ library.
Use this option if you prefer to use a default ``<select>`` HTML element::

    yield ChoiceField::new('...')->renderAsNativeWidget();

``renderExpanded``
~~~~~~~~~~~~~~~~~~

By default, the list of possible values is displayed using an advanced JavaScript
widget (or a ``<select>`` element; see ``renderAsNativeWidget`` option). If the
list of elements is short, it may be more convenient to display all the possible
values at once::

    yield ChoiceField::new('...')->renderExpanded();

If ``allowMultipleChoices`` is ``false``, the expanded field will display radio buttons:

.. image:: ../images/fields/field-choice-radiobutton.png
   :alt: Default style of EasyAdmin choice field with radiobuttons

If ``allowMultipleChoices`` is ``true``, the expanded field will display checkboxes:

.. image:: ../images/fields/field-choice-checkbox.png
   :alt: Default style of EasyAdmin choice field with checkboxes

``setBadgeVariant``
~~~~~~~~~~~~~~~~~~~

When you use the ``renderAsBadges`` option, the selected values are displayed
as badges. Use this option to change the visual style of those badges (their
color is still defined by the ``renderAsBadges`` option).

The values are ``light`` (default), ``solid``, ``outline`` and ``dot``. To change
all the badges of your backend, use the same option in the
:ref:`CRUD design options <crud-design-options>`::

    yield ChoiceField::new('...')->renderAsBadges([...])->setBadgeVariant('dot');

``setChoices``
~~~~~~~~~~~~~~

This is the most important option, because it sets the possible valid options
for the field. These options are defined in the same way as Symfony Forms:
``['Label visible to users' => 'submitted_value', ...]``::

    use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;

    yield ChoiceField::new('...')->setChoices([
        'Paid Invoice' => 'paid',
        'Invoice Sent but Unpaid' => 'pending',
        'Refunded Invoice' => 'refunded',
    ]);

    // use nested arrays to display the choices in groups
    yield ChoiceField::new('...')->setChoices([
        'Open' => ['New' => 'new', 'In Progress' => 'in_progress'],
        'Closed' => ['Done' => 'done', 'Rejected' => 'rejected'],
    ]);

    // in addition to arrays, you can use PHP closures to return the list of values
    // (the closure is given as arguments the current entity instance, which is null
    // when the field belongs to an embedded CRUD form, and the FieldDto)
    yield ChoiceField::new('...')->setChoices(
        static fn (?Product $product): array => $product?->getAvailableSizes() ?? []
    );
    yield ChoiceField::new('...')->setChoices(
        static fn (?Product $product, FieldDto $field): array => $field->getValue() < 10
            ? ($product?->getLowStockOptions() ?? [])
            : ($product?->getNormalStockOptions() ?? [])
    );

PHP Enums Support
.................

The ``setChoices`` option supports PHP enums too, both UnitEnum and BackedEnum.
Suppose you have this backed enum defined somewhere in your project::

    namespace App\Config;

    enum BlogPostStatus: string {
        case Draft = 'draft';
        case Published = 'published';
        case Deleted = 'deleted';
    }

This enum is supported in the ``setChoices()`` in different ways::

    // you can set the options as all the possible cases of the Enum explicitly
    yield ChoiceField::new('status')->setChoices(BlogPostStatus::cases());

    // you can select only some of the possible enum values:
    yield ChoiceField::new('status')->setChoices([BlogPostStatus::Draft, BlogPostStatus::Published]);

    // you can define the label of each enum case; labels are translated, so
    // they can be translation keys too
    yield ChoiceField::new('status')->setChoices([
        'Work in progress' => BlogPostStatus::Draft,
        'Visible on the blog' => BlogPostStatus::Published,
    ]);

In addition, EasyAdmin provides automatic support for Doctrine properties
associated with PHP enums. Consider the following Doctrine entity::

    #[Entity]
    class BlogPost
    {
        // ...

        #[Column(type: 'string', enumType: BlogPostStatus::class)]
        public $status;
    }

If you want to display all the possible values of that enum, you don't have to
add them explicitly::

    // there's no need to call ->setChoices(); EasyAdmin will get all possible
    // values via Doctrine; it's equivalent to calling: ->setChoices(BlogPostStatus::cases())
    yield ChoiceField::new('status');

This only happens when you don't call ``setChoices()``. If you pass an empty
array to it (or a callback that returns an empty array), the field doesn't
display or accept any enum case.

If the property isn't mapped by Doctrine (or Doctrine doesn't know about its
enum), define the enum class with the ``class`` form type option. EasyAdmin
uses it to get all the possible values of the enum::

    yield ChoiceField::new('status')
        ->setFormTypeOption('class', BlogPostStatus::class);

When the form type option and the Doctrine metadata define different enums,
the ``class`` form type option is used.

If you pass the enum cases with ``setChoices()``, you don't need to define the
``class`` option, because EasyAdmin gets the enum class from the choices.

To customize the values displayed for each enum case, implement the ``TranslatableInterface``
in your enum class. This is `recommended in the Symfony Docs`_ even if your application
is not translated into any language::

    use Symfony\Contracts\Translation\TranslatableInterface;
    use Symfony\Contracts\Translation\TranslatorInterface;

    enum BlogPostStatus: string implements TranslatableInterface
    {
        // ...

        public function trans(TranslatorInterface $translator, ?string $locale = null): string
        {
            return $translator->trans(
                match($this) {
                    self::Draft => 'Draft 📝',
                    self::Published => 'Published ✅',
                    self::Deleted => 'Deleted ❌',
                },
                locale: $locale
            );
        }
    }

Alternatively, you can implement any arbitrary method in your enum to generate
the labels to display::

    enum BlogPostStatus: string
    {
        // ...

        public function getLabel(): string
        {
            return match($this) {
                self::Draft => 'Draft 📝',
                self::Published => 'Published ✅',
                self::Deleted => 'Deleted ❌',
            };
        }
    }

Then, configure your field to use it with ``setFormTypeOption()``::

    yield ChoiceField::new('status')->setFormTypeOption('choice_label', fn ($value) => $value->getLabel());

``setPreferredChoices``
~~~~~~~~~~~~~~~~~~~~~~~

Use this option to display certain choices at the top of the dropdown, visually
separated from the rest. This is useful when some choices are more commonly used
than others::

    yield ChoiceField::new('...')->setChoices([
        'Draft' => 'draft',
        'Published' => 'published',
        'Archived' => 'archived',
        'Pending Review' => 'pending',
        'Scheduled' => 'scheduled',
    ])->setPreferredChoices(['draft', 'published']);

You can also use a callable that receives the choice value and returns ``true``
for preferred choices::

    yield ChoiceField::new('...')->setPreferredChoices(
        static fn ($value): bool => in_array($value, ['draft', 'published'], true)
    );

``setTranslatableChoices``
~~~~~~~~~~~~~~~~~~~~~~~~~~

PHP doesn't allow using objects as array keys. That's why you can't use the
``setChoices()`` method when using ``TranslatableMessage`` objects to define
the labels of the choices.

Instead, use this method that works the same as ``setChoices()`` but flips the
order to use ``value => label`` instead of ``label => value``::

    use function Symfony\Component\Translation\t;
    // ...

    yield ChoiceField::new('...')->setTranslatableChoices([
        'paid' => t('Paid Invoice'),
        'pending' => t('Invoice Sent but Unpaid'),
        // if you want, some choices can use strings instead of objects
        'refunded' => 'Refunded Invoice',
    ]);

.. _`TomSelect`: https://tom-select.js.org/
.. _`ChoiceType`: https://symfony.com/doc/current/reference/forms/types/choice.html
.. _`recommended in the Symfony Docs`: https://symfony.com/doc/current/reference/forms/types/enum.html#example-usage
