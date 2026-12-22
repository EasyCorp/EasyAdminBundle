EasyAdmin
=========

`EasyAdmin`_ creates beautiful administration backends for your Symfony
applications. It's free, fast, and fully documented.

.. admonition:: Screencast
    :class: screencast

    Like video tutorials? See the `EasyAdmin Screencast on SymfonyCasts`_.

Table of Contents
-----------------

* :doc:`Dashboards </dashboards>` (main menu, user menu, admin context, translations)
* :doc:`CRUD controllers </crud>` (entities, pagination, search, sorting, forms,
  performance)
* :doc:`Design </design>` (theme colors and fonts, UI Kit, CSS variables, recipes,
  custom pages, templates, custom CSS/JS assets)
* :doc:`Fields </fields>` (field configurators, custom fields, form columns, tabs
  and fieldsets)
* :doc:`Filters </filters>` (custom filters, filtering unmapped properties)
* :doc:`Actions </actions>` (CRUD actions, custom actions, batch actions,
  permissions, conditional display)
* :doc:`Security </security>` (access control, menu/action/field/entity permissions,
  custom voters)
* :doc:`Events </events>` (entity events, CRUD events, JavaScript events)
* :doc:`Tests </tests>` (functional testing, utilities, assertions)
* :doc:`Content Lock </content-lock>` (editing locks, conflict prevention)
* :doc:`Messenger Inspector </messenger-inspector>` (message history,
  errors, retries)
* :doc:`AI Coding Agents </ai-coding-agents>` (agent skills for Claude Code,
  Codex, Cursor, GitHub Copilot, and other agents)
* :doc:`Upgrade </upgrade>` (from EasyAdmin 4 and between 5.x versions)
* :doc:`Appendix: EasyAdmin Pro </pro>` (installation and setup of the Pro
  features)
* :doc:`Appendix: Twig Components </components>` (reusable UI components: badges, buttons,
  icons, modals, dropdown menus)

Technical Requirements
----------------------

EasyAdmin requires the following:

* PHP 8.2 or higher;
* Symfony 6.4 or higher;
* Doctrine ORM entities (Doctrine ODM is not supported).

EasyAdmin works with long-running PHP runtimes, such as the
`worker mode of FrankenPHP`_, where the same application serves many requests
without restarting. The services of EasyAdmin reset the data of each request
before handling the next one. Your dashboard and CRUD controllers are services
too, so don't store data of the current request (the user, the entity, etc.)
in their properties.

Installation
------------

Run the following command to install EasyAdmin in your application:

.. code-block:: terminal

    $ composer require easycorp/easyadmin-bundle

If you use `Symfony Flex`_ in your application, you are ready to :doc:`create your first Dashboard </dashboards>`.
Otherwise, keep reading because you need to perform some manual configuration.

Manual Configuration for Applications Not Using Symfony Flex
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

In most Symfony applications **you don't need to make any of the following changes**.
These steps are only required for applications that do not use Symfony Flex.

First, register the following bundles in your application. Edit the
``config/bundles.php`` file and add the following::

    return [
        // ...
        EasyCorp\Bundle\EasyAdminBundle\EasyAdminBundle::class => ['all' => true],
        Symfony\UX\TwigComponent\TwigComponentBundle::class => ['all' => true],
        Twig\Extra\TwigExtraBundle\TwigExtraBundle::class => ['all' => true],
    ];

Check that ``DoctrineBundle``, ``SecurityBundle`` and ``TwigBundle`` are also
registered. EasyAdmin uses `Twig Components`_ to build its interface (see
:doc:`the Twig components reference </components>`) and the functions of
``TwigExtraBundle`` in its templates.

Next, create the following configuration file for Twig Components:

.. code-block:: yaml

    # config/packages/twig_component.yaml
    twig_component:
        anonymous_template_directory: 'components/'
        defaults:
            # Namespace & directory for components
            App\Twig\Components\: 'components/'

If this file already exists in your application, leave it as it is. Otherwise,
copy its contents from the `configuration recipe of Symfony UX Twig Component`_.

Then, create the configuration file that loads the routes of your backend:

.. code-block:: yaml

    # config/routes/easyadmin.yaml
    easyadmin:
        resource: .
        type: easyadmin.routes

Finally, copy the CSS and JavaScript files of EasyAdmin to your ``public/``
directory. Run this command again each time you update EasyAdmin:

.. code-block:: terminal

    $ php bin/console assets:install

That's all! You are now ready to use EasyAdmin in your application. Start by
:doc:`creating your first Dashboard </dashboards>`.

.. _`EasyAdmin`: https://github.com/EasyCorp/EasyAdminBundle
.. _`EasyAdmin Screencast on SymfonyCasts`: https://symfonycasts.com/screencast/easyadminbundle
.. _`worker mode of FrankenPHP`: https://frankenphp.dev/docs/worker/
.. _`Symfony Flex`: https://symfony.com/doc/current/setup/flex.html
.. _`Twig Components`: https://symfony.com/bundles/ux-twig-component/current/index.html
.. _`configuration recipe of Symfony UX Twig Component`: https://github.com/symfony/recipes/tree/main/symfony/ux-twig-component/
