EasyAdmin Image Field
=====================

This field is used to manage the uploading of images to the backend. The entity
property only stores the path to the image (relative to the upload directory).
The actual image contents are stored on the server filesystem or on any remote
system configured via the `league/flysystem-bundle`_.

In :ref:`form pages (edit and new) <crud-pages>` it looks like this:

.. image:: ../images/fields/field-image.png
   :alt: Default style of EasyAdmin image field

Basic Information
-----------------

* **PHP Class**: ``EasyCorp\Bundle\EasyAdminBundle\Field\ImageField``
* **Doctrine DBAL Type** used to store this value: ``string`` (or ``json``
  when uploading :ref:`multiple images <field-file-multiple>`)
* **Symfony Form Type** used to render the field: ``FileUploadType``, a custom
  form type created by EasyAdmin
* **Rendered as**:

  .. code-block:: html

    <!-- when loading the page this is transformed into a dynamic widget via JavaScript -->
    <input type="file">

Options
-------

``setBasePath``
~~~~~~~~~~~~~~~

By default, images are loaded in read-only pages (``index`` and ``detail``) "as is",
without changing their path. If you serve your images under some path (e.g.
``uploads/images/``) use this option to configure that::

    yield ImageField::new('...')->setBasePath('uploads/images/');

``setUploadDir``
~~~~~~~~~~~~~~~~

**This option is required.** Use it to set the directory where uploaded images
are stored. Relative paths are resolved from your project root directory and
absolute filesystem paths are used as-is::

    // relative to your project root directory
    yield ImageField::new('...')->setUploadDir('public/uploads/images/');
    // absolute filesystem paths are also supported
    yield ImageField::new('...')->setUploadDir('/mnt/data/images/');
    // the property will only store the file path relative to this dir
    // (e.g. 'logo.png', 'venue/layout.jpg')

``ImageField`` does not define a default upload directory. If you don't call this
method, an exception will be thrown.

.. note::

    Images stored outside your project's ``public/`` directory are not accessible
    by web browsers, so they can't be displayed and the upload form doesn't show
    the view/download links for them. If you serve those images by other means
    (e.g. a custom controller), use ``setBasePath()`` to display them on the
    ``index``/``detail`` pages and ``->setFormTypeOption('download_path', '...')``
    for the links of the upload form.

``setFileConstraints``
~~~~~~~~~~~~~~~~~~~~~~

By default, the uploaded file is validated using an empty `Image constraint`_
(which means it only validates that the uploaded file is of type image). Use this
option to define the constraints applied to the uploaded file::

    use Symfony\Component\Validator\Constraints\Image;

    yield ImageField::new('...')->setFileConstraints(new Image(maxWidth: 2000, maxHeight: 2000));

Your constraints replace the default ``Image`` constraint, so include it if you
still want to validate that the uploaded file is an image.

``setUploadedFileNamePattern``
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

By default, uploaded images are stored with the same name as the original files and
the extension that matches their contents. Use this option to rename the image files
after uploading. The string pattern passed as argument can include special values
such as ``[slug]``, ``[contenthash]``, ``[uuid]`` and ``[extension]``. Read the
:ref:`full list of placeholders <field-file-name-pattern>` available in ``FileField``.

You can combine them in any way::

    yield ImageField::new('...')
        ->setUploadedFileNamePattern('[YYYY]/[MM]/[DD]/[slug]-[contenthash].[extension]');

The argument of this method also accepts a closure that receives Symfony's
``UploadedFile`` instance as its only argument. Unlike the
:doc:`FileField </fields/FileField>` closure, it is not given the current entity
instance::

    use Symfony\Component\HttpFoundation\File\UploadedFile;

    yield ImageField::new('...')->setUploadedFileNamePattern(
        fn (UploadedFile $file): string => sprintf('upload_%d_%s.%s', random_int(1, 999), $file->getFilename(), $file->guessExtension())
    );

The string returned by the closure still goes through the placeholder
substitution described above, so you can combine both mechanisms.

