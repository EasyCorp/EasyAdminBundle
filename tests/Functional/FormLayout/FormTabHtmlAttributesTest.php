<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\FormLayout;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\DashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic\FormTabHtmlAttributesCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\FormTestEntityFactory;
use PHPUnit\Framework\Attributes\TestWith;

final class FormTabHtmlAttributesTest extends AbstractCrudTestCase
{
    protected function getControllerFqcn(): string
    {
        return FormTabHtmlAttributesCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return DashboardController::class;
    }

    #[TestWith([Action::NEW])]
    #[TestWith([Action::EDIT])]
    #[TestWith([Action::DETAIL])]
    public function testCustomClassIsMergedWithTheDefaultClasses(string $pageName): void
    {
        $crawler = $this->client->request('GET', $this->generatePageUrl($pageName));

        static::assertCount(1, $crawler->filter('#tab-tab-1.tab-pane.active.css-class-1.custom-tab-class'));
        static::assertCount(1, $crawler->filter('#tab-tab-2.tab-pane'));
        static::assertCount(0, $crawler->filter('#tab-tab-2.custom-tab-class'));
    }

    /**
     * This checks the raw HTML because the parser of the crawler accepts attributes
     * that aren't separated by spaces.
     */
    #[TestWith([Action::NEW])]
    #[TestWith([Action::EDIT])]
    #[TestWith([Action::DETAIL])]
    public function testCustomAttributesAreSeparatedBySpaces(string $pageName): void
    {
        $this->client->request('GET', $this->generatePageUrl($pageName));

        static::assertMatchesRegularExpression(
            '/<div id="tab-tab-1" class="[^"]*" data-a="1" data-b="&quot;2&quot;"\s*>/',
            (string) $this->client->getResponse()->getContent()
        );
    }

    private function generatePageUrl(string $pageName): string
    {
        if (Action::NEW === $pageName) {
            return $this->generateNewFormUrl();
        }

        $entityId = FormTestEntityFactory::createOne()->getId();

        return Action::EDIT === $pageName ? $this->generateEditFormUrl($entityId) : $this->generateDetailUrl($entityId);
    }
}
