<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Actions;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Actions\SaveActionsHtmlAttributesCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;

final class SaveActionsHtmlAttributesTest extends AbstractCrudTestCase
{
    protected function getControllerFqcn(): string
    {
        return SaveActionsHtmlAttributesCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    public function testSaveAndContinueWithCustomAttributesRedirectsToTheEditPage(): void
    {
        $category = CategoryFactory::createOne(['name' => 'Category 1', 'slug' => 'category-1']);
        $editUrl = $this->generateEditFormUrl($category->getId());

        $this->clickSaveButton($editUrl, Action::SAVE_AND_CONTINUE);

        static::assertResponseRedirects($editUrl);
    }

    public function testSaveAndAddAnotherWithCustomAttributesRedirectsToTheNewPage(): void
    {
        $newUrl = $this->generateNewFormUrl();

        $this->clickSaveButton($newUrl, Action::SAVE_AND_ADD_ANOTHER, ['name' => 'Category 1', 'slug' => 'category-1']);

        static::assertResponseRedirects($newUrl);
    }

    public function testCustomValueOfTheSaveButtonIsKept(): void
    {
        $category = CategoryFactory::createOne(['name' => 'Category 1', 'slug' => 'category-1']);
        $editUrl = $this->generateEditFormUrl($category->getId());

        $this->clickSaveButton($editUrl, Action::SAVE_AND_RETURN);

        static::assertResponseRedirects($editUrl);
    }

    public function testCustomNameOfTheSaveButtonIsKept(): void
    {
        $crawler = $this->client->request('GET', $this->generateNewFormUrl());
        $button = $crawler->filter(sprintf('button[data-action-name="%s"]', Action::SAVE_AND_RETURN));

        static::assertSame('custom_name', $button->attr('name'));
        static::assertSame(Action::SAVE_AND_RETURN, $button->attr('value'));
    }

    /**
     * @param array<string, string> $fieldValues
     */
    private function clickSaveButton(string $url, string $actionName, array $fieldValues = []): void
    {
        $crawler = $this->client->request('GET', $url);
        $button = $crawler->filter(sprintf('button[data-action-name="%s"]', $actionName));
        static::assertSame('Value 1', $button->attr('data-custom'));

        $form = $button->form();
        foreach ($fieldValues as $fieldName => $fieldValue) {
            $form[sprintf('Category[%s]', $fieldName)] = $fieldValue;
        }

        $this->client->followRedirects(false);
        $this->client->submit($form);
    }
}
