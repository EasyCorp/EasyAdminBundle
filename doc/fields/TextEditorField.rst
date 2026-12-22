EasyAdmin Text Editor Field
===========================

This field creates a JavaScript-based WYSIWYG editor based on the `Trix editor`_
to manage long texts.

In :ref:`form pages (edit and new) <crud-pages>` it looks like this:

.. image:: ../images/fields/field-texteditor.png
   :alt: Default style of EasyAdmin text editor field

.. tip::

    EasyAdmin provides other fields for long text contents:
    :doc:`TextareaField </fields/TextareaField>` is ideal for long contents that
    don't need any formatting; :doc:`CodeEditorField </fields/CodeEditorField>`
    is ideal to edit and store any kind of source code. If you store contents
    as Markdown, :doc:`MarkdownEditorField </fields/MarkdownEditorField>`
    (EasyAdmin Pro) adds a formatting toolbar and a live preview.

In the ``detail`` page, the contents are displayed directly. In the ``index`` page,
the field displays a link that opens the contents in a modal window. In both pages,
the HTML tags of the contents are escaped, so they are displayed as text.

Basic Information
-----------------

* **PHP Class**: ``EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField``
* **Doctrine DBAL Type** used to store this value: ``text``
* **Symfony Form Type** used to render the field: `TextEditorType`_, which is
  based on Symfony's `TextareaType`_
* **Rendered as**:

  .. code-block:: html

    <!-- when loading the page this is transformed into a WYSIWYG editor via JavaScript -->
    <textarea> ... </textarea>

Options
-------

``setNumOfRows``
~~~~~~~~~~~~~~~~

The height of the editor used in form pages (``new`` and ``edit``) is as large
as needed to display its contents. This height also grows dynamically (via
JavaScript) to always match the number of rows of its contents.

This option sets the number of rows displayed when the field contents are empty.
By default, the initial height is small (``5`` rows), so it's a good idea to
increase this value when the expected content is much longer (e.g. a blog post)::

    yield TextEditorField::new('...')->setNumOfRows(30);

``setTrixEditorConfig``
~~~~~~~~~~~~~~~~~~~~~~~

This option allows you to pass a PHP array of the configuration options to set
or update in the JavaScript Trix editor used by this field::

    yield TextEditorField::new('...')->setTrixEditorConfig([
        'blockAttributes' => [
            'default' => ['tagName' => 'p'],
            'heading1' => ['tagName' => 'h2'],
        ],
        'css' => [
            'attachment' => 'admin_file_field_attachment',
        ],
    ]);

See the `src/trix/config/ folder`_ in the Trix editor repository to learn about
all the available configuration options.

.. _`Trix editor`: https://github.com/basecamp/trix
.. _`TextEditorType`: https://github.com/EasyCorp/EasyAdminBundle/blob/5.x/src/Form/Type/TextEditorType.php
.. _`TextareaType`: https://symfony.com/doc/current/reference/forms/types/textarea.html
.. _`src/trix/config/ folder`: https://github.com/basecamp/trix/tree/main/src/trix/config
