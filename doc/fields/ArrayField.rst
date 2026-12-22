EasyAdmin Array Field
=====================

This field displays the contents of a property which is mapped to a `Doctrine Array type`_ and it
allows you to add new elements dynamically using JavaScript. To manage a
collection of related entities instead of scalar values, use the
:doc:`CollectionField </fields/CollectionField>`.

In :ref:`form pages (edit and new) <crud-pages>` it looks like this:

.. image:: ../images/fields/field-array.png
   :alt: Default style of EasyAdmin array field

Basic Information
-----------------

* **PHP Class**: ``EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField``
* **Doctrine DBAL Type** used to store this value: ``json`` or ``simple_array`` (and
  also ``array`` in DBAL 3)

* **Symfony Form Type** used to render the field: `CollectionType`_
* **Rendered as**:

  .. code-block:: html

    <!-- when loading the page this is transformed into a dynamic collection via JavaScript -->
    <input type="text" value="...">
    <input type="text" value="...">
    <!-- ... -->

Options
-------

This field does not define any custom option. The elements of the array are edited
with text inputs. To use another type of input, set the ``entry_type`` option of
the Symfony form type::

    use Symfony\Component\Form\Extension\Core\Type\EmailType;

    yield ArrayField::new('...')->setFormTypeOption('entry_type', EmailType::class);

.. note::

    This field only supports lists of scalar values. If your property stores nested
    arrays (e.g. complex JSON data), add a method to the entity that returns the
    data as a string and display it with an :ref:`unmapped field <unmapped-fields>`.

.. _`Doctrine Array type`: https://www.doctrine-project.org/projects/doctrine-dbal/en/latest/reference/types.html#array-types
.. _`CollectionType`: https://symfony.com/doc/current/reference/forms/types/collection.html
