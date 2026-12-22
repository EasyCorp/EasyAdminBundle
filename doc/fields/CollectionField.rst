EasyAdmin Collection Field
==========================

This field displays a collection of objects, usually by rendering a list of
embedded forms.

In :ref:`form pages (edit and new) <crud-pages>` it looks like this:

.. image:: ../images/fields/field-collection-simple.png
   :alt: Default style of EasyAdmin collection field

When you click on any of the list items, its contents are expanded and you can
access its embedded form:

.. image:: ../images/fields/field-collection-simple-expanded.png
   :alt: Default style of EasyAdmin collection field expanded

In read-only pages (``index`` and ``detail``) it displays the items separated by
commas if they are strings or define the ``__toString()`` method. Otherwise, it
displays the number of items. The ``index`` page can't be sorted by this field.

The field also supports collections of :ref:`nested associations
<field-association-nested>` using the dot syntax
(e.g. ``CollectionField::new('profile.attachments')``).

Basic Information
-----------------

* **PHP Class**: ``EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField``
* **Doctrine DBAL Type** used to store this value: this field is related to
  Doctrine associations, so indirectly it uses ``integer``, ``guid`` or any
  other type that you use to store the ID of the associated entity
* **Symfony Form Type** used to render the field: `CollectionType`_
* **Rendered as**:

  .. code-block:: html

    <!-- when loading the page this is transformed into a dynamic list of embedded forms -->
    <ul> ... </ul>

Prerequisites
-------------

As explained in the `documentation about Symfony CollectionType options`_, the
``allowAdd`` and ``allowDelete`` options require that your entity defines some
special methods with very specific names. Otherwise, changes won't be persisted
when creating or updating the entity collection items in the backend.

Consider a ``BlogPost`` entity that defines a one-to-many relation with a ``Comment``
entity::

    use Doctrine\Common\Collections\ArrayCollection;
    use Doctrine\Common\Collections\Collection;
    use Doctrine\ORM\Mapping as ORM;
    // ...

    class BlogPost
    {
        // ...

        #[ORM\OneToMany(targetEntity: Comment::class, mappedBy: 'post', orphanRemoval: true, cascade: ['persist'])]
        private Collection $comments;

        public function __construct()
        {
            $this->comments = new ArrayCollection();
        }
    }

In order to add/delete comments, you must define "adder" and "remover" methods
named after the singular of the property (not of the related entity). In this
example, the property is ``$comments``, so the methods must be called
``addComment()`` and ``removeComment()``::

    class BlogPost
    {
        // ...

        public function addComment(Comment $comment): void
        {
            $comment->setPost($this);

            if (!$this->comments->contains($comment)) {
                $this->comments->add($comment);
            }
        }

        public function removeComment(Comment $comment): void
        {
            $this->comments->removeElement($comment);
        }
    }

Options
-------

``allowAdd``
~~~~~~~~~~~~

By default, you can add new items to the collection. Use this option if you
prefer to not allow that::

    yield CollectionField::new('...')->allowAdd(false);

``allowDelete``
~~~~~~~~~~~~~~~

By default, you can delete any of the items included in the collection. Use this
option if you prefer to not allow that::

    yield CollectionField::new('...')->allowDelete(false);

Items added in the browser can still be removed until they are saved. This
allows you to undo adding an item by mistake or to discard a new item that
doesn't pass validation.

``renderExpanded``
~~~~~~~~~~~~~~~~~~

By default, items in the collection are represented by a single line showing
their ``__toString()`` value. Users need to click on each item to reveal its
embedded form. Use this option if you prefer to render all items expanded on
page load::

    yield CollectionField::new('...')->renderExpanded();

``setBadgeVariant``
~~~~~~~~~~~~~~~~~~~

When this field displays the number of items in the collection instead of the
items themselves, that number is displayed as a badge. Use this option to
change the visual style of that badge.

The values are ``light`` (default), ``solid``, ``outline`` and ``dot``. To change
all the badges of your backend, use the same option in the
:ref:`CRUD design options <crud-design-options>`::

    yield CollectionField::new('...')->setBadgeVariant('dot');

``setEntryIsComplex``
~~~~~~~~~~~~~~~~~~~~~

Set this option if the embedded form of each collection item contains multiple
fields::

    yield CollectionField::new('...')->setEntryIsComplex();

EasyAdmin enables this option automatically when you pass one of your own form
types to the ``setEntryType()`` method.

EasyAdmin does its best to display those fields correctly:

.. image:: ../images/fields/field-collection-complex-expanded.png
   :alt: Default style of EasyAdmin complex collection field expanded

