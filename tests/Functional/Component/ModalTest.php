<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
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

    private function renderModal(string $template, array $context = []): string
    {
        return static::getContainer()->get('twig')->createTemplate($template)->render($context);
    }
}
