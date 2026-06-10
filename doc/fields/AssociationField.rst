EasyAdmin Association Field
===========================

This field displays the contents of a property used to associate Doctrine entities
with each other (of any type: one-to-one, one-to-many, etc.). In form pages this
field is rendered using an advanced autocomplete widget based on the `TomSelect`_
library.

In :ref:`form pages (edit and new) <crud-pages>` it looks like this:

.. image:: ../images/fields/field-association.png
   :alt: Default style of EasyAdmin association field

In read-only pages (``index`` and ``detail``) it depends on the type of association:

* **To-one associations** are displayed as a link to the ``detail`` page of the
  related entity. If that entity has no CRUD controller or the user can't access
  it, its value is displayed without a link;
* **To-many associations** are displayed as the number of related items.

The field also supports :ref:`nested associations <field-association-nested>`
using the dot syntax (e.g. ``AssociationField::new('author.publisher')``).

Basic Information
-----------------

* **PHP Class**: ``EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField``
* **Doctrine DBAL Type** used to store this value: ``integer``, ``guid`` or any
  other type that you use to store the ID of the associated entity
* **Symfony Form Type** used to render the field: `EntityType`_
* **Rendered as**:

  .. code-block:: html

    <!-- when loading the page this is transformed into a dynamic field via JavaScript -->
    <select> ... </select>

Options
-------

.. _field-association-autocomplete:

``autocomplete``
~~~~~~~~~~~~~~~~

By default, the field loads all the possible values of the related entity. This
creates "out of memory" errors when that entity has hundreds or thousands of values.
Use this option to load values dynamically (via Ajax requests) based on user input::

    yield AssociationField::new('...')->autocomplete();

The ``autocomplete()`` method accepts an optional boolean parameter to enable
or disable the autocomplete feature conditionally. This is useful when you
need to decide at runtime whether to use autocomplete::

    // enable autocomplete only when there are many categories
    $categoryCount = $this->entityManager->getRepository(Category::class)->count([]);
    yield AssociationField::new('category')->autocomplete(enable: $categoryCount > 100);

    // enable based on user role
    yield AssociationField::new('category')->autocomplete(
        enable: $this->isGranted('ROLE_ADMIN')
    );

This option requires a CRUD controller for the related entity. Otherwise, EasyAdmin
throws an exception.

Customizing Autocomplete Display
.................................

By default, autocomplete fields display entities using their ``__toString()``
method. You can customize this display using either a 1) callback (for simple
text) or a 2) Twig template (for complex HTML).

.. tip::

    If you customize the autocomplete for a given class (for example, ``User``)
    in the same way across different CRUD controllers, you can
    :ref:`configure this globally <crud-autocomplete>` per CRUD and/or Dashboard.

**1) Simple Text Customization (Callback)**

Pass a callback to the ``autocomplete()`` method to customize how entities
appear in the dropdown. This is useful for adding extra information::

    use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;

    yield AssociationField::new('city')->autocomplete(
        callback: static fn (City $c): string => sprintf('%s, %s', $c->getName(), $c->getState()->getCode())
    );

**2) Complex HTML Customization (Twig Template)**

For more complex displays with HTML markup, use a Twig template. The
template receives the entity as the ``entity`` variable::

    yield AssociationField::new('product')->autocomplete(
        template: 'admin/autocomplete/product.html.twig',
        renderAsHtml: true
    );

Create the template file with your custom HTML:

