EasyAdmin Avatar Field
======================

This field displays an image representing the avatar of a user based on the value
of some entity property.

In :ref:`form pages (edit and new) <crud-pages>` it renders the avatar image URL
in a ``<input type="text">`` field. In read-only pages (``index`` and ``detail``)
it renders the ``<img>`` element represented by that URL.

This is what the form field looks like:

.. image:: ../images/fields/field-avatar.png
   :alt: Default style of EasyAdmin avatar field

Basic Information
-----------------

* **PHP Class**: ``EasyCorp\Bundle\EasyAdminBundle\Field\AvatarField``
* **Doctrine DBAL Type** used to store this value: ``string`` or ``text``
* **Symfony Form Type** used to render the field: `TextType`_
* **Rendered as**:

  .. code-block:: html

    <input type="text">

Options
-------

``setGravatarDefaultImage``
~~~~~~~~~~~~~~~~~~~~~~~~~~~

When using `Gravatar`_ service, you can customize the default image that will be
shown when the email address has no associated avatar. By default, Gravatar uses
the ``'mp'`` image (a simple silhouette of a person). You can use any of the
predefined `default Gravatar images`_ or use your own custom image by passing its URL::

    // use one of Gravatar's predefined images
    yield AvatarField::new('someEmail')
        ->setIsGravatarEmail()
        ->setGravatarDefaultImage('identicon');

    // use your own custom image (make sure it's publicly accessible)
    yield AvatarField::new('someEmail')
        ->setIsGravatarEmail()
        ->setGravatarDefaultImage('https://example.com/my-default-avatar.png');

``setHeight``
~~~~~~~~~~~~~

Avatar images are rendered as squares, so there is only one option to set the
``height``, which will be the same as its ``width``. By default, avatar images
are ``28px`` tall on the ``index`` page and ``48px`` tall on the ``detail`` page.
Use this option to customize this value::

    use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;

    // if you pass an integer, it's considered the height in pixels
    yield AvatarField::new('...')->setHeight(36);

    // you can also use any of these predefined sizes:
    // 'sm' = 18px; 'md' = 24px; 'lg' = 48px; 'xl' = 96px
    yield AvatarField::new('...')->setHeight('lg');

    // inside configureFields() you have access to the current page name
    // use it to set different values per page
    yield AvatarField::new('...')->setHeight($pageName === Crud::PAGE_DETAIL ? 'lg' : 21);

``setIsGravatarEmail``
~~~~~~~~~~~~~~~~~~~~~~

By default, EasyAdmin considers that the value stored in the property is the full
URL of the avatar image. If you use `Gravatar`_ service, set this option to tell
EasyAdmin that it has to generate the avatar image URL dynamically using the
email stored in the property::

    // turns the email into a URL of the format: 'https://www.gravatar.com/avatar/...'
    yield AvatarField::new('someEmail')->setIsGravatarEmail();

.. _`TextType`: https://symfony.com/doc/current/reference/forms/types/text.html
.. _`Gravatar`: https://gravatar.com/
.. _`default Gravatar images`: https://docs.gravatar.com/sdk/images/#default-image
