<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Rendering tests for the <twig:ea:Kbd> and <twig:ea:Kbd:Group> components.
 */
final class KbdTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultKbd(): void
    {
        self::assertSame(
            '<kbd class="ea-kbd">Enter</kbd>',
            $this->render('<twig:ea:Kbd>Enter</twig:ea:Kbd>')
        );
    }

    public function testSmallKbd(): void
    {
        self::assertSame(
            '<kbd class="ea-kbd ea-kbd-sm">Tab</kbd>',
            $this->render('<twig:ea:Kbd size="sm">Tab</twig:ea:Kbd>')
        );
    }

    public function testSizeAcceptsTheSizeEnum(): void
    {
        self::assertSame(
            '<kbd class="ea-kbd ea-kbd-sm">Tab</kbd>',
            $this->render('<twig:ea:Kbd size="{{ enum(\'EasyCorp\\\\Bundle\\\\EasyAdminBundle\\\\Twig\\\\Component\\\\Option\\\\Size\').Small }}">Tab</twig:ea:Kbd>')
        );
    }

    public function testMediumAndUnsupportedSizesRenderNoSizeClass(): void
    {
        self::assertSame('<kbd class="ea-kbd">Tab</kbd>', $this->render('<twig:ea:Kbd size="md">Tab</twig:ea:Kbd>'));
        self::assertSame('<kbd class="ea-kbd">Tab</kbd>', $this->render('<twig:ea:Kbd size="lg">Tab</twig:ea:Kbd>'));
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        self::assertSame(
            '<kbd class="ea-kbd ms-2" title="Command">⌘</kbd>',
            $this->render('<twig:ea:Kbd class="ms-2" title="Command">⌘</twig:ea:Kbd>')
        );
    }

    public function testContentIsEscaped(): void
    {
        self::assertSame(
            '<kbd class="ea-kbd">&lt;script&gt;</kbd>',
            $this->render('<twig:ea:Kbd>{{ key }}</twig:ea:Kbd>', ['key' => '<script>'])
        );
    }

    public function testKeysDoNotAddWhitespaceAroundThemInsideText(): void
    {
        self::assertSame(
            'Press <kbd class="ea-kbd">Enter</kbd>, then <kbd class="ea-kbd-group"><kbd class="ea-kbd">Ctrl</kbd>+<kbd class="ea-kbd">S</kbd></kbd>.',
            static::getContainer()->get('twig')->createTemplate('Press <twig:ea:Kbd>Enter</twig:ea:Kbd>, then <twig:ea:Kbd:Group><twig:ea:Kbd>Ctrl</twig:ea:Kbd>+<twig:ea:Kbd>S</twig:ea:Kbd></twig:ea:Kbd:Group>.')->render()
        );
    }

    public function testGroupNestsTheKbdElementsOfTheKeys(): void
    {
        self::assertSame(
            '<kbd class="ea-kbd-group"><kbd class="ea-kbd">Ctrl</kbd> + <kbd class="ea-kbd">K</kbd></kbd>',
            $this->render('<twig:ea:Kbd:Group><twig:ea:Kbd>Ctrl</twig:ea:Kbd> + <twig:ea:Kbd>K</twig:ea:Kbd></twig:ea:Kbd:Group>')
        );
    }

    public function testGroupMergesExtraAttributes(): void
    {
        self::assertSame(
            '<kbd class="ea-kbd-group text-secondary" data-shortcut="search"><kbd class="ea-kbd">Ctrl</kbd><kbd class="ea-kbd">K</kbd></kbd>',
            $this->render('<twig:ea:Kbd:Group class="text-secondary" data-shortcut="search"><twig:ea:Kbd>Ctrl</twig:ea:Kbd><twig:ea:Kbd>K</twig:ea:Kbd></twig:ea:Kbd:Group>')
        );
    }

    public function testGroupRendersKeysCreatedInALoop(): void
    {
        self::assertSame(
            '<kbd class="ea-kbd-group"><kbd class="ea-kbd">Ctrl</kbd><kbd class="ea-kbd">&lt;b&gt;</kbd></kbd>',
            $this->render('<twig:ea:Kbd:Group>{% for key in keys %}<twig:ea:Kbd>{{ key }}</twig:ea:Kbd>{% endfor %}</twig:ea:Kbd:Group>', ['keys' => ['Ctrl', '<b>']])
        );
    }

    public function testNullAndUnknownSizesRenderNoSizeClass(): void
    {
        self::assertSame('<kbd class="ea-kbd">Tab</kbd>', $this->render('<twig:ea:Kbd size="{{ null }}">Tab</twig:ea:Kbd>'));
        self::assertSame('<kbd class="ea-kbd">Tab</kbd>', $this->render('<twig:ea:Kbd size="SM">Tab</twig:ea:Kbd>'));
        self::assertSame(
            '<kbd class="ea-kbd">Tab</kbd>',
            $this->render('<twig:ea:Kbd size="{{ enum(\'EasyCorp\\\\Bundle\\\\EasyAdminBundle\\\\Twig\\\\Component\\\\Option\\\\Size\').Large }}">Tab</twig:ea:Kbd>')
        );
    }

    public function testEmptyKbdRendersAnEmptyElement(): void
    {
        self::assertSame('<kbd class="ea-kbd"></kbd>', $this->render('<twig:ea:Kbd />'));
    }

    public function testAttributeValuesAreEscaped(): void
    {
        self::assertSame(
            '<kbd class="ea-kbd &quot;&gt;&lt;script&gt;" title="&quot;&gt;&lt;script&gt;">⌘</kbd>',
            $this->render('<twig:ea:Kbd class="{{ value }}" title="{{ value }}">⌘</twig:ea:Kbd>', ['value' => '"><script>'])
        );
    }

    public function testKbdCanContainAnIcon(): void
    {
        $crawler = new Crawler($this->render('<twig:ea:Kbd><twig:ea:Icon name="fa fa-arrow-up" /> Up</twig:ea:Kbd>'));

        self::assertCount(1, $crawler->filter('kbd.ea-kbd > span.icon > i.fa-arrow-up'));
        self::assertSame('Up', trim($crawler->filter('kbd.ea-kbd')->text()));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }
}
