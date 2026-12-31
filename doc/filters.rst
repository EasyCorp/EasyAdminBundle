Filters
=======

The listings of the :ref:`index page <crud-pages>` can be refined with
**filters**, a series of form controls that add conditions to the query
(e.g. ``price > 10``, ``enabled = true``).
Define your filters with the ``configureFilters()`` method of your
:doc:`dashboard </dashboards>` or :doc:`CRUD controller </crud>`::

    namespace App\Controller\Admin;

    use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
    use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

    class ProductCrudController extends AbstractCrudController
    {
        // ...

        public function configureFilters(Filters $filters): Filters
        {
            return $filters
                ->add('title')
                ->add('price')
                ->add('published')
            ;
        }
    }

EasyAdmin provides ready-to-use filters for the most common needs (dates,
numeric values, collections, etc.). The type of filter is automatically selected
based on the data type of the property, but you can also define the filter type
explicitly::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;

    $filters->add(BooleanFilter::new('published'));

Filters in Dashboards
---------------------

The ``configureFilters()`` method of the dashboard has no arguments and must
return a new ``Filters`` object::

    namespace App\Controller\Admin;

    use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
    use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;

    class DashboardController extends AbstractDashboardController
    {
        // ...

        public function configureFilters(): Filters
        {
            return Filters::new()
                ->add('createdAt')
            ;
        }
    }

These filters are added to all the CRUD controllers of the dashboard, so use them
only for properties that all your entities have. CRUD controllers receive them in
the ``$filters`` argument and can add more filters, but they can't add another
filter for the same property (EasyAdmin throws an exception). To ignore the filters
of the dashboard, return a new object in the CRUD controller
(``return Filters::new()->add(...)``) instead of using the ``$filters`` argument.

Filters on Associated Properties
--------------------------------

Filters can also be applied to the properties of associated entities and
Doctrine embeddables. Use the :ref:`dot syntax <field-association-nested>` used
by association fields (``association.property``) to traverse any number of
nested associations; EasyAdmin creates the needed Doctrine JOIN clauses
automatically. As with the properties of the entity itself, EasyAdmin guesses
the filter type from the Doctrine mapping of the nested property, so you only
need to create the filter explicitly to use a different filter or to customize it::

    namespace App\Controller\Admin;

    use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
    use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
    use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
    use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;

    class BookCrudController extends AbstractCrudController
    {
        // ...

        public function configureFilters(Filters $filters): Filters
        {
            return $filters
                // 'author' is an association of the Book entity; the filter
                // type is guessed from the Doctrine mapping of 'fullName'
                ->add('author.fullName')
                // define the filter explicitly to customize it
                ->add(TextFilter::new('author.email', 'Author Email'))
                // 'address' is a Doctrine embeddable inside the Author entity
                ->add(TextFilter::new('author.address.country', 'Author Country'))
                // EntityFilter paths must end in an association instead of a property
                ->add(EntityFilter::new('author.publisher'))
            ;
        }
    }

Linking to a Filtered Listing
-----------------------------

The filters applied to a listing are stored in the ``filters`` query parameter of
its URL. Add that parameter to your links to open a listing with some filters
already applied. For example, in the :ref:`main menu <dashboard-menu>`::

    use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;

    // filters that display a comparison selector (text, numbers, dates, choices, etc.)
    yield MenuItem::linkTo(PostCrudController::class, 'Drafts')
        ->setQueryParameter('filters', [
            'status' => ['comparison' => '=', 'value' => 'draft'],
        ]);

    // filters without a comparison selector: BooleanFilter ('1' or '0')
    // and NullFilter ('null' or 'not_null')
    yield MenuItem::linkTo(PostCrudController::class, 'Published')
        ->setQueryParameter('filters', ['published' => '1']);

The CRUD controller must define those filters in its ``configureFilters()`` method.
In filters of associated properties, replace the dots with colons (e.g. use
``author:fullName`` for the ``author.fullName`` filter).

