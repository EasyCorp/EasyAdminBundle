<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\FormLayout;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic\FormFieldLabelSyntheticCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\FormTestEntityFactory;

final class FormFieldLabelsTest extends AbstractCrudTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->client->followRedirects();
    }

    protected function getControllerFqcn(): string
    {
        return FormFieldLabelSyntheticCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    public function testFieldsLabelsInForms(): void
    {
        $crawler = $this->client->request('GET', $this->generateNewFormUrl());

        // fields with no label defined
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-1', 'Tab 1', 'The "Tab 1" does not define any label, so its visually hidden name is generated from its ID.');
        static::assertSame('#tab-1', $crawler->filter('ul.nav-tabs #tablist-tab-1')->attr('href'), 'Tabs without explicit labels get IDs generated automatically with autoincrement numbers.');
        static::assertSelectorNotExists('.form-column.column-1 .form-column-title-content', 'The "Column 1" field does not define any label, so its label element is not rendered.');
        static::assertStringContainsString('form-column-no-header', $crawler->filter('.form-column.column-1')->attr('class'), 'Columns without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-1 .form-fieldset-title-content', 'The "Fieldset 1" field does not define any label, so its label element is not rendered.');
        static::assertStringContainsString('form-fieldset-no-header', $crawler->filter('.form-fieldset.fieldset-1')->attr('class'), 'Fieldsets without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorTextSame('label[for="FormTestEntity_id"]', 'ID', 'The "id" field does not define a label explicitly, so it is generated automatically based on the field name. Edge-case: fields named "id" are labeled as uppercase "ID" instead of the default title-case "Id" of the rest of the fields.');

        // fields with a NULL label defined
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-2', 'Tab 2', 'The "Tab 2" defines its label as NULL, so its visually hidden name is generated from its ID.');
        static::assertSame('#tab-2', $crawler->filter('ul.nav-tabs #tablist-tab-2')->attr('href'), 'Tabs without explicit labels get IDs generated automatically with autoincrement numbers.');
        static::assertSelectorNotExists('.form-column.column-2 .form-column-title-content', 'The "Column 2" field defines its label as NULL, so its label element is not rendered.');
        static::assertStringContainsString('form-column-no-header', $crawler->filter('.form-column.column-2')->attr('class'), 'Columns without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-2 .form-fieldset-title-content', 'The "Fieldset 2" field defines its label as NULL, so its label element is not rendered.');
        static::assertStringContainsString('form-fieldset-no-header', $crawler->filter('.form-fieldset.fieldset-2')->attr('class'), 'Fieldsets without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorTextSame('label[for="FormTestEntity_name"]', 'Name', 'The "name" field uses NULL as the value of the label, which tells EasyAdmin to generate a label automatically as the title-case value of the field name.');

        // fields with a FALSE label defined
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-3', 'Tab 3', 'The "Tab 3" defines its label as FALSE, so its visually hidden name is generated from its ID.');
        static::assertSame('#tab-3', $crawler->filter('ul.nav-tabs #tablist-tab-3')->attr('href'), 'Tabs without explicit labels get IDs generated automatically with autoincrement numbers.');
        static::assertSelectorNotExists('.form-column.column-3 .form-column-title-content', 'The "Column 3" field defines its label as NULL, so its label element is not rendered.');
        static::assertStringContainsString('form-column-no-header', $crawler->filter('.form-column.column-3')->attr('class'), 'Columns without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-3 .form-fieldset-title-content', 'The "Fieldset 3" field defines its label as FALSE, so its label element is not rendered.');
        static::assertStringContainsString('form-fieldset-no-header', $crawler->filter('.form-fieldset.fieldset-3')->attr('class'), 'Fieldsets without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorNotExists('.form-group.field-description label', 'The "description" field uses FALSE as the value of the label, which means that no <label> element should be rendered for that field.');

        // fields with a label defined as an empty string
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-4', 'Tab 4', 'The "Tab 4" defines its label as an empty string, so its visually hidden name is generated from its ID.');
        static::assertSame('#tab-4', $crawler->filter('ul.nav-tabs #tablist-tab-4')->attr('href'), 'Tabs without explicit labels get IDs generated automatically with autoincrement numbers.');
        static::assertSelectorNotExists('.form-column.column-4 .form-column-title-content', 'The "Column 4" field defines its label as an empty string, so its label element is not rendered.');
        static::assertStringContainsString('form-column-no-header', $crawler->filter('.form-column.column-4')->attr('class'), 'Columns without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-4 .form-fieldset-title-content', 'The "Fieldset 4" field defines its label as an empty string, so its label element is not rendered.');
        static::assertStringContainsString('form-fieldset-no-header', $crawler->filter('.form-fieldset.fieldset-4')->attr('class'), 'Fieldsets without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorTextSame('label[for="FormTestEntity_email"]', '', 'The "email" field defines an empty string as the label, so it renders a <label> element to keep the design layout but without any contents inside.');

        // fields with a label defined as a text string
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-tab-5', 'Tab 5', 'The "Tab 5" defines its label as a text string.');
        static::assertSame('#tab-tab-5', $crawler->filter('ul.nav-tabs #tablist-tab-tab-5')->attr('href'), 'Tabs with labels get IDs generated as the slugs of their labels.');
        static::assertSelectorTextSame('.form-column.column-5 .form-column-title-content', 'Column 5', 'The "Column 5" field defines its label as a text string.');
        static::assertSelectorNotExists('.form-column.column-5.form-column-no-header');
        static::assertSelectorTextSame('.form-fieldset.fieldset-5 .form-fieldset-title-content', 'Fieldset 5', 'The "Fieldset 5" field defines its label as text string.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-5.form-fieldset-no-header');
        static::assertSelectorTextSame('label[for="FormTestEntity_createdAt"]', 'Lorem Ipsum 1', 'The "createdAt" field defines a regular text string as its label (no HTML contents).');

        // fields with a label defined as a translatable string
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-tab-6', 'Tab 6', 'The "Tab 6" defines its label as a translatable string.');
        static::assertSame('#tab-tab-6', $crawler->filter('ul.nav-tabs #tablist-tab-tab-6')->attr('href'), 'Tabs with labels get IDs generated as the slugs of their labels.');
        static::assertSelectorTextSame('.form-column.column-6 .form-column-title-content', 'Column 6', 'The "Column 6" field defines its label as a translatable string.');
        static::assertSelectorNotExists('.form-column.column-6.form-column-no-header');
        static::assertSelectorTextSame('.form-fieldset.fieldset-6 .form-fieldset-title-content', 'Fieldset 6', 'The "Fieldset 6" field defines its label as translatable string.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-6.form-fieldset-no-header');
        static::assertSelectorTextSame('label[for="FormTestEntity_priority"]', 'Priority Lorem Ipsum', 'The "priority" field defines its label as a translatable string with regular text (no HTML contents).');

        // fields with a label defined as a string with HTML contents
        static::assertSame('<span class="tab-nav-item-label" data-content="Tab 7"><span class="text-danger">Tab</span> <b>7</b></span>', trim($crawler->filter('ul.nav-tabs #tablist-tab-tab-7')->html()), 'The "Tab 7" defines its label as a text string with HTML contents, which must be rendered instead of escaped.');
        static::assertSame('#tab-tab-7', $crawler->filter('ul.nav-tabs #tablist-tab-tab-7')->attr('href'), 'Tabs with labels get IDs generated as the slugs of their labels but HTML tags must be removed.');
        static::assertSame('<a href="https://example.com">Column</a> <b>7</b>', trim($crawler->filter('.form-column.column-7 .form-column-title-content')->html()), 'The "Column 7" defines its label as a text string with HTML contents, which must be rendered instead of escaped.');
        static::assertSelectorNotExists('.form-column.column-7.form-column-no-header');
        static::assertSame('<a href="https://example.com">Fieldset</a> <b>7</b>', trim($crawler->filter('.form-fieldset.fieldset-7 .form-fieldset-title-content')->html()), 'The "Fieldset 7" defines its label as a text string with HTML contents, which must be rendered instead of escaped.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-7.form-fieldset-no-header');
        static::assertSame('<a href="https://example.com">Phone</a> <b>Lorem</b> Ipsum', $crawler->filter('label[for="FormTestEntity_phone"]')->html(), 'The "phone" field defines its label as regular string with HTML contents, which must be rendered instead of escaped (HTML is allowed in field labels).');

        // fields with a label defined as a translatable string with HTML contents
        static::assertSame('<span class="tab-nav-item-label" data-content="Tab 8"><span class="text-danger">Tab</span> <b>8</b></span>', trim($crawler->filter('ul.nav-tabs #tablist-tab-tab-8')->html()), 'The "Tab 8" defines its label as a translatable string with HTML contents, which must be rendered instead of escaped.');
        static::assertSame('#tab-tab-8', $crawler->filter('ul.nav-tabs #tablist-tab-tab-8')->attr('href'), 'Tabs with labels get IDs generated as the slugs of their labels but HTML tags must be removed.');
        static::assertSame('<a href="https://example.com">Column</a> <b>8</b>', trim($crawler->filter('.form-column.column-8 .form-column-title-content')->html()), 'The "Column 8" defines its label as a translatable string with HTML contents, which must be rendered instead of escaped.');
        static::assertSelectorNotExists('.form-column.column-8.form-column-no-header');
        static::assertSame('<a href="https://example.com">Fieldset</a> <b>8</b>', trim($crawler->filter('.form-fieldset.fieldset-8 .form-fieldset-title-content')->html()), 'The "Fieldset 8" defines its label as a text string with HTML contents, which must be rendered instead of escaped.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-8.form-fieldset-no-header');
        static::assertSame('<a href="https://example.com">Street</a> <b>Lorem</b> Ipsum', $crawler->filter('label[for="FormTestEntity_street"]')->html(), 'The "street" field defines its label as translatable string with HTML contents, which must be rendered instead of escaped (HTML is allowed in field labels).');
    }

    public function testFieldsLabelsOnDetailPage(): void
    {
        $entity = FormTestEntityFactory::createOne(['name' => 'Test Entity']);

        $crawler = $this->client->request('GET', $this->generateDetailUrl($entity->getId()));

        // fields with no label defined
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-1', 'Tab 1', 'The "Tab 1" does not define any label, so its visually hidden name is generated from its ID.');
        static::assertSame('#tab-1', $crawler->filter('ul.nav-tabs #tablist-tab-1')->attr('href'), 'Tabs without explicit labels get IDs generated automatically with autoincrement numbers.');
        static::assertSelectorNotExists('.form-column.column-1 .form-column-title-content', 'The "Column 1" field does not define any label, so its label element is not rendered.');
        static::assertStringContainsString('form-column-no-header', $crawler->filter('.form-column.column-1')->attr('class'), 'Columns without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-1 .form-fieldset-title-content', 'The "Fieldset 1" field does not define any label, so its label element is not rendered.');
        static::assertStringContainsString('form-fieldset-no-header', $crawler->filter('.form-fieldset.fieldset-1')->attr('class'), 'Fieldsets without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorTextSame('.field-group.field-id .field-label > div', 'ID', 'The "id" field does not define a label explicitly, so it is generated automatically based on the field name. Edge-case: fields named "id" are labeled as uppercase "ID" instead of the default title-case "Id" of the rest of the fields.');

        // fields with a NULL label defined
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-2', 'Tab 2', 'The "Tab 2" defines its label as NULL, so its visually hidden name is generated from its ID.');
        static::assertSame('#tab-2', $crawler->filter('ul.nav-tabs #tablist-tab-2')->attr('href'), 'Tabs without explicit labels get IDs generated automatically with autoincrement numbers.');
        static::assertSelectorNotExists('.form-column.column-2 .form-column-title-content', 'The "Column 2" field defines its label as NULL, so its label element is not rendered.');
        static::assertStringContainsString('form-column-no-header', $crawler->filter('.form-column.column-2')->attr('class'), 'Columns without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-2 .form-fieldset-title-content', 'The "Fieldset 2" field defines its label as NULL, so its label element is not rendered.');
        static::assertStringContainsString('form-fieldset-no-header', $crawler->filter('.form-fieldset.fieldset-2')->attr('class'), 'Fieldsets without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorTextSame('.field-group.field-name .field-label > div', 'Name', 'The "name" field uses NULL as the value of the label, which tells EasyAdmin to generate a label automatically as the title-case value of the field name.');

        // fields with a FALSE label defined
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-3', 'Tab 3', 'The "Tab 3" defines its label as FALSE, so its visually hidden name is generated from its ID.');
        static::assertSame('#tab-3', $crawler->filter('ul.nav-tabs #tablist-tab-3')->attr('href'), 'Tabs without explicit labels get IDs generated automatically with autoincrement numbers.');
        static::assertSelectorNotExists('.form-column.column-3 .form-column-title-content', 'The "Column 3" field defines its label as NULL, so its label element is not rendered.');
        static::assertStringContainsString('form-column-no-header', $crawler->filter('.form-column.column-3')->attr('class'), 'Columns without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-3 .form-fieldset-title-content', 'The "Fieldset 3" field defines its label as FALSE, so its label element is not rendered.');
        static::assertStringContainsString('form-fieldset-no-header', $crawler->filter('.form-fieldset.fieldset-3')->attr('class'), 'Fieldsets without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorNotExists('.field-group.field-description .field-label', 'The "description" field uses FALSE as the value of the label, which means that no <label> element should be rendered for that field.');

        // fields with a label defined as an empty string
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-4', 'Tab 4', 'The "Tab 4" defines its label as an empty string, so its visually hidden name is generated from its ID.');
        static::assertSame('#tab-4', $crawler->filter('ul.nav-tabs #tablist-tab-4')->attr('href'), 'Tabs without explicit labels get IDs generated automatically with autoincrement numbers.');
        static::assertSelectorNotExists('.form-column.column-4 .form-column-title-content', 'The "Column 4" field defines its label as an empty string, so its label element is not rendered.');
        static::assertStringContainsString('form-column-no-header', $crawler->filter('.form-column.column-4')->attr('class'), 'Columns without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-4 .form-fieldset-title-content', 'The "Fieldset 4" field defines its label as an empty string, so its label element is not rendered.');
        static::assertStringContainsString('form-fieldset-no-header', $crawler->filter('.form-fieldset.fieldset-4')->attr('class'), 'Fieldsets without explicit labels get a special CSS class to adjust the page design.');
        static::assertSelectorTextSame('.field-group.field-email .field-label > div', '', 'The "email" field defines an empty string as the label, so it renders a <label> element to keep the design layout but without any contents inside.');

        // fields with a label defined as a text string
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-tab-5', 'Tab 5', 'The "Tab 5" defines its label as a text string.');
        static::assertSame('#tab-tab-5', $crawler->filter('ul.nav-tabs #tablist-tab-tab-5')->attr('href'), 'Tabs with labels get IDs generated as the slugs of their labels.');
        static::assertSelectorTextSame('.form-column.column-5 .form-column-title-content', 'Column 5', 'The "Column 5" field defines its label as a text string.');
        static::assertSelectorNotExists('.form-column.column-5.form-column-no-header');
        static::assertSelectorTextSame('.form-fieldset.fieldset-5 .form-fieldset-title-content', 'Fieldset 5', 'The "Fieldset 5" field defines its label as text string.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-5.form-fieldset-no-header');
        static::assertSelectorTextSame('.field-group.field-created-at .field-label > div', 'Lorem Ipsum 1', 'The "createdAt" field defines a regular text string as its label (no HTML contents).');

        // fields with a label defined as a translatable string
        static::assertSelectorTextSame('ul.nav-tabs #tablist-tab-tab-6', 'Tab 6', 'The "Tab 6" defines its label as a translatable string.');
        static::assertSame('#tab-tab-6', $crawler->filter('ul.nav-tabs #tablist-tab-tab-6')->attr('href'), 'Tabs with labels get IDs generated as the slugs of their labels.');
        static::assertSelectorTextSame('.form-column.column-6 .form-column-title-content', 'Column 6', 'The "Column 6" field defines its label as a translatable string.');
        static::assertSelectorNotExists('.form-column.column-6.form-column-no-header');
        static::assertSelectorTextSame('.form-fieldset.fieldset-6 .form-fieldset-title-content', 'Fieldset 6', 'The "Fieldset 6" field defines its label as translatable string.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-6.form-fieldset-no-header');
        static::assertSelectorTextSame('.field-group.field-priority .field-label > div', 'Priority Lorem Ipsum', 'The "priority" field defines its label as a translatable string with regular text (no HTML contents).');

        // fields with a label defined as a string with HTML contents
        static::assertSame('<span class="tab-nav-item-label" data-content="Tab 7"><span class="text-danger">Tab</span> <b>7</b></span>', trim($crawler->filter('ul.nav-tabs #tablist-tab-tab-7')->html()), 'The "Tab 7" defines its label as a text string with HTML contents, which must be rendered instead of escaped.');
        static::assertSame('#tab-tab-7', $crawler->filter('ul.nav-tabs #tablist-tab-tab-7')->attr('href'), 'Tabs with labels get IDs generated as the slugs of their labels but HTML tags must be removed.');
        static::assertSame('<a href="https://example.com">Column</a> <b>7</b>', trim($crawler->filter('.form-column.column-7 .form-column-title-content')->html()), 'The "Column 7" defines its label as a text string with HTML contents, which must be rendered instead of escaped.');
        static::assertSelectorNotExists('.form-column.column-7.form-column-no-header');
        static::assertSame('<a href="https://example.com">Fieldset</a> <b>7</b>', trim($crawler->filter('.form-fieldset.fieldset-7 .form-fieldset-title-content')->html()), 'The "Fieldset 7" defines its label as a text string with HTML contents, which must be rendered instead of escaped.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-7.form-fieldset-no-header');
        static::assertSame('<a href="https://example.com">Phone</a> <b>Lorem</b> Ipsum', trim($crawler->filter('.field-group.field-phone .field-label > div')->html()), 'The "phone" field defines its label as regular string with HTML contents, which must be rendered instead of escaped (HTML is allowed in field labels).');

        // fields with a label defined as a translatable string with HTML contents
        static::assertSame('<span class="tab-nav-item-label" data-content="Tab 8"><span class="text-danger">Tab</span> <b>8</b></span>', trim($crawler->filter('ul.nav-tabs #tablist-tab-tab-8')->html()), 'The "Tab 8" defines its label as a translatable string with HTML contents, which must be rendered instead of escaped.');
        static::assertSame('#tab-tab-8', $crawler->filter('ul.nav-tabs #tablist-tab-tab-8')->attr('href'), 'Tabs with labels get IDs generated as the slugs of their labels but HTML tags must be removed.');
        static::assertSame('<a href="https://example.com">Column</a> <b>8</b>', trim($crawler->filter('.form-column.column-8 .form-column-title-content')->html()), 'The "Column 8" defines its label as a translatable string with HTML contents, which must be rendered instead of escaped.');
        static::assertSelectorNotExists('.form-column.column-8.form-column-no-header');
        static::assertSame('<a href="https://example.com">Fieldset</a> <b>8</b>', trim($crawler->filter('.form-fieldset.fieldset-8 .form-fieldset-title-content')->html()), 'The "Fieldset 8" defines its label as a text string with HTML contents, which must be rendered instead of escaped.');
        static::assertSelectorNotExists('.form-fieldset.fieldset-8.form-fieldset-no-header');
        static::assertSame('<a href="https://example.com">Street</a> <b>Lorem</b> Ipsum', trim($crawler->filter('.field-group.field-street .field-label > div')->html()), 'The "street" field defines its label as translatable string with HTML contents, which must be rendered instead of escaped (HTML is allowed in field labels).');
    }
}
