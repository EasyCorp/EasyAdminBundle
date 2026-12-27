<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Rendering tests for the <twig:ea:Alert> component.
 */
final class AlertTest extends AbstractFieldFunctionalTestCase
{
    /**
     * @param array<string, bool|string> $context
     */
    private function renderAlert(string $template, array $context = []): string
    {
        return static::getContainer()->get('twig')->createTemplate($template)->render($context);
    }

    public function testDefaults(): void
    {
        $html = $this->renderAlert('<twig:ea:Alert>Your changes were saved.</twig:ea:Alert>');

        self::assertAlertAttributes(['class' => 'alert alert-info', 'role' => 'status'], $html);
        self::assertStringContainsString('Your changes were saved.', $html);
        self::assertStringNotContainsString('btn-close', $html);
    }

    #[DataProvider('provideRoles')]
    public function testRoleDependsOnTheVariant(string $variant, string $expectedRole): void
    {
        $html = $this->renderAlert(sprintf('<twig:ea:Alert variant="%s">Message</twig:ea:Alert>', $variant));

        self::assertStringContainsString(sprintf('role="%s"', $expectedRole), $html);
    }

    public static function provideRoles(): iterable
    {
        yield 'danger' => ['danger', 'alert'];
        yield 'error' => ['error', 'alert'];
        yield 'warning' => ['warning', 'alert'];
        yield 'info' => ['info', 'status'];
        yield 'notice' => ['notice', 'status'];
        yield 'success' => ['success', 'status'];
        yield 'custom variant' => ['attr_conf_activated', 'status'];
    }

    public function testRoleAttributeOverridesTheDefaultRole(): void
    {
        $html = $this->renderAlert('<twig:ea:Alert variant="info" role="alert">Message</twig:ea:Alert>');

        self::assertStringContainsString('role="alert"', $html);
        self::assertStringNotContainsString('role="status"', $html);
    }

    public function testDismissible(): void
    {
        $html = $this->renderAlert('<twig:ea:Alert variant="success" dismissible>Message</twig:ea:Alert>');

        self::assertAlertAttributes(['class' => 'alert alert-success alert-dismissible', 'role' => 'status'], $html);
        self::assertStringContainsString('data-bs-dismiss="alert"', $html);
        self::assertStringContainsString('aria-label="Close"', $html);
    }

    public function testDismissibleCanBeDisabledWithAnExpression(): void
    {
        $html = $this->renderAlert('<twig:ea:Alert variant="success" dismissible="{{ can_dismiss }}">Message</twig:ea:Alert>', ['can_dismiss' => false]);

        self::assertAlertAttributes(['class' => 'alert alert-success', 'role' => 'status'], $html);
        self::assertStringNotContainsString('btn-close', $html);
    }

    public function testComponentFunctionAcceptsDismissibleAndRole(): void
    {
        $html = $this->renderAlert("{{ component('ea:Alert', {variant: 'success', dismissible: true, role: 'alert'}) }}");

        self::assertAlertAttributes(['class' => 'alert alert-success alert-dismissible', 'role' => 'alert'], $html);
        self::assertStringContainsString('data-bs-dismiss="alert"', $html);
    }

    public function testCloseButtonLabelIsTranslated(): void
    {
        $translator = static::getContainer()->get('translator');
        $previousLocale = $translator->getLocale();
        $translator->setLocale('es');

        try {
            $html = $this->renderAlert('<twig:ea:Alert dismissible>Message</twig:ea:Alert>');
        } finally {
            $translator->setLocale($previousLocale);
        }

        self::assertStringContainsString('aria-label="Cerrar"', $html);
    }

    #[IgnoreDeprecations]
    public function testWithDismissButtonStillWorks(): void
    {
        $html = $this->renderAlert('<twig:ea:Alert variant="success" withDismissButton>Message</twig:ea:Alert>');

        self::assertAlertAttributes(['class' => 'alert alert-success alert-dismissible', 'role' => 'status'], $html);
        self::assertStringContainsString('data-bs-dismiss="alert"', $html);
        self::assertStringNotContainsString('withDismissButton', $html);
    }

    #[IgnoreDeprecations]
    public function testExplicitDismissibleWinsOverWithDismissButton(): void
    {
        $html = $this->renderAlert('<twig:ea:Alert variant="success" withDismissButton dismissible="{{ false }}">Message</twig:ea:Alert>');

        self::assertAlertAttributes(['class' => 'alert alert-success', 'role' => 'status'], $html);
        self::assertStringNotContainsString('btn-close', $html);
    }

    #[IgnoreDeprecations]
    public function testBothPropsResolveToTheSameValue(): void
    {
        $factory = static::getContainer()->get('ux.twig_component.component_factory');

        $legacy = $factory->create('ea:Alert', ['withDismissButton' => true])->getComponent();
        self::assertTrue($legacy->dismissible);
        self::assertTrue($legacy->withDismissButton);

        $modern = $factory->create('ea:Alert', ['dismissible' => true])->getComponent();
        self::assertTrue($modern->dismissible);
        self::assertTrue($modern->withDismissButton);
    }

