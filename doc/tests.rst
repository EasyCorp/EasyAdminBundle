Tests
=====

As EasyAdmin is based on Symfony, you can add functional tests for admin pages by
extending the ``WebTestCase`` class and using the `Symfony functional testing workflow`_.

However, as EasyAdmin uses specific ways of displaying the data in its
CRUD pages, a custom test class is provided: ``AbstractCrudTestCase``. The
class is based on traits that define custom asserts and helpers:

#. `Functional Test Case Example`_
#. `URL Generation`_
#. `Actions`_
#. `Asserts`_
#. `Selector Helpers`_

Functional Test Case Example
----------------------------

Suppose you have a :doc:`Dashboard </dashboards>` named ``App\Controller\Admin\AppDashboardController``
and a ``Category`` :doc:`Crud Controller </crud>` named ``App\Controller\Admin\CategoryCrudController``.
Here's an example of a functional test class for that controller.

First, your test class needs to extend the ``AbstractCrudTestCase``::

    // tests/Admin/Controller/CategoryCrudControllerTest.php
    namespace App\Tests\Admin\Controller;

    use App\Controller\Admin\AppDashboardController;
    use App\Controller\Admin\CategoryCrudController;
    use App\Entity\User;
    use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
    use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;

    final class CategoryCrudControllerTest extends AbstractCrudTestCase
    {
        protected function setUp(): void
        {
            parent::setUp();

            // log in a user that has access to the backend
            $user = $this->entityManager->getRepository(User::class)
                ->findOneBy(['email' => 'admin@example.com']);
            $this->client->loginUser($user);
        }

        protected function getControllerFqcn(): string
        {
            return CategoryCrudController::class;
        }

        protected function getDashboardFqcn(): string
        {
            return AppDashboardController::class;
        }

        public function testIndexPage(): void
        {
            $this->client->request('GET', $this->generateIndexUrl());

            static::assertResponseIsSuccessful();
            // the test database contains 12 categories
            $this->assertIndexFullEntityCount(12);
            $this->assertGlobalActionExists(Action::NEW);
            $this->assertIndexColumnExists('name');
        }

        public function testNewPage(): void
        {
            $this->client->request('GET', $this->generateNewFormUrl());

            static::assertResponseIsSuccessful();
            $this->assertFormFieldExists('name');
            $this->assertFormFieldHasLabel('name', 'Name');
        }
    }

If the firewall that protects your backend isn't called ``main``, pass its name as
the second argument of ``loginUser()``.

URL Generation
--------------

The ``CrudTestUrlGeneration`` trait, used by ``AbstractCrudTestCase``, generates
EasyAdmin URLs.

.. note::

    The trait can be used on its own but, in that case, the class that is using
    it needs a class property ``adminUrlGenerator`` (an instance of
    ``EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface``) and
    either of the following:

    * to define two methods ``getControllerFqcn()`` and ``getDashboardFqcn()``;
    * to pass the DashboardFqcn (class name) and ControllerFqcn (class name) as
      input to the URL generation functions.

The following methods generate URLs for the dashboard and CRUD controller defined in
your test class. Use their optional ``$dashboardFqcn`` and ``$controllerFqcn``
arguments (always the last ones) to generate the URLs of other controllers:

* ``getCrudUrl(string $action, string|int|null $entityId = null, array $options = [])``:
  generates any admin URL. The options are the query parameters added to the URL;
* ``generateIndexUrl(?string $query = null)``: the ``index`` page, optionally with a
  search query;
* ``generateNewFormUrl()``: the ``new`` page;
* ``generateEditFormUrl(string|int $id)``: the ``edit`` page of the given entity;
* ``generateDetailUrl(string|int $id)``: the ``detail`` page of the given entity;
* ``generateFilterRenderUrl()``: the URL that renders the filters form.

Actions
-------

Used by the ``AbstractCrudTestCase``, the ``CrudTestActions`` trait provides
helpers to interact with the actions displayed in the backend:

* ``clickOnIndexGlobalAction(string $globalAction)``: clicks on the
  :ref:`global action <global-actions>` with the given name in the page that the
  test client has just loaded.