The final file name must be a relative path inside the upload directory.
Otherwise (e.g. if it's an absolute path, it contains a ``..`` part or it
doesn't end with a file name), the image is not uploaded and the form shows a
validation error. Backslashes are always considered directory separators, so
they are replaced by ``/`` in the stored file name.

``isDeletable``
~~~~~~~~~~~~~~~

By default, the image upload widget shows a "delete" checkbox that allows users
to remove the uploaded image. Use this option to hide that checkbox::

    yield ImageField::new('...')->isDeletable(false);

When this option is disabled, the field also ignores any deletion sent in the
submitted form data, so users can't remove the stored images of this field.

``isDownloadable``
~~~~~~~~~~~~~~~~~~

By default, a link to download the uploaded image is displayed next to the form
field. Use this option to hide that link::

    yield ImageField::new('...')->isDownloadable(false);

``isViewable``
~~~~~~~~~~~~~~

By default, a link to view the uploaded image is displayed next to the form field.
Use this option to hide that link::

    yield ImageField::new('...')->isViewable(false);

``maxSize``
~~~~~~~~~~~

Use this option to set the maximum allowed image size. The value can be an integer
(number of bytes) or a suffixed string (e.g. ``'200k'``, ``'2M'``, ``'1G'`` for
SI units or ``'1Ki'``, ``'1Mi'`` for binary units)::

    yield ImageField::new('...')->maxSize('5M');
    yield ImageField::new('...')->maxSize(1048576); // 1 MB in bytes

You can customize the error message by passing a second argument::

    yield ImageField::new('...')->maxSize('2M', 'The image "{{ name }}" is too large ({{ size }} {{ suffix }}). Maximum allowed: {{ limit }} {{ suffix }}.');

The error message can include the same placeholders as the ``maxSize()`` option of
:doc:`FileField </fields/FileField>`.

``mimeTypes``
~~~~~~~~~~~~~

By default, the accepted MIME types are set to ``image/*``, which restricts the
browser's file dialog to image files. Use this option to customize the accepted
file types. The value is a string with a comma-separated list of file extensions
or MIME types. You can use any value valid in the `HTML "accept" attribute`_::

    yield ImageField::new('...')->mimeTypes('.png,.jpg,.webp');
    yield ImageField::new('...')->mimeTypes('image/png,image/jpeg');

When this option is set, the corresponding MIME types are also added
automatically as validation constraints. You can customize the error message
shown when the validation fails by passing a second argument::

    yield ImageField::new('...')->mimeTypes('.png,.jpg', 'The image "{{ name }}" has MIME type "{{ type }}" but only "{{ types }}" are allowed.');

The error message can include the same placeholders as the ``mimeTypes()`` option of
:doc:`FileField </fields/FileField>`.

``setHeight``
~~~~~~~~~~~~~

By default, images are at most 50px tall (36px with the ``xs`` and ``sm``
spacings of the theme) on the ``index`` page and at most 300px tall on the
``detail`` page. Use this option to set a different maximum height, in pixels::

    use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;

    yield ImageField::new('...')->setHeight(80);

    // inside configureFields() you have access to the current page name
    // use it to set different values per page
    yield ImageField::new('...')->setHeight(Crud::PAGE_INDEX === $pageName ? 80 : 500);

Images are never made bigger than their original size, and their width is
limited to twice this height. This size doesn't change with the spacing of the
theme.

Replaced File Behavior
~~~~~~~~~~~~~~~~~~~~~~

Use one of these options to define what happens to the old image when a user uploads
a new image to replace it:

* ``deleteReplacedFile()`` (default): the old image is deleted. If the new image has
  the same name as an existing file, a numeric suffix (``_1``, ``_2``, etc.) is
  added to its name;
* ``keepReplacedFile()``: the old image is kept. If the new image has the same name
  as an existing file, that file is overwritten;
* ``keepReplacedFileOrFail()``: the old image is kept. If the new image has the same
  name as an existing file, the form shows an error.

These options only apply to replaced images. When a user explicitly deletes an
image, the file is always deleted. Files are deleted only after the entity is
saved, so they are kept if saving the entity fails.

Serving Uploaded Images Safely
------------------------------

``ImageField`` accepts SVG images by default, and SVG files can contain embedded
JavaScript. Images shown as previews (via ``<img>`` tags) are safe, because
browsers never run scripts embedded in ``<img>`` sources. However, opening an
SVG file *directly* (as a top-level document, e.g. through a "view" link)
renders it inline and runs its scripts in the session of the user who opens it
(a stored `XSS`_ attack).

To prevent this, EasyAdmin **forces a download** (instead of opening the file
inline) for all uploaded images except those of well-known raster types
(``.png``, ``.jpg``, ``.gif``, ``.webp``, ``.bmp`` and ``.ico``), so
images such as ``.svg`` or ``.avif`` are downloaded. You can change this
default behavior with the following option.

``allowRiskyInlineRender``
~~~~~~~~~~~~~~~~~~~~~~~~~~

If you fully trust the uploaded contents, use this option to disable the
protection above and allow those images to be opened inline again::

    yield ImageField::new('...')->allowRiskyInlineRender();

.. caution::

    Only enable this when uploads are restricted to trusted users, SVGs are
    sanitized, or images are served from a separate domain. Otherwise a malicious
    ``.svg`` upload can run JavaScript in the backend user's session.

.. note::

    Forcing a download in the backend only protects EasyAdmin's own links. The
    files are still served as static assets, so a user who opens the file URL
    directly is not protected by this setting. For full protection, serve the
    upload directory with the ``Content-Disposition: attachment`` header (via your
    web server configuration) or store uploads outside the public web root.

Flysystem Integration (Remote Storage)
--------------------------------------

By default, ``ImageField`` stores uploaded images on the local filesystem. If you
need to store images in a remote storage service (Amazon S3, Google Cloud Storage,
Azure Blob Storage, etc.) you can integrate with `Flysystem`_ via the
`league/flysystem-bundle`_.

First, read the :ref:`Flysystem section of FileField <field-file-flysystem>` to learn
how to install and configure Flysystem. Then, use the ``setFlysystemStorage()``
method to define the storage where images are uploaded::

    yield ImageField::new('photo')
        ->setFlysystemStorage('default.storage')
        ->setUploadDir('images/')
        ->setUploadedFileNamePattern('[uuid].[extension]');

The ``setFlysystemUrlPrefix()`` option and the rest of the behavior are also the
same as in ``FileField``.

.. _`HTML "accept" attribute`: https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Attributes/accept
.. _`Image constraint`: https://symfony.com/doc/current/reference/constraints/Image.html
.. _`Flysystem`: https://flysystem.thephpleague.com
.. _`league/flysystem-bundle`: https://github.com/thephpleague/flysystem-bundle
.. _`XSS`: https://owasp.org/www-community/attacks/xss/