.. code-block:: twig

    {# templates/admin/autocomplete/product.html.twig #}
    <div class="product-option">
        <strong>{{ entity.name }}</strong>
        <span class="text-muted">({{ entity.sku }})</span>
        {% if entity.stock < 10 %}
            <span class="badge badge-danger">Low Stock</span>
        {% endif %}
    </div>

**HTML Rendering and Security**

By default, the output of callbacks and templates is escaped; pass
``renderAsHtml: true`` to render it as HTML.

.. caution::

    When ``renderAsHtml`` is ``true``, the contents returned by callbacks are
    not escaped. Escape the values that come from users yourself (e.g. with
    ``htmlspecialchars()``) to prevent XSS attacks. Twig templates escape
    their variables by default.

Grouping Autocomplete Results
.............................

Use the ``group_by`` form type option to display the autocomplete results
grouped under one or more headers, like the ``<optgroup>`` element does in
``<select>`` lists. This option works the same as the ``group_by`` option of
Symfony's ``EntityType`` and accepts a callable that receives each entity::

    use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;

    yield AssociationField::new('issue')
        ->autocomplete()
        ->setFormTypeOption('group_by', static fn (Issue $issue): ?string => $issue->getProject()?->getName());

It also accepts the path of the property to group by (e.g. ``name``,
``project.name``)::

    yield AssociationField::new('issue')
        ->autocomplete()
        ->setFormTypeOption('group_by', 'project.name');

Entities for which the callable (or the property path) returns ``null`` are
displayed without any group. You can combine this option with the rest of the
autocomplete options (``callback``, ``template``, ``choice_label``, etc.).

.. note::

    Define the ``group_by`` option in your ``configureFields()`` method, because
    the Ajax endpoint that serves the autocomplete results reads it from the
    field definition. For the same reason, this option is ignored by the
    autocomplete fields used in :doc:`filters </filters>`, which display their
    results without groups.

.. note::

    Group headers are always HTML-escaped when rendering them, even when the
    ``renderAsHtml`` option is enabled.

.. tip::

    Results are displayed in the order returned by the server, so sort them by
    the grouping property (e.g. using the ``setQueryBuilder()`` method) to make
    the group headers appear in a natural order.

``linkToUrl``
~~~~~~~~~~~~~

By default, to-one associations link to the ``detail`` page of the related entity
and to-many associations are rendered as a plain badge with a count. Use this
option to replace that behaviour with a custom URL.

Pass a static string when the URL is known at configuration time::

    yield AssociationField::new('category')->linkToUrl('https://example.com/categories');

Pass a callable when the URL depends on the current entity or the admin context.
The callable receives the ``EntityDto`` and the ``AdminContext`` as arguments::

    use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
    use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;

    yield AssociationField::new('products')
        ->linkToUrl(fn(EntityDto $entityDto): string => $this->generateUrl('admin_product_index', [
                'filters' => [
                    'category' => [
                        'comparison' => '=',
                        'value' => [
                            'autocomplete' => $entityDto->getPrimaryKeyValue(),
                        ],
                    ]
                ]
            ]))
        ;

**Rendering depending on association type**

For **to-one** associations, the value is rendered as a plain ``<a>`` tag pointing
to the given URL. This URL takes priority over the auto-generated CRUD link::

    // to-one: renders <a href="https://example.com">CategoryName</a>
    yield AssociationField::new('category')->linkToUrl('https://example.com');

For **to-many** associations, the count badge becomes clickable (rendered as an
``<a>`` tag instead of a ``<span>``)::

    // to-many: renders a clickable badge with the count
    yield AssociationField::new('tags')->linkToUrl('https://example.com/tags');

``renderAsEmbeddedForm``
~~~~~~~~~~~~~~~~~~~~~~~~

By default, to-one associations are rendered in forms as dropdowns where you can
select one of the given values. For example, a blog post associated with one
author will show a dropdown list to select one of the available authors.

However, sometimes the associated property refers to a `value object`_. For example,
a ``Customer`` entity related to an ``Address`` entity or a ``Server`` entity
related to an ``IpAddress`` entity.

In these cases it doesn't make sense to display a dropdown with all the
(potentially millions!) addresses. Instead, it's better to embed the form fields
of the related entity (e.g. ``Address``) inside the form of the entity that you
are creating or editing (e.g. ``Customer``).

The ``renderAsEmbeddedForm()`` option tells EasyAdmin to embed the CRUD form of
the associated property instead of showing all its possible values in a dropdown.
It's only available for to-one associations; for to-many associations, use
:doc:`CollectionField </fields/CollectionField>` instead::

    yield AssociationField::new('...')->renderAsEmbeddedForm();

EasyAdmin looks for the :doc:`CRUD controller </crud>` associated with the
property automatically. If you need more control over which CRUD controller to
use, pass the fully-qualified class name of the controller as the first argument::

    yield AssociationField::new('...')->renderAsEmbeddedForm(CategoryCrudController::class);

    // the other optional arguments are the page names passed to the configureFields()
    // method of the CRUD controller (this allows you to have better control of
    // the fields displayed in different scenarios)
    yield AssociationField::new('...')->renderAsEmbeddedForm(
        CategoryCrudController::class, 'create_category_inside_an_article', 'edit_category_inside_an_article'
    );

.. note::

    If the embedded form includes association fields that use ``autocomplete()``
    and you define custom page names, the ``framework.secret`` option of your
    application can't be empty. This is its usual configuration:

    .. code-block:: yaml

        # config/packages/framework.yaml
        framework:
            secret: '%env(APP_SECRET)%'

If you don't pass a CRUD controller as the first argument, the embedded form
uses the controller set with the ``setCrudController()`` option, if any.

.. note::

    The embedded form applies the ``setEntityPermission()`` option of its
    CRUD controller. If the user doesn't have permission to access the
    associated entity, the field is not included in the form. Read more
    about :ref:`restricting the items displayed to users <security-fields>`.

``renderAsNativeWidget``
~~~~~~~~~~~~~~~~~~~~~~~~

By default, this field is rendered using an advanced JavaScript widget created
with the `TomSelect`_ library. If you prefer to display a standard ``<select>``
element, use this option::

    yield AssociationField::new('...')->renderAsNativeWidget();

``renderAsHtml``
~~~~~~~~~~~~~~~~

By default, the HTML contents of the items displayed in the select lists (and
in the checkboxes and radio buttons displayed when using the ``expanded``
form option) are escaped to avoid security issues like `XSS`_. If you need
to render custom HTML contents and you are certain that they are safe to
display "as is", set this option to not escape those contents::

    yield AssociationField::new('...')->renderAsHtml();

When using ``autocomplete()``, use its ``renderAsHtml`` argument instead of this
option.

``setBadgeVariant``
~~~~~~~~~~~~~~~~~~~

In read-only pages (``index`` and ``detail``), to-many associations display
the number of related items as a badge. Use this option to change the visual
style of that badge.

The values are ``light`` (default), ``solid``, ``outline`` and ``dot``. To change
all the badges of your backend, use the same option in the
:ref:`CRUD design options <crud-design-options>`::

    yield AssociationField::new('...')->setBadgeVariant('dot');

``setCrudController``
~~~~~~~~~~~~~~~~~~~~~

In read-only pages (``index`` and ``detail``) to-one associations are displayed as
a clickable link that points to the ``detail`` page of the related entity.

By default, EasyAdmin finds the CRUD controller of the related entity automatically.
However, if you define more than one CRUD controller for that entity, you'll need
to use this option to specify which one to use for the links::

    yield AssociationField::new('...')->setCrudController(SomeCrudController::class);

The ``renderAsEmbeddedForm()`` option also uses this CRUD controller, unless you
pass another one as its first argument.

``setPreferredChoices``
~~~~~~~~~~~~~~~~~~~~~~~

Use this option to display certain entities at the top of the dropdown, visually
separated from the rest. This is useful when some entities are more commonly
selected than others::

    // pass an array of entity IDs
    yield AssociationField::new('...')->setPreferredChoices([1, 2, 3]);

    // or pass an array of entity objects
    yield AssociationField::new('...')->setPreferredChoices([$featuredCategory1, $featuredCategory2]);

You can also use a callable that receives the entity and returns ``true`` for
preferred choices::

    yield AssociationField::new('...')->setPreferredChoices(
        static fn (Category $category): bool => $category->isFeatured()
    );

.. note::

    This option is not compatible with the remote autocomplete feature
    (``->autocomplete()``).

``setQueryBuilder``
~~~~~~~~~~~~~~~~~~~

By default, EasyAdmin uses a generic database query to find the items of the
related entity. Use this option if you need to use a custom query to filter results
or to sort them in some specific way.

The value of this option must be a closure that receives a ``QueryBuilder``
object as its first argument and returns the modified ``QueryBuilder``::

    use Doctrine\ORM\QueryBuilder;

    yield AssociationField::new('...')->setQueryBuilder(
        fn (QueryBuilder $queryBuilder): QueryBuilder => $queryBuilder->andWhere('...')
    );

.. note::

    The ``setEntityPermission()`` option of the CRUD controller of the related
    entity doesn't remove any items from the list of this field (or from the
    results of its autocomplete). If some users must not select certain items,
    remove them with this option. Read more about
    :ref:`restricting the items displayed to users <security-fields>`.