.. note::

    The trait can be used on its own but, in that case, the class that is using
    it needs a class property ``client``: instance of
    ``Symfony\Bundle\FrameworkBundle\KernelBrowser``. The trait also includes
    the ``CrudTestSelectors`` trait to locate the actions.

Asserts
-------

``AbstractCrudTestCase`` uses two traits that provide asserts specific to
EasyAdmin:

* ``CrudTestIndexAsserts``: providing asserts for the index page of EasyAdmin;
* ``CrudTestFormAsserts``: providing asserts for the form page of EasyAdmin.

.. note::

    These traits can be used on their own but, in that case, the class that is using
    them needs a class property ``client``: instance of
    ``Symfony\Bundle\FrameworkBundle\KernelBrowser``.

All asserts accept an optional ``$message`` as their last argument, which is the text
displayed when the assert fails.

CrudTestIndexAsserts
~~~~~~~~~~~~~~~~~~~~

The following asserts are provided for the :ref:`index page <crud-pages>`:

* ``assertIndexFullEntityCount(int $expectedIndexFullEntityCount)``: the total number
  of entities, in all pages
* ``assertIndexPageEntityCount(int $expectedIndexPageEntityCount)``: the number of
  entities in the current page
* ``assertIndexPagesCount(int $expectedIndexPagesCount)``
* ``assertIndexEntityActionExists(string $action, string|int $entityId)``
* ``assertIndexEntityActionNotExists(string $action, string|int $entityId)``
* ``assertIndexEntityActionTextSame(string $action, string $actionDisplay, string|int $entityId)``
* ``assertIndexEntityActionNotTextSame(string $action, string $actionDisplay, string|int $entityId)``
* ``assertGlobalActionExists(string $action)``
* ``assertGlobalActionNotExists(string $action)``
* ``assertGlobalActionDisplays(string $action, string $actionDisplay)``
* ``assertGlobalActionNotDisplays(string $action, string $actionDisplay)``
* ``assertIndexColumnExists(string $columnName)``
* ``assertIndexColumnNotExists(string $columnName)``
* ``assertIndexColumnHeaderContains(string $columnName, string $columnHeaderValue)``:
  despite its name, the header must be the same as the given text
* ``assertIndexColumnHeaderNotContains(string $columnName, string $columnHeaderValue)``

The ``assertGlobalAction*()`` asserts refer to the
:ref:`global actions <global-actions>` displayed above the listing.

CrudTestFormAsserts
~~~~~~~~~~~~~~~~~~~

The following asserts are provided for the :doc:`fields </fields>` displayed in the
forms of the ``new`` and ``edit`` pages:

* ``assertFormFieldExists(string $fieldName)``
* ``assertFormFieldNotExists(string $fieldName)``
* ``assertFormFieldHasLabel(string $fieldName, string $label)``
* ``assertFormFieldNotHasLabel(string $fieldName, string $label)``

Selector Helpers
----------------

Used by the Asserts to locate elements, the ``CrudTestSelectors`` trait defines
a set of selector helpers tailored to EasyAdmin layout.

.. note::

    The trait can be used on its own. It only defines selector strings.

The following helpers are provided:

* ``getActionSelector(string $action)``
* ``getGlobalActionSelector(string $action)``
* ``getIndexEntityActionSelector(string $action, string|int $entityId)``
* ``getIndexEntityRowSelector(string|int $entityId)``
* ``getIndexColumnSelector(string $columnName, string $type = 'header')`` (the type is
  ``header`` or ``data``)
* ``getIndexHeaderColumnSelector(string $columnName)``
* ``getIndexHeaderRowSelector()``
* ``getFormEntity()``
* ``getEntityFormSelector()``
* ``getFormFieldIdValue(string $fieldName)``
* ``getFormFieldSelector(string $fieldName)``
* ``getFormFieldLabelSelector(string $fieldName)``

.. _`Symfony functional testing workflow`: https://symfony.com/doc/current/testing.html#application-tests