Built-in Filters
----------------

Common Filter Options
~~~~~~~~~~~~~~~~~~~~~

All built-in filters share these common configuration methods:

* ``setLabel(TranslatableInterface|string|false|null $label)``: customizes or hides the filter label
* ``setFormType(string $formTypeFqcn)``: changes the form type used to render the filter
* ``setFormTypeOption(string $name, mixed $value)``: sets a single form type option
* ``setFormTypeOptions(array $options)``: sets multiple form type options at once

In numeric, date and choice filters, users can leave the value empty to find the
items without a value (with the "equals" comparison) or the items with any value
(with the "not equals" comparison).

If a field uses the ``setPermission()`` method, the filter of the same property is
ignored for the users who can't see that field. Read more about
:ref:`restricting access to fields <security-fields>`.

ArrayFilter
~~~~~~~~~~~

Filters properties that store arrays or collections of values. Applied by
default to ``simple_array`` properties. The ``json`` properties use ``TextFilter``
by default, so add this filter explicitly if they store arrays. Renders a comparison
selector (contains/contains all/not contains) and a multi-select input for the
values to match::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\ArrayFilter;

    $filters->add(ArrayFilter::new('tags')->setChoices([
        'Tech' => 'tech',
        'News' => 'news',
        'Sports' => 'sports',
    ]));

Options:

* ``setChoices(array $choices)``: defines the available choices to filter by
  (``label => value``). If you don't define them, users can type any value
* ``setTranslatableChoices(array $choices)``: like ``setChoices()``, but the array is
  ``value => label`` and labels can be ``TranslatableInterface`` objects
  (e.g. ``['tech' => t('tag.tech')]``)
* ``canSelectMultiple()`` (``true``): allows selecting multiple values

BooleanFilter
~~~~~~~~~~~~~

Filters boolean properties. Applied by default to boolean fields. Renders two
radio buttons labeled "Yes" and "No"::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;

    $filters->add(BooleanFilter::new('published'));

This filter has no additional options.

ChoiceFilter
~~~~~~~~~~~~

Filters properties against a predefined list of choices. Renders a comparison
selector and a dropdown (or checkboxes/radio buttons) with the available choices::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;

    $filters->add(ChoiceFilter::new('status')->setChoices([
        'Draft' => 'draft',
        'Published' => 'published',
        'Archived' => 'archived',
    ]));

Options:

* ``setChoices(array $choices)``: defines the available choices (``label => value``)
* ``setTranslatableChoices(array $choices)``: like ``setChoices()``, but the array is
  ``value => label`` and labels can be ``TranslatableInterface`` objects
  (e.g. ``['draft' => t('post.draft')]``)
* ``canSelectMultiple()`` (``false``): allows selecting multiple values
* ``renderExpanded()`` (``false``): renders as checkboxes/radio buttons instead of dropdown

``setChoices()`` also accepts a list of PHP enum cases. The filter uses the
backing value of each case (or its name for enums that are not backed) as the
value to filter by. If the enum implements ``TranslatableInterface``, each
case is used as its own translatable label; otherwise, the label is the case
name::

    use App\Enum\PostStatus;

    $filters->add(ChoiceFilter::new('status')->setChoices(PostStatus::cases()));

ComparisonFilter
~~~~~~~~~~~~~~~~

A generic filter that combines a comparison operator selector with a value input.
Its form type is the base of the array, choice, text, date/time and numeric
filter form types. It's also applied by default to Doctrine ``dateinterval``
properties. You can use it directly when you need a simple comparison filter
with custom form types::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\ComparisonFilter;
    use Symfony\Component\Form\Extension\Core\Type\IntegerType;

    $filters->add(ComparisonFilter::new('score')
        ->setFormTypeOption('value_type', IntegerType::class)
    );

The ``value_type`` form option defines the form type used to render the value
input. It's required, except for ``dateinterval`` properties. This filter has no
additional options beyond the common ones.

