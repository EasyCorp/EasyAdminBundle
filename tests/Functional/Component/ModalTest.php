<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Twig\Markup;

/**
 * Rendering tests for the <twig:ea:Modal> component.
 */
final class ModalTest extends AbstractFieldFunctionalTestCase
{
    public function testZeroStringTitleAndDescriptionAreRendered(): void
    {
        $html = $this->renderModal('<twig:ea:Modal title="0" description="0" />');

        self::assertStringContainsString('<h4>0</h4>', $html);
        self::assertStringContainsString('<p>0</p>', $html);
    }

    public function testTitleIsRenderedWithoutDescription(): void
    {
        $html = $this->renderModal('<twig:ea:Modal title="0" description="" />');

        self::assertStringContainsString('<h4>0</h4>', $html);
        self::assertStringNotContainsString('<p>', $html);
    }

    public function testDescriptionIsRenderedWithoutTitle(): void
    {
        $html = $this->renderModal('<twig:ea:Modal title="" description="0" />');

        self::assertStringNotContainsString('<h4>', $html);
        self::assertStringContainsString('<p>0</p>', $html);
    }

    #[DataProvider('provideEmptyValues')]
    public function testEmptyTitleAndDescriptionAreNotRendered(mixed $value): void
    {
        $html = $this->renderModal('<twig:ea:Modal title="{{ value }}" description="{{ value }}" />', ['value' => $value]);

        self::assertStringNotContainsString('<h4>', $html);
        self::assertStringNotContainsString('<p>', $html);
    }

    public static function provideEmptyValues(): iterable
    {
        yield 'null' => [null];
        yield 'empty string' => [''];
        yield 'false' => [false];
        yield 'empty markup' => [new Markup('', 'UTF-8')];
    }

    #[DataProvider('provideBlocks')]
    public function testBlocksAreRenderedOnce(string $blockName, string $expectedSelector): void
    {
        $words = (static function (): iterable {
            yield 'Delete';
            yield 'item';
        })();

        $html = $this->renderModal(
            sprintf('<twig:ea:Modal id="modal-1"><twig:block name="%s">{%% for word in words %%}<b>{{ word }}</b>{%% endfor %%}</twig:block></twig:ea:Modal>', $blockName),
            ['words' => $words]
        );

        self::assertSame('<b>Delete</b><b>item</b>', trim((new Crawler($html))->filter($expectedSelector)->html()));
    }

    public static function provideBlocks(): iterable
    {
        yield ['header', '.modal-header'];
        yield ['body', '.modal-body-content'];
        yield ['footer', '.modal-footer'];
    }

    public function testFooterCanContainAFormButton(): void
    {
        $form = static::getContainer()->get('form.factory')
            ->createNamedBuilder('item', options: ['csrf_protection' => false])
            ->add('delete', SubmitType::class)
            ->getForm();

        $html = $this->renderModal(
            '<twig:ea:Modal id="modal-1"><twig:block name="footer">{{ form_widget(form.delete) }}</twig:block></twig:ea:Modal>',
            ['form' => $form->createView()]
        );

        self::assertCount(1, (new Crawler($html))->filter('.modal-footer button[name="item[delete]"]'));
    }

    #[DataProvider('provideEmptyBlocks')]
    public function testEmptyHeaderAndFooterAreNotRendered(string $contents): void
    {
        $html = $this->renderModal(sprintf('<twig:ea:Modal id="modal-1" title="Delete this item?">%s</twig:ea:Modal>', $contents));

        self::assertStringContainsString('<h4>Delete this item?</h4>', $html);
        self::assertStringNotContainsString('modal-header', $html);
        self::assertStringNotContainsString('modal-footer', $html);
    }

    public static function provideEmptyBlocks(): iterable
    {
        yield 'no blocks' => [''];
        yield 'empty blocks' => ['<twig:block name="header"></twig:block><twig:block name="footer"></twig:block>'];
        yield 'blocks with only white space' => ["<twig:block name=\"header\">\n    {% if false %}Header{% endif %}\n</twig:block><twig:block name=\"footer\">\n    {% if false %}Footer{% endif %}\n</twig:block>"];
    }

    public function testBlocksCanUseTheVariablesOfTheCaller(): void
    {
        $html = $this->renderModal(
            '<twig:ea:Modal id="modal-1"><twig:block name="header">Header</twig:block><twig:block name="body">{{ header_html }}</twig:block><twig:block name="footer">{{ header_html }}</twig:block></twig:ea:Modal>',
            ['header_html' => 'Text 1']
        );

        $crawler = new Crawler($html);
        self::assertSame('Text 1', $crawler->filter('.modal-body-content')->text());
        self::assertSame('Text 1', $crawler->filter('.modal-footer')->text());
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderModal(string $template, array $context = []): string
    {
        return static::getContainer()->get('twig')->createTemplate($template)->render($context);
    }
}
