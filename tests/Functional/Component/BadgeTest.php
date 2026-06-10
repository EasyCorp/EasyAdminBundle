<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

/**
 * Rendering tests for the <twig:ea:Badge> component.
 */
final class BadgeTest extends AbstractFieldFunctionalTestCase
{
    /**
     * @param array<string, mixed> $context
     */
    private function renderBadge(string $template, array $context = []): string
    {
        return static::getContainer()->get('twig')->createTemplate($template)->render($context);
    }

    public function testDefaultColorAndVariant(): void
    {
        self::assertSame(
            '<span class="badge badge-secondary">Hello</span>',
            $this->renderBadge('<twig:ea:Badge>Hello</twig:ea:Badge>')
        );
    }

    public function testNamedColor(): void
    {
        self::assertSame(
            '<span class="badge badge-success">OK</span>',
            $this->renderBadge('<twig:ea:Badge color="success">OK</twig:ea:Badge>')
        );
    }

    public function testUnknownColorIsRenderedAsCustomColor(): void
    {
        self::assertSame(
            '<span class="badge badge-currency">EUR</span>',
            $this->renderBadge('<twig:ea:Badge color="currency">EUR</twig:ea:Badge>')
        );
    }

    public function testEmptyColorRendersNoColorClass(): void
    {
        self::assertSame(
            '<span class="badge">x</span>',
            $this->renderBadge('<twig:ea:Badge color="">x</twig:ea:Badge>')
        );
    }

    public function testSmallSize(): void
    {
        self::assertSame(
            '<span class="badge badge-secondary badge-sm">x</span>',
            $this->renderBadge('<twig:ea:Badge size="sm">x</twig:ea:Badge>')
        );
    }

    public function testSmallSizeAsEnum(): void
    {
        self::assertSame(
            '<span class="badge badge-secondary badge-sm">x</span>',
            $this->renderBadge('<twig:ea:Badge size="{{ size }}">x</twig:ea:Badge>', ['size' => Size::Small])
        );
    }

    public function testRadiusFull(): void
    {
        self::assertSame(
            '<span class="badge badge-secondary ea-rounded-full">x</span>',
            $this->renderBadge('<twig:ea:Badge radius="full">x</twig:ea:Badge>')
        );
    }

    public function testNoRadiusClassByDefault(): void
    {
        self::assertStringNotContainsString('ea-rounded', $this->renderBadge('<twig:ea:Badge>x</twig:ea:Badge>'));
    }

    public function testExtraAttributesAreMerged(): void
    {
        self::assertSame(
            '<span class="badge badge-info" title="hello">x</span>',
            $this->renderBadge('<twig:ea:Badge color="info" title="hello">x</twig:ea:Badge>')
        );
    }

    public function testCustomClassIsMergedWithDefaults(): void
    {
        self::assertSame(
            '<span class="badge badge-info my-badge">x</span>',
            $this->renderBadge('<twig:ea:Badge color="info" class="my-badge">x</twig:ea:Badge>')
        );
    }

    public function testLeadingIconIsRenderedBeforeLabel(): void
    {
        $html = $this->renderBadge('<twig:ea:Badge color="info" icon="fa-star">Label</twig:ea:Badge>');

        self::assertStringContainsString('class="icon"', $html);
        self::assertLessThan(strpos($html, 'Label'), strpos($html, 'class="icon"'));
    }

    public function testTrailingIconIsRenderedAfterLabel(): void
    {
        $html = $this->renderBadge('<twig:ea:Badge color="info" endIcon="fa-star">Label</twig:ea:Badge>');

        self::assertStringContainsString('class="icon"', $html);
        self::assertGreaterThan(strpos($html, 'Label'), strpos($html, 'class="icon"'));
    }

    public function testVariant(): void
    {
        self::assertSame(
            '<span class="badge badge-danger badge-variant-solid">x</span>',
            $this->renderBadge('<twig:ea:Badge color="danger" variant="solid">x</twig:ea:Badge>')
        );
    }

    public function testDotVariantRendersTheDotBeforeTheLabel(): void
    {
        self::assertSame(
            '<span class="badge badge-success badge-variant-dot"><span class="badge-dot" aria-hidden="true"></span>Online</span>',
            $this->renderBadge('<twig:ea:Badge color="success" variant="dot">Online</twig:ea:Badge>')
        );
    }

    public function testDismissButtonIsRenderedAfterTheLabel(): void
    {
        $html = $this->renderBadge('<twig:ea:Badge dismissible endIcon="fa-star">Label</twig:ea:Badge>');

        self::assertStringContainsString('<button type="button" class="badge-dismiss" aria-label="Remove the item">', $html);
        self::assertGreaterThan(strpos($html, 'class="icon"'), strpos($html, 'class="badge-dismiss"'));
    }

    public function testNoDismissButtonByDefault(): void
    {
        self::assertStringNotContainsString('badge-dismiss', $this->renderBadge('<twig:ea:Badge>x</twig:ea:Badge>'));
    }

    public function testHrefRendersTheBadgeAsALink(): void
    {
        self::assertSame(
            '<a class="badge badge-info" href="/admin/products?status=draft">Draft</a>',
            $this->renderBadge('<twig:ea:Badge color="info" href="/admin/products?status=draft">Draft</twig:ea:Badge>')
        );
    }