.. _filters-intl-options:

CountryFilter
~~~~~~~~~~~~~

Filters properties that store `ISO 3166-1`_ country codes. Displays a dropdown
with country names translated to the current locale using the
`Symfony Intl component`_::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\CountryFilter;

    $filters->add(CountryFilter::new('country')
        ->includeOnly(['US', 'CA', 'MX'])
        ->preferredChoices(['US'])
    );

Options:

* ``includeOnly(array $countryCodes)`` (``null``): restricts choices to these country codes only
* ``remove(array $countryCodes)`` (``null``): removes these country codes from the choices
* ``preferredChoices(array $countryCodes)`` (``null``): displays these countries at the top of the list
* ``canSelectMultiple()`` (``false``): allows selecting multiple countries
* ``renderExpanded()`` (``false``): renders as radio buttons (or as checkboxes when
  selecting multiple values) instead of a dropdown
* ``useAlpha3Codes()`` (``false``): uses `ISO 3166-1 alpha-3`_ codes (e.g. ``USA``) instead of alpha-2 codes (e.g. ``US``)

All these options, except ``useAlpha3Codes()``, are also available in the
``CurrencyFilter``, ``LanguageFilter``, ``LocaleFilter`` and ``TimezoneFilter``
filters explained below. In those filters, pass currency codes, language codes,
etc. instead of country codes.

CurrencyFilter
~~~~~~~~~~~~~~

Filters properties that store `ISO 4217`_ currency codes. Displays a dropdown
with currency names translated to the current locale using the
`Symfony Intl component`_::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\CurrencyFilter;

    $filters->add(CurrencyFilter::new('currency')
        ->includeOnly(['USD', 'EUR', 'GBP', 'JPY'])
    );

This filter has the same :ref:`common options as CountryFilter <filters-intl-options>`.

DateTimeFilter
~~~~~~~~~~~~~~

Filters date and time properties. Applied by default to ``datetime``, ``date``,
and ``time`` fields. Renders a comparison selector (before/after/between/etc.)
and the browser's native date/time picker::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\DateTimeFilter;

    $filters->add(DateTimeFilter::new('createdAt'));

This filter has no additional options. The comparison operators include:
equals, not equals, after, after or on, before, before or on, and between.

If you set the :ref:`timezone CRUD option <crud-date-time-number-format-options>`,
the values typed in this filter for ``datetime`` properties are interpreted
in that timezone. Values of ``date`` and ``time`` properties are never
converted.

EntityFilter
~~~~~~~~~~~~

Filters properties with Doctrine associations (ManyToOne, OneToMany,
ManyToMany, OneToOne). Renders a comparison selector and a dropdown with
related entities::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;

    $filters->add(EntityFilter::new('category'));

    // with autocomplete for large datasets
    $filters->add(EntityFilter::new('author')->autocomplete());

Options:

* ``autocomplete()`` (``false``): loads choices dynamically via AJAX requests
  (recommended for large datasets) using the same
  :ref:`autocomplete mechanism <crud-autocomplete>` as association fields.
  It requires a CRUD controller for the related entity
* ``canSelectMultiple()`` (``false``; ``true`` for to-many associations): allows
  selecting multiple entities

LanguageFilter
~~~~~~~~~~~~~~

Filters properties that store `ISO 639-1`_ language codes. Displays a dropdown
with language names translated to the current locale using the
`Symfony Intl component`_::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\LanguageFilter;

    $filters->add(LanguageFilter::new('language')
        ->includeOnly(['en', 'es', 'fr', 'de', 'it', 'pt'])
    );

This filter has the same :ref:`common options as CountryFilter <filters-intl-options>`
and adds the following:

* ``useAlpha3Codes()`` (``false``): uses `ISO 639-2`_ alpha-3 codes (e.g. ``eng``) instead of alpha-2 (e.g. ``en``)