``setEntryType``
~~~~~~~~~~~~~~~~

There are three ways of configuring the form of each collection entry:

* **Automatic**: if the property is a Doctrine association and you don't configure
  anything, EasyAdmin uses the form of the CRUD controller of the related entity.
  If there is no CRUD controller for it, no form is configured, so you must use
  one of the other options;
* **EasyAdmin CRUD form**: use the :ref:`useEntryCrudForm() <collection-field-entry-crud-form>`
  method to select the CRUD controller. If EasyAdmin can't find one, it throws an
  exception;
* **Symfony form**: use the ``setEntryType()`` method to define the Symfony form type::

    yield CollectionField::new('...')->setEntryType(SomeType::class);

You can't use ``setEntryType()`` and ``useEntryCrudForm()`` in the same field.

``setEntryToStringMethod``
~~~~~~~~~~~~~~~~~~~~~~~~~~

By default, items in the collection are represented by a single line showing
their ``__toString()`` value. Use this option to define how to get the string
representation of each collection entry::

    use Symfony\Contracts\Translation\TranslatorInterface;

    // this calls the 'getFullName()' method in the entity (a string is always
    // the name of a method of the entity, never the name of a PHP function)
    yield CollectionField::new('...')->setEntryToStringMethod('getFullName');

    // you can also pass a callable to generate the string
    yield CollectionField::new('...')->setEntryToStringMethod(fn (): string => '...');
    // your callable receives the entity and the translator service as arguments
    yield CollectionField::new('...')->setEntryToStringMethod(
        fn (Category $value, TranslatorInterface $translator): string => $translator->trans($value->getDescription())
    );

``showEntryLabel``
~~~~~~~~~~~~~~~~~~

By default, EasyAdmin hides the form label of each collection item (because it's
an auto-increment integer number which usually doesn't look good).
Use this option if you prefer to display that label::

    yield CollectionField::new('...')->showEntryLabel();

.. _collection-field-entry-crud-form:

``useEntryCrudForm``
~~~~~~~~~~~~~~~~~~~~

Use this option to render the form of each collection entry with an EasyAdmin CRUD
form. It's only available for Doctrine associations::

    yield CollectionField::new('...')->useEntryCrudForm();

By default, EasyAdmin finds the CRUD controller associated with the property
automatically. If you need more control over which CRUD controller to use, pass
the fully-qualified class name of the controller as the first argument::

    yield CollectionField::new('...')->useEntryCrudForm(CategoryCrudController::class);

    // the other optional arguments are the CRUD page names to pass to the configureFields()
    // method when creating and editing entries respectively
    yield CollectionField::new('...')->useEntryCrudForm(
        CategoryCrudController::class, 'new_category_on_article_page', 'edit_category_on_article_page'
    );

.. note::

    If the embedded form includes association fields that use ``autocomplete()``
    and you define custom page names, the ``framework.secret`` option of your
    application can't be empty. This is its usual configuration:

    .. code-block:: yaml

        # config/packages/framework.yaml
        framework:
            secret: '%env(APP_SECRET)%'

.. note::

    The CRUD form of the entries applies the ``setEntityPermission()`` option
    of its CRUD controller. If the user doesn't have permission to access any
    of the entries, the field is not included in the form. Read more about
    :ref:`restricting the items displayed to users <security-fields>`.

.. _collection-field-javascript-events:

JavaScript Events
-----------------

When an item is added to a collection field, a `CustomEvent`_ with the type
``'ea.collection.item-added'`` is dispatched. Similarly, when an item is removed,
an `Event`_ with the type ``'ea.collection.item-removed'`` is dispatched. These
are browser events; for the server-side events dispatched by EasyAdmin, see
:doc:`/events`.

The ``'ea.collection.item-added'`` event contains information about the added
item in the `detail property`_:

.. code-block:: javascript

    document.addEventListener('ea.collection.item-added', (event) => {
        const {newElement} = event.detail
        console.debug(newElement, 'added to collection')
    });

    document.addEventListener('ea.collection.item-removed', (event) => {
        // Do something with the event
        console.debug('item removed from collection')
    });

.. _`CollectionType`: https://symfony.com/doc/current/reference/forms/types/collection.html
.. _`documentation about Symfony CollectionType options`: https://symfony.com/doc/current/reference/forms/types/collection.html#field-options
.. _`CustomEvent`: https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent
.. _`Event`: https://developer.mozilla.org/en-US/docs/Web/API/Event/Event
.. _`detail property`: https://developer.mozilla.org/en-US/docs/Web/API/CustomEvent/detail