    public function testEmptyHrefRendersASpan(): void
    {
        self::assertSame(
            '<span class="badge badge-secondary">Draft</span>',
            $this->renderBadge('<twig:ea:Badge href="">Draft</twig:ea:Badge>')
        );
    }

    public function testHrefIsEscaped(): void
    {
        $html = $this->renderBadge('<twig:ea:Badge href="{{ url }}">Tag</twig:ea:Badge>', ['url' => '/tags?q="><script>alert(1)</script>']);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('href="/tags?q=&quot;&gt;&lt;script&gt;', $html);
    }

    public function testLinkBadgeMergesExtraAttributes(): void
    {
        self::assertSame(
            '<a class="badge badge-secondary product-tag" href="/tags/symfony" title="See all the products tagged Symfony">Symfony</a>',
            $this->renderBadge('<twig:ea:Badge href="/tags/symfony" class="product-tag" title="See all the products tagged Symfony">Symfony</twig:ea:Badge>')
        );
    }

    public function testDismissibleLinkBadgeOnlyWrapsTheLabelInTheLink(): void
    {
        $html = $this->renderBadge('<twig:ea:Badge href="/tags/symfony" dismissible icon="fa-tag" endIcon="fa-star">Symfony</twig:ea:Badge>');

        self::assertStringStartsWith('<span class="badge badge-secondary"><a class="badge-link" href="/tags/symfony">', $html);
        self::assertStringEndsWith('</span>', $html);
        self::assertMatchesRegularExpression('#<a class="badge-link" href="/tags/symfony"><span\s+class="icon" aria-hidden="true">.*Symfony<span\s+class="icon" aria-hidden="true">.*</a><button type="button" class="badge-dismiss"#s', $html);
    }

    public function testDismissibleLinkBadgeIncludesTheDotInTheLink(): void
    {
        self::assertStringStartsWith(
            '<span class="badge badge-success badge-variant-dot"><a class="badge-link" href="/users?online=1"><span class="badge-dot" aria-hidden="true"></span>Online</a><button',
            $this->renderBadge('<twig:ea:Badge color="success" variant="dot" href="/users?online=1" dismissible>Online</twig:ea:Badge>')
        );
    }

    public function testDismissibleLinkBadgeMovesLinkAttributesToTheLabelLink(): void
    {
        self::assertStringStartsWith(
            '<span class="badge badge-secondary product-tag" data-tag-id="7"><a class="badge-link" href="/tags/symfony" target="_blank" rel="noopener">Symfony</a><button',
            $this->renderBadge('<twig:ea:Badge href="/tags/symfony" target="_blank" rel="noopener" class="product-tag" data-tag-id="7" dismissible>Symfony</twig:ea:Badge>')
        );
    }

    public function testDismissibleLinkBadgeMovesAccessibilityAttributesToTheLabelLink(): void
    {
        self::assertStringStartsWith(
            '<span class="badge badge-secondary"><a class="badge-link" href="/orders" aria-label="Open orders" aria-current="page" tabindex="-1"><span',
            $this->renderBadge('<twig:ea:Badge href="/orders" aria-label="Open orders" aria-current="page" tabindex="-1" icon="internal:folder-open" dismissible></twig:ea:Badge>')
        );
    }

    public function testLinkBadgeKeepsAccessibilityAttributesInTheRootLink(): void
    {
        self::assertSame(
            '<a class="badge badge-secondary" href="/orders" aria-label="Open orders" aria-current="page" tabindex="-1">Orders</a>',
            $this->renderBadge('<twig:ea:Badge href="/orders" aria-label="Open orders" aria-current="page" tabindex="-1">Orders</twig:ea:Badge>')
        );
    }

    public function testLinkAttributesStayInTheRootWhenItIsNotALink(): void
    {
        self::assertSame(
            '<span class="badge badge-secondary" target="_blank">Symfony</span>',
            $this->renderBadge('<twig:ea:Badge target="_blank">Symfony</twig:ea:Badge>')
        );
    }

    public function testNoLinkByDefault(): void
    {
        $html = $this->renderBadge('<twig:ea:Badge dismissible>x</twig:ea:Badge>');

        self::assertStringNotContainsString('<a', $html);
        self::assertStringNotContainsString('href', $html);
    }

    public function testLargeSize(): void
    {
        self::assertSame(
            '<span class="badge badge-secondary badge-lg">x</span>',
            $this->renderBadge('<twig:ea:Badge size="lg">x</twig:ea:Badge>')
        );
    }

    public function testStyleAttributeIsRenderedAsHtmlAttribute(): void
    {
        self::assertSame(
            '<span class="badge" style="background: red">x</span>',
            $this->renderBadge('<twig:ea:Badge color="" style="background: red">x</twig:ea:Badge>')
        );
    }

    #[IgnoreDeprecations]
    public function testColorInVariantStillWorks(): void
    {
        self::assertSame(
            '<span class="badge badge-success">OK</span>',
            $this->renderBadge('<twig:ea:Badge variant="success">OK</twig:ea:Badge>')
        );
    }

    public function testLink(): void
    {
        self::assertSame(
            '<a class="badge badge-secondary" href="https://example.com">x</a>',
            $this->renderBadge('<twig:ea:Badge href="https://example.com">x</twig:ea:Badge>')
        );
    }
}