If you already define custom queries in repository methods, you can reuse them
inside the closure::

    yield AssociationField::new('...')->setQueryBuilder(
        fn (QueryBuilder $queryBuilder): QueryBuilder => $queryBuilder->getEntityManager()->getRepository(Foo::class)->getSomeQueryBuilder()
    );

Alternatively, you can use the `query_builder option`_ of Symfony's
``EntityType``. This is useful when the custom query is short and not reused
elsewhere in the application. Fields that use ``autocomplete()`` don't support
this option::

    // get the entity repository somehow (e.g. injecting the entityManager)
    $someRepository = $this->entityManager->getRepository(SomeEntity::class);

    $queryBuilder = $someRepository->createQueryBuilder('entity') // must be called `entity`
        ->where('entity.some_property = :some_value')
        ->setParameter('some_value', '...')
        ->orderBy('entity.some_property', 'ASC');

    yield AssociationField::new('...')->setFormTypeOption('query_builder', $queryBuilder);

``setSortProperty``
~~~~~~~~~~~~~~~~~~~

If you sort the ``index`` page results using an association field, by default
those results are sorted using the ``id`` property of the associated entity.
Set this option to sort results using any of the other properties of the
associated entity::

    yield AssociationField::new('user')->setSortProperty('name');

This option is ignored in to-many associations, which are always sorted by the
number of related items.

