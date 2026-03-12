EasyAdmin Number Field
======================

This field is used to represent the value of properties that store numbers of
any type (integers or decimals). To store only integers, use
:doc:`IntegerField </fields/IntegerField>`.

In :ref:`form pages (edit and new) <crud-pages>` it looks like this:

.. image:: ../images/fields/field-number.png
   :alt: Default style of EasyAdmin number field

Basic Information
-----------------

* **PHP Class**: ``EasyCorp\Bundle\EasyAdminBundle\Field\NumberField``
* **Doctrine DBAL Type** used to store this value: ``decimal``, ``float``,
  ``string`` or ``number`` (``\BcMath\Number``, PHP 8.4+)
* **Symfony Form Type** used to render the field: `NumberType`_
* **Rendered as**:

  .. code-block:: html

    <input type="text">

Options
-------

``setDecimalSeparator``
~~~~~~~~~~~~~~~~~~~~~~~

The numeric values use the decimal separator of the current locale (e.g. 1/10
is shown as ``0.1``). Use this option to set a different character to separate
the decimal part of the number::

    // this would display '12345.67' as '12345,67'
    yield NumberField::new('...')->setDecimalSeparator(',');

This option overrides, for this field only, the value of the
:ref:`setDecimalSeparator() CRUD option <crud-date-time-number-format-options>`.

``setNumberFormat``
~~~~~~~~~~~~~~~~~~~

By default, numbers are formatted according to the current locale. If you prefer to
format the value in any other way, use this option and pass any formatting string valid as an argument of
the ``sprintf()`` function::

    // this would display numbers in scientific notation (e.g. 123456.7890 = '1.234568e+5')
    yield NumberField::new('...')->setNumberFormat('%e');

This option overrides, for this field only, the value of the
:ref:`setNumberFormat() CRUD option <crud-date-time-number-format-options>`.

.. caution::

    Using this option makes EasyAdmin ignore the ``setNumDecimals()`` and
    ``setRoundingMode()`` options.

``setNumDecimals``
~~~~~~~~~~~~~~~~~~

By default, numbers are displayed with up to 3 decimals (e.g. ``5.123456`` is
displayed as ``5.123``). Use this option to set the exact number of decimals::

    // this would format 3 as 3.00 and 5.123 as 5.12
    yield NumberField::new('...')->setNumDecimals(2);

``setRoundingMode``
~~~~~~~~~~~~~~~~~~~

By default, when some value must be rounded to reduce the number of decimals,
the field uses PHP ``\NumberFormatter::ROUND_HALFUP`` strategy. Use this option
to change the rounding strategy. The argument must be one of these constants of
the `PHP NumberFormatter class`_: ``ROUND_DOWN``, ``ROUND_FLOOR``, ``ROUND_UP``,
``ROUND_CEILING``, ``ROUND_HALFDOWN``, ``ROUND_HALFEVEN`` and ``ROUND_HALFUP``::

    yield NumberField::new('...')->setRoundingMode(\NumberFormatter::ROUND_CEILING);

``setStoredAsBcMathNumber``
~~~~~~~~~~~~~~~~~~~~~~~~~~~

If your entity property uses ``\BcMath\Number`` (available in PHP 8.4+), use
this option to convert the form input into a ``\BcMath\Number`` object and
back::

    yield NumberField::new('...')->setStoredAsBcMathNumber();

This is useful when your Doctrine entity uses the ``number`` column type::

    #[ORM\Column(type: Types::NUMBER, precision: 8, scale: 2, nullable: true)]
    public ?\BcMath\Number $price = null;

.. caution::

    This option requires PHP 8.4 or higher and the ``bcmath`` PHP extension.
    It can't be combined with ``setStoredAsString()``.

    The submitted value is parsed by the Symfony ``NumberType`` as a ``float``
    before converting it into a ``\BcMath\Number``, so very large numbers or
    numbers with many decimals can lose precision when editing them.

``setStoredAsString``
~~~~~~~~~~~~~~~~~~~~~

By default, the entity property receives a number. If the property is a string
(e.g. because it uses the ``decimal`` type of Doctrine) use this option so the form
passes a string to it::

    yield NumberField::new('...')->setStoredAsString();

``setThousandsSeparator``
~~~~~~~~~~~~~~~~~~~~~~~~~

By default, the field uses the thousands separator of the current locale (e.g.
``12345.67`` is displayed as ``12,345.67`` in English). Use this option to set
the character used to separate thousands groups::

    // this would display '12345.67' as '12 345.67'
    yield NumberField::new('...')->setThousandsSeparator(' ');

This option overrides, for this field only, the value of the
:ref:`setThousandsSeparator() CRUD option <crud-date-time-number-format-options>`.

.. _`NumberType`: https://symfony.com/doc/current/reference/forms/types/number.html
.. _`PHP NumberFormatter class`: https://www.php.net/manual/en/class.numberformatter.php
