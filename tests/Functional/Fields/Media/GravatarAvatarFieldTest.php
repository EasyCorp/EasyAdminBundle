<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Fields\Media;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\Synthetic\FieldTestEntityGravatarCrudController;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;

final class GravatarAvatarFieldTest extends AbstractFieldFunctionalTestCase
{
    protected function getControllerFqcn(): string
    {
        return FieldTestEntityGravatarCrudController::class;
    }

    #[TestWith([Action::INDEX, 28])]
    #[TestWith([Action::DETAIL, 48])]
    public function testEmailIsDisplayedAsGravatarImage(string $action, int $height): void
    {
        $field = $this->renderField($action, 'avatarField', 'John@Example.com');

        static::assertSame(
            sprintf('https://www.gravatar.com/avatar/%s?s=%d&d=mp', md5('john@example.com'), $height),
            $field->filter('img')->attr('src')
        );
    }

    #[TestWith([Action::INDEX, null])]
    #[TestWith([Action::INDEX, ''])]
    #[TestWith([Action::INDEX, '  '])]
    #[TestWith([Action::DETAIL, null])]
    #[TestWith([Action::DETAIL, ''])]
    #[TestWith([Action::DETAIL, '  '])]
    public function testEmptyEmailIsDisplayedAsNullLabel(string $action, ?string $email): void
    {
        $field = $this->renderField($action, 'avatarField', $email);

        static::assertSame('Null', $field->text());
        static::assertCount(0, $field->filter('img'));
    }

    #[TestWith([null])]
    #[TestWith([''])]
    public function testCustomTemplateIsUsedForEmptyEmail(?string $email): void
    {
        $field = $this->renderField(Action::INDEX, 'emailField', $email);

        static::assertSame('No avatar', $field->filter('.custom-avatar')->text());
    }

    #[TestWith([null])]
    #[TestWith([''])]
    public function testFormattedValueIsUsedForEmptyEmail(?string $email): void
    {
        $field = $this->renderField(Action::INDEX, 'textField', $email);

        static::assertSame('https://example.com/formatted.png', $field->filter('img')->attr('src'));
    }

    private function renderField(string $action, string $property, ?string $email): Crawler
    {
        $entity = $this->createFieldTestEntity([$property => $email]);

        if (Action::DETAIL === $action) {
            $crawler = $this->client->request('GET', $this->generateDetailUrl($entity->getId()));
            // the first avatar of the page is the one that uses the default template
            $field = $crawler->filter('.content-body .field-group.field-avatar .field-value')->first();
        } else {
            $crawler = $this->client->request('GET', $this->generateIndexUrlSortedByIdDesc());
            $field = $crawler->filter(sprintf('tr[data-id="%d"] td[data-column="%s"]', $entity->getId(), $property));
        }

        static::assertResponseIsSuccessful();
        static::assertCount(1, $field);

        return $field;
    }
}