.. _field-association-nested:

Nested Associations
-------------------

This field can display a property of a *related* entity, following a chain of
associations written as a dotted property path. For example, if an ``Order``
entity is associated with a ``Customer`` and that ``Customer`` is associated
with a ``Country``, you can show the order's country on the ``index`` and
``detail`` pages like this::

    yield AssociationField::new('customer.country');

The value is rendered as a clickable link pointing to the ``detail`` page of
the entity at the end of the path (the ``Country`` in this example). EasyAdmin
finds the CRUD controller of that entity automatically; if you define more than
one CRUD controller for it, use the ``setCrudController()`` method to choose
which one to link to.

Nested association columns are sortable by default, like single-level
association fields, as long as every segment of the path is a *to-one*
association (sorting by *to-many* associations is not supported for nested
paths). By default, results are sorted by the ``id`` of the related entity;
use ``setSortProperty()`` to sort by any other property of it::

    // sorts by the id of the related country
    yield AssociationField::new('customer.country');

    // sorts by the name of the related country
    yield AssociationField::new('customer.country')->setSortProperty('name');

.. _`TomSelect`: https://tom-select.js.org/
.. _`EntityType`: https://symfony.com/doc/current/reference/forms/types/entity.html
.. _`query_builder option`: https://symfony.com/doc/current/reference/forms/types/entity.html#query-builder
.. _`value object`: https://en.wikipedia.org/wiki/Value_object
.. _`XSS`: https://en.wikipedia.org/wiki/Cross-site_scripting
