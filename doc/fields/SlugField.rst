EasyAdmin Slug Field
====================

This field is used to dynamically generate the slug of another text field. The
slug of a text is a simplified version which is safe to include in URLs and file
names. For example, the slug of ``Lorem Ipsum Dolor Sit Amet`` is usually
something like ``lorem-ipsum-dolor-sit-amet``.

In :ref:`form pages (edit and new) <crud-pages>` it looks like this:

.. image:: ../images/fields/field-slug.png
   :alt: Default style of EasyAdmin slug field

Basic Information
-----------------

* **PHP Class**: ``EasyCorp\Bundle\EasyAdminBundle\Field\SlugField``
* **Doctrine DBAL Type** used to store this value: ``string`` or ``ascii_string``
* **Symfony Form Type** used to render the field: ``SlugType``, a custom form
  type created by EasyAdmin based on Symfony's `TextType`_
* **Rendered as**:

  .. code-block:: html

    <input type="text" value="...">

Options
-------

``setTargetFieldName``
~~~~~~~~~~~~~~~~~~~~~~

This field uses JavaScript to generate the slug dynamically based on the contents
of another field. This option defines the name of the entity property that is
associated with that field (usually a :doc:`TextField </fields/TextField>`)::

    yield SlugField::new('...')->setTargetFieldName('title');

You can pass multiple field names to generate the slug concatenating the slugs
of all those fields (they are concatenated in the same order as you defined the
fields)::

    // the slugs are concatenated in the same order (e.g. '2023-news-lorem-ipsum')
    yield SlugField::new('...')->setTargetFieldName(['year', 'type', 'title']);

This option is required. If you don't define any target field name, EasyAdmin
throws a ``\RuntimeException`` when processing the field.

``setUnlockConfirmationMessage``
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

When the slug is empty, it's updated automatically while you type in the other
field. If the slug already has a value (e.g. when editing an entity), it doesn't
change, so the existing URLs keep working. Users can click on the lock icon of this
field to edit the slug by hand.

By default, no confirmation is requested before unlocking the field. Use this
option to display a confirmation message::

    yield SlugField::new('...')->setUnlockConfirmationMessage(
        'It is highly recommended to use the automatic slugs, but you can customize them'
    );

The message can also be a ``TranslatableInterface`` object. Plain strings are
translated using the translation domain configured for the backend.

.. _`TextType`: https://symfony.com/doc/current/reference/forms/types/text.html