LocaleFilter
~~~~~~~~~~~~

Filters properties that store locale codes. Displays a dropdown with locale
names (language + region) translated to the current locale using the
`Symfony Intl component`_::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\LocaleFilter;

    $filters->add(LocaleFilter::new('locale')
        ->includeOnly(['en_US', 'en_GB', 'es_ES', 'fr_FR', 'de_DE'])
    );

This filter has the same :ref:`common options as CountryFilter <filters-intl-options>`.

NullFilter
~~~~~~~~~~

Filters properties based on whether they are null or not null. Renders two
radio buttons for the "is null" and "is not null" options. This filter is not
applied automatically to any field::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\NullFilter;

    $filters->add(NullFilter::new('deletedAt')->setChoiceLabels('Not deleted', 'Deleted'));

Options:

* ``setChoiceLabels(string|TranslatableInterface $nullLabel, string|TranslatableInterface $notNullLabel)``
  (required): the labels of the "is null" and "is not null" radio buttons

NumericFilter
~~~~~~~~~~~~~

Filters numeric properties (integers, floats, decimals). Applied by default to
numeric fields. Renders a comparison selector (equals/greater than/less than/
between/etc.) and one or two number inputs::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\NumericFilter;

    $filters->add(NumericFilter::new('price'));

This filter has no additional options. The comparison operators include:
equals, not equals, greater than, greater than or equal, less than, less than
or equal, and between (which shows two inputs for min/max values).

TextFilter
~~~~~~~~~~

Filters string and text properties. Applied by default to string and text
fields. Renders a comparison selector (contains/starts with/ends with/etc.)
and a text input::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;

    $filters->add(TextFilter::new('title'));

This filter has no additional options. The comparison operators include:
contains, not contains, starts with, ends with, exactly and not exactly. To find
the items whose value is ``null``, use ``NullFilter`` instead.

In properties that use the ``uuid`` and ``ulid`` Doctrine types provided by
Symfony, the only comparison operators are exactly and not exactly, and the
value must be a complete and valid UUID or ULID.

TimezoneFilter
~~~~~~~~~~~~~~

Filters properties that store timezone identifiers. Displays a dropdown with
timezone names (with UTC offsets) translated to the current locale using the
`Symfony Intl component`_::

    use EasyCorp\Bundle\EasyAdminBundle\Filter\TimezoneFilter;

    // show only timezones for a specific country
    $filters->add(TimezoneFilter::new('timezone')->forCountryCode('US'));

This filter has the same :ref:`common options as CountryFilter <filters-intl-options>`
and adds the following:

* ``forCountryCode(string $countryCode)`` (``null``): restricts choices to timezones of the given country

Custom Filters
--------------

If your needs are more specific, you can create your own filters, in a similar
way to how you create :ref:`custom fields <custom-fields>`. A filter is defined
using two classes:

* A config class implementing ``EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterInterface``
  is used to configure the filter options and to apply the search conditions
  when the filter is active;
* A form class extending ``Symfony\Component\Form\AbstractType`` is used to render
  the HTML widgets used to input the filter data in the application.

You can use the ``FilterTrait`` in your filter config class to avoid implementing
all the common methods. That way you only need to implement the ``apply()``
method, which receives the filter form data and the ``QueryBuilder`` to customize
the query.