    public function testTitleIconAndActions(): void
    {
        $html = $this->renderAlert(<<<'TWIG'
            <twig:ea:Alert variant="warning" title="Disk space low" icon="internal:circle-exclamation">
                The server is running out of disk space.
                <twig:block name="actions"><a href="/settings">Settings</a></twig:block>
            </twig:ea:Alert>
            TWIG);

        self::assertStringContainsString('class="icon alert-icon"', $html);
        self::assertStringContainsString('<div class="alert-title">Disk space low</div>', $html);
        self::assertStringContainsString('<div class="alert-actions"><a href="/settings">Settings</a></div>', $html);
    }

    public function testZeroStringTitleIsRendered(): void
    {
        self::assertStringContainsString('<div class="alert-title">0</div>', $this->renderAlert('<twig:ea:Alert title="0">Message</twig:ea:Alert>'));
    }

    public function testEmptyTitleIsNotRendered(): void
    {
        self::assertStringNotContainsString('alert-title', $this->renderAlert('<twig:ea:Alert title="">Message</twig:ea:Alert>'));
    }

    public function testExtraAttributesAreMerged(): void
    {
        $html = $this->renderAlert('<twig:ea:Alert class="my-alert" id="stock-alert" data-product="24">Message</twig:ea:Alert>');

        self::assertAlertAttributes(['class' => 'alert alert-info my-alert', 'role' => 'status', 'id' => 'stock-alert', 'data-product' => '24'], $html);
    }

    public function testTitleIsEscaped(): void
    {
        $html = $this->renderAlert('<twig:ea:Alert title="{{ title }}">Message</twig:ea:Alert>', ['title' => '<script>alert(1)</script>']);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('<div class="alert-title">&lt;script&gt;alert(1)&lt;/script&gt;</div>', $html);
    }

    #[DataProvider('provideBlocks')]
    public function testBlocksAreRenderedOnce(string $template, string $expectedHtml): void
    {
        $words = (static function (): iterable {
            yield 'Disk';
            yield 'space';
        })();

        self::assertStringContainsString($expectedHtml, $this->renderAlert($template, ['words' => $words]));
    }

    public static function provideBlocks(): iterable
    {
        $loop = '{% for word in words %}<b>{{ word }}</b>{% endfor %}';

        yield 'title' => [
            sprintf('<twig:ea:Alert><twig:block name="title">%s</twig:block>Message</twig:ea:Alert>', $loop),
            '<div class="alert-title"><b>Disk</b><b>space</b></div>',
        ];
        yield 'actions' => [
            sprintf('<twig:ea:Alert>Message<twig:block name="actions">%s</twig:block></twig:ea:Alert>', $loop),
            '<div class="alert-actions"><b>Disk</b><b>space</b></div>',
        ];
        yield 'content' => [
            sprintf('<twig:ea:Alert>%s</twig:ea:Alert>', $loop),
            '<b>Disk</b><b>space</b>',
        ];
        yield 'content with title' => [
            sprintf('<twig:ea:Alert title="Warning">%s</twig:ea:Alert>', $loop),
            '<div class="alert-description"><b>Disk</b><b>space</b></div>',
        ];
    }

    public function testBlocksCanUseTheVariablesOfTheCaller(): void
    {
        $html = $this->renderAlert(
            '<twig:ea:Alert>{{ title_html }}, {{ actions_html }}<twig:block name="title">Title</twig:block><twig:block name="actions">{{ title_html }}</twig:block></twig:ea:Alert>',
            ['title_html' => 'Text 1', 'actions_html' => 'Text 2']
        );

        self::assertStringContainsString('<div class="alert-description">Text 1, Text 2</div>', $html);
        self::assertStringContainsString('<div class="alert-actions">Text 1</div>', $html);
    }

    public function testBlocksWithOnlyWhiteSpaceAreNotRendered(): void
    {
        $html = $this->renderAlert(<<<'TWIG'
            <twig:ea:Alert title="Disk space low">
                <twig:block name="title">
                    {% if false %}Title{% endif %}
                </twig:block>
                Message
                <twig:block name="actions">
                    {% if false %}Action{% endif %}
                </twig:block>
            </twig:ea:Alert>
            TWIG);

        self::assertStringContainsString('<div class="alert-title">Disk space low</div>', $html);
        self::assertStringNotContainsString('alert-actions', $html);
    }

    /**
     * @param array<string, string> $expectedAttributes
     */
    private static function assertAlertAttributes(array $expectedAttributes, string $html): void
    {
        $alert = (new Crawler($html))->filter('div.alert');

        self::assertCount(1, $alert);
        foreach ($expectedAttributes as $name => $expectedValue) {
            self::assertSame($expectedValue, $alert->attr($name), sprintf('Unexpected value of the "%s" attribute.', $name));
        }
    }
}
