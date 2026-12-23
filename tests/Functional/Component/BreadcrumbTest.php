<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Rendering tests for the <twig:ea:Breadcrumb> component and its sub-components.
 */
final class BreadcrumbTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultBreadcrumb(): void
    {
        self::assertSame(
            '<nav class="ea-breadcrumb" aria-label="Breadcrumb"><ol class="ea-breadcrumb-list"></ol></nav>',
            $this->renderBreadcrumb('<twig:ea:Breadcrumb />')
        );
    }

    public function testSlashSeparator(): void
    {
        self::assertSame(
            '<nav class="ea-breadcrumb ea-breadcrumb-slash" aria-label="Breadcrumb"><ol class="ea-breadcrumb-list"></ol></nav>',
            $this->renderBreadcrumb('<twig:ea:Breadcrumb separator="slash" />')
        );
    }

    public function testUnknownSeparatorFallsBackToChevron(): void
    {
        self::assertSame(
            '<nav class="ea-breadcrumb" aria-label="Breadcrumb"><ol class="ea-breadcrumb-list"></ol></nav>',
            $this->renderBreadcrumb('<twig:ea:Breadcrumb separator="arrow" />')
        );
    }

    public function testExtraAttributesAreMergedIntoTheNavElement(): void
    {
        self::assertSame(
            '<nav class="ea-breadcrumb mb-3" aria-label="Product location" id="product-breadcrumb"><ol class="ea-breadcrumb-list"></ol></nav>',
            $this->renderBreadcrumb('<twig:ea:Breadcrumb class="mb-3" aria-label="Product location" id="product-breadcrumb" />')
        );
    }

    public function testTranslatableAriaLabelIsTranslated(): void
    {
        self::assertSame(
            '<nav class="ea-breadcrumb" aria-label="Pagination"><ol class="ea-breadcrumb-list"></ol></nav>',
            $this->renderBreadcrumb('<twig:ea:Breadcrumb aria-label="{{ label }}" />', [
                'label' => new TranslatableMessage('paginator.label', [], 'EasyAdminBundle'),
            ])
        );
    }

    public function testNullAriaLabelRemovesTheDefaultLabel(): void
    {
        self::assertSame(
            '<nav class="ea-breadcrumb"><ol class="ea-breadcrumb-list"></ol></nav>',
            $this->renderBreadcrumb('<twig:ea:Breadcrumb aria-label="{{ null }}" />')
        );
    }

    public function testItemWithLink(): void
    {
        self::assertSame(
            '<li class="ea-breadcrumb-item"><a class="ea-breadcrumb-link" href="/admin/products">Products</a></li>',
            $this->renderTemplate('<twig:ea:Breadcrumb:Item href="/admin/products">Products</twig:ea:Breadcrumb:Item>')
        );
    }

    public function testLinkAttributesAreMergedIntoTheLink(): void
    {
        self::assertSame(
            '<li class="ea-breadcrumb-item" data-level="1"><a class="ea-breadcrumb-link fw-bold" href="/admin/products" target="_blank">Products</a></li>',
            $this->renderTemplate('<twig:ea:Breadcrumb:Item href="/admin/products" data-level="1" link:class="fw-bold" link:target="_blank">Products</twig:ea:Breadcrumb:Item>')
        );
    }

    public function testLinkAttributesAreIgnoredInPlainTextItems(): void
    {
        self::assertSame(
            '<li class="ea-breadcrumb-item"><span class="ea-breadcrumb-text">Catalog</span></li>',
            $this->renderTemplate('<twig:ea:Breadcrumb:Item link:target="_blank">Catalog</twig:ea:Breadcrumb:Item>')
        );
    }

    public function testItemWithoutLinkIsPlainText(): void
    {
        self::assertSame(
            '<li class="ea-breadcrumb-item"><span class="ea-breadcrumb-text">Catalog</span></li>',
            $this->renderTemplate('<twig:ea:Breadcrumb:Item>Catalog</twig:ea:Breadcrumb:Item>')
        );
    }

    public function testActiveItemIsPlainTextEvenWithLink(): void
    {
        self::assertSame(
            '<li class="ea-breadcrumb-item"><span class="ea-breadcrumb-text ea-breadcrumb-active" aria-current="page">Edit product</span></li>',
            $this->renderTemplate('<twig:ea:Breadcrumb:Item href="/admin/products/7/edit" active>Edit product</twig:ea:Breadcrumb:Item>')
        );
    }

    public function testItemWithIcon(): void
    {
        $html = preg_replace('/\s+/', ' ', $this->renderTemplate('<twig:ea:Breadcrumb:Item href="/admin" icon="internal:home">Dashboard</twig:ea:Breadcrumb:Item>'));

        self::assertStringStartsWith('<li class="ea-breadcrumb-item"><a class="ea-breadcrumb-link" href="/admin"><span class="', $html);
        self::assertMatchesRegularExpression('#<span class="[^"]*ea-breadcrumb-icon[^"]*" aria-hidden="true"> ?<svg #', $html);
        self::assertStringEndsWith('</span> Dashboard</a></li>', $html);
    }

    public function testExtraAttributesAreMergedIntoTheItemElement(): void
    {
        self::assertSame(
            '<li class="ea-breadcrumb-item d-none d-md-flex" data-level="2"><span class="ea-breadcrumb-text">Catalog</span></li>',
            $this->renderTemplate('<twig:ea:Breadcrumb:Item class="d-none d-md-flex" data-level="2">Catalog</twig:ea:Breadcrumb:Item>')
        );
    }

    public function testItemIsALinkWhenActiveIsFalse(): void
    {
        self::assertSame(
            '<li class="ea-breadcrumb-item"><a class="ea-breadcrumb-link" href="/admin/products">Products</a></li>',
            $this->renderTemplate('<twig:ea:Breadcrumb:Item href="/admin/products" active="{{ false }}">Products</twig:ea:Breadcrumb:Item>')
        );
    }

    public function testIconOnlyItemKeepsItsLabelForScreenReaders(): void
    {
        $html = preg_replace('/\s+/', ' ', $this->renderTemplate('<twig:ea:Breadcrumb:Item href="/admin" icon="internal:home"><span class="visually-hidden">Dashboard</span></twig:ea:Breadcrumb:Item>'));

        self::assertMatchesRegularExpression('#<span class="[^"]*ea-breadcrumb-icon[^"]*" aria-hidden="true">#', $html);
        self::assertStringEndsWith('</span> <span class="visually-hidden">Dashboard</span></a></li>', $html);
    }

    public function testExtraAttributesAreMergedIntoTheEllipsisElement(): void
    {
        self::assertStringStartsWith(
            '<li class="ea-breadcrumb-item ea-breadcrumb-ellipsis d-none d-md-flex" data-levels="3">',
            $this->renderTemplate('<twig:ea:Breadcrumb:Ellipsis class="d-none d-md-flex" data-levels="3" />')
        );
    }

    public function testItemLabelAndHrefAreEscaped(): void
    {
        self::assertSame(
            '<li class="ea-breadcrumb-item"><a class="ea-breadcrumb-link" href="/admin?a=1&amp;b=&quot;2&quot;">&lt;b&gt;Products&lt;/b&gt;</a></li>',
            $this->renderTemplate(
                '<twig:ea:Breadcrumb:Item href="{{ url }}">{{ label }}</twig:ea:Breadcrumb:Item>',
                ['url' => '/admin?a=1&b="2"', 'label' => '<b>Products</b>']
            )
        );
    }

    public function testEllipsisHasAnAccessibleLabel(): void
    {
        $html = preg_replace('/\s+/', ' ', $this->renderTemplate('<twig:ea:Breadcrumb:Ellipsis />'));

        self::assertStringStartsWith('<li class="ea-breadcrumb-item ea-breadcrumb-ellipsis"><span class="', $html);
        self::assertMatchesRegularExpression('#<span class="[^"]*ea-breadcrumb-ellipsis-icon[^"]*" aria-hidden="true"> ?<svg #', $html);
        self::assertStringEndsWith('<span class="visually-hidden">More levels</span></li>', $html);
    }

    public function testItemsRenderedInALoop(): void
    {
        $template = <<<'TWIG'
            <twig:ea:Breadcrumb>
                {% for level in levels %}
                    <twig:ea:Breadcrumb:Item href="{{ level.url }}" active="{{ loop.last }}">{{ level.label }}</twig:ea:Breadcrumb:Item>
                {% endfor %}
            </twig:ea:Breadcrumb>
            TWIG;

        $html = $this->renderBreadcrumb($template, ['levels' => [
            ['url' => '/admin', 'label' => 'Dashboard'],
            ['url' => '/admin/products', 'label' => 'Products'],
            ['url' => '/admin/products/7', 'label' => 'Wireless mouse'],
        ]]);

        self::assertSame(
            '<nav class="ea-breadcrumb" aria-label="Breadcrumb"><ol class="ea-breadcrumb-list">'
            .'<li class="ea-breadcrumb-item"><a class="ea-breadcrumb-link" href="/admin">Dashboard</a></li>'
            .'<li class="ea-breadcrumb-item"><a class="ea-breadcrumb-link" href="/admin/products">Products</a></li>'
            .'<li class="ea-breadcrumb-item"><span class="ea-breadcrumb-text ea-breadcrumb-active" aria-current="page">Wireless mouse</span></li>'
            .'</ol></nav>',
            preg_replace('/>\s+</', '><', $html)
        );
    }

    public function testExpanderButtonIsInertUntilJavaScriptDisplaysIt(): void
    {
        $html = preg_replace('/\s+/', ' ', $this->renderTemplate('<twig:ea:Breadcrumb />'));

        self::assertStringContainsString('</ol><template class="ea-breadcrumb-expander-template"><li class="ea-breadcrumb-item"><button type="button" class="ea-breadcrumb-expander">', $html);
        self::assertStringEndsWith('<span class="visually-hidden">More levels</span></button></li></template></nav>', $html);
    }

    public function testItemWithEmptyHrefIsNotALink(): void
    {
        self::assertSame(
            '<li class="ea-breadcrumb-item"><span class="ea-breadcrumb-text">Catalog</span></li>',
            $this->renderTemplate('<twig:ea:Breadcrumb:Item href="">Catalog</twig:ea:Breadcrumb:Item>')
        );
    }

    /**
     * Removes the template of the expander button, which is the same in all breadcrumbs.
     */
    private function renderBreadcrumb(string $template, array $context = []): string
    {
        return preg_replace('#<template .*</template>#s', '', $this->renderTemplate($template, $context));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderTemplate(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }
}