Consider this example which creates a custom date filter with some special values::

    // src/Controller/Admin/Filter/DateCalendarFilter.php
    namespace App\Controller\Admin\Filter;

    use App\Form\Type\Admin\DateCalendarFilterType;
    use Doctrine\ORM\QueryBuilder;
    use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterInterface;
    use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
    use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
    use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
    use EasyCorp\Bundle\EasyAdminBundle\Filter\FilterTrait;
    use Symfony\Contracts\Translation\TranslatableInterface;

    class DateCalendarFilter implements FilterInterface
    {
        use FilterTrait;

        public static function new(string $propertyName, TranslatableInterface|string|false|null $label = null): self
        {
            return (new self())
                ->setFilterFqcn(__CLASS__)
                ->setProperty($propertyName)
                ->setLabel($label)
                ->setFormType(DateCalendarFilterType::class);
        }

        public function apply(QueryBuilder $queryBuilder, FilterDataDto $filterDataDto, ?FieldDto $fieldDto, EntityDto $entityDto): void
        {
            if ('today' === $filterDataDto->getValue()) {
                // use the parameter name provided by EasyAdmin instead of a fixed one,
                // so several filters of this type can be used at the same time
                $parameterName = $filterDataDto->getParameterName();
                $queryBuilder->andWhere(sprintf('%s.%s = :%s', $filterDataDto->getEntityAlias(), $filterDataDto->getProperty(), $parameterName))
                    ->setParameter($parameterName, (new \DateTime('today'))->format('Y-m-d'));
            }

            // ...
        }
    }

Then, create the associated form type that renders for example a ``<select>``
widget with some predefined values::

    // src/Form/Type/Admin/DateCalendarFilterType.php
    namespace App\Form\Type\Admin;

    use Symfony\Component\Form\AbstractType;
    use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
    use Symfony\Component\OptionsResolver\OptionsResolver;

    class DateCalendarFilterType extends AbstractType
    {
        public function configureOptions(OptionsResolver $resolver): void
        {
            $resolver->setDefaults([
                'choices' => [
                    'Today' => 'today',
                    'This month' => 'this_month',
                    // ...
                ],
            ]);
        }

        public function getParent(): string
        {
            return ChoiceType::class;
        }
    }

You can now use this custom filter in any of your dashboards and CRUD controllers::

    namespace App\Controller\Admin;

    use App\Controller\Admin\Filter\DateCalendarFilter;
    use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
    use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

    class UserCrudController extends AbstractCrudController
    {
        // ...

        public function configureFilters(Filters $filters): Filters
        {
            return $filters
                // ...
                ->add(DateCalendarFilter::new('signupDate'))
            ;
        }
    }

If the options of a filter depend on information that is only available at runtime,
create a class that implements
``EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterConfiguratorInterface``.
It works like the :ref:`field configurators <field-configurators>`, but its service
tag is ``ea.filter_configurator``.

Unmapped Filters
----------------

By default, each filter must be associated with a property of the entity.
However, sometimes you need a filter that doesn't match any property, similar to
the :ref:`unmapped fields <unmapped-fields>` of forms (e.g. a "full name" filter
that searches both the ``firstName`` and ``lastName`` properties of a
``Customer`` entity). In those cases, set the ``mapped`` option to ``false`` in
the filter; otherwise EasyAdmin throws an exception::

    namespace App\Controller\Admin;

    use App\Controller\Admin\Filter\FullNameFilter;
    use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
    use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;

    class CustomerCrudController extends AbstractCrudController
    {
        // ...

        public function configureFilters(Filters $filters): Filters
        {
            return $filters
                // 'fullName' doesn't exist as a property of 'Customer' so it's
                // defined as 'not mapped' to avoid errors
                ->add(FullNameFilter::new('fullName')->setFormTypeOption('mapped', false))
            ;
        }
    }

You don't need unmapped filters to filter by the properties of a related entity.
Use the dot syntax explained in `Filters on Associated Properties`_ instead.

.. _`Symfony Intl component`: https://symfony.com/doc/current/components/intl.html
.. _`ISO 3166-1`: https://en.wikipedia.org/wiki/ISO_3166-1
.. _`ISO 3166-1 alpha-3`: https://en.wikipedia.org/wiki/ISO_3166-1_alpha-3
.. _`ISO 4217`: https://en.wikipedia.org/wiki/ISO_4217
.. _`ISO 639-1`: https://en.wikipedia.org/wiki/ISO_639-1
.. _`ISO 639-2`: https://en.wikipedia.org/wiki/ISO_639-2
