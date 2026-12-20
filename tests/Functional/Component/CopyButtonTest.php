<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Rendering tests for the <twig:ea:CopyButton> component.
 */
final class CopyButtonTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultCopyButtonIsAnIconOnlyButton(): void
    {
        $button = $this->renderCopyButton('<twig:ea:CopyButton value="ORD-2024-00731" />');

        $this->assertSame('button', $button->nodeName());
        $this->assertSame('button', $button->attr('type'));
        $this->assertSame('btn btn-secondary btn-outline ea-copy-button ea-copy-button-icon-only', $button->attr('class'));
        $this->assertSame('ORD-2024-00731', $button->attr('data-ea-copy-value'));
        $this->assertNull($button->attr('data-ea-copy-target'));
        $this->assertSame('Copy', $button->attr('aria-label'));
        $this->assertSame('Copied', $button->attr('data-ea-copy-copied-label'));
        $this->assertSame('Couldn\'t copy', $button->attr('data-ea-copy-failed-label'));
        $this->assertCount(0, $button->filter('.ea-copy-button-label'));
    }

    public function testIcons(): void
    {
        $button = $this->renderCopyButton('<twig:ea:CopyButton value="ORD-2024-00731" />');

        $copyIcon = $button->filter('.btn-label > .ea-copy-button-icon');
        $this->assertCount(1, $copyIcon);
        $this->assertSame('true', $copyIcon->attr('aria-hidden'));
        $this->assertStringContainsString('<svg', $copyIcon->html());

        $copiedIcon = $button->filter('.btn-label > .ea-copy-button-copied-icon');
        $this->assertCount(1, $copiedIcon);
        $this->assertSame('true', $copiedIcon->attr('aria-hidden'));

        $failedIcon = $button->filter('.btn-label > .ea-copy-button-failed-icon');
        $this->assertCount(1, $failedIcon);
        $this->assertSame('true', $failedIcon->attr('aria-hidden'));
    }

    public function testCopiedMessageIsNotPartOfTheButtonName(): void
    {
        // the script announces the message from a live region outside the button; inside it,
        // the message would be added to the accessible name of buttons with a visible label
        $button = $this->renderCopyButton('<twig:ea:CopyButton value="https://example.com/invoices/42">Copy link</twig:ea:CopyButton>');

        $this->assertCount(0, $button->filter('[aria-live], [role="status"]'));
        $this->assertSame('Copy link', $button->text());
    }

    public function testCustomIcon(): void
    {
        $button = $this->renderCopyButton('<twig:ea:CopyButton value="ORD-2024-00731" icon="internal:code" />');

        $this->assertStringContainsString('M392.8 1.2c', $button->filter('.ea-copy-button-icon')->html());
    }

    public function testVisibleLabel(): void
    {
        $button = $this->renderCopyButton('<twig:ea:CopyButton value="https://example.com/invoices/42">Copy link</twig:ea:CopyButton>');

        $this->assertSame('btn btn-secondary btn-outline ea-copy-button', $button->attr('class'));
        $this->assertSame('Copy link', $button->filter('.ea-copy-button-label')->text());
        // the visible label is the accessible name, so there's no aria-label
        $this->assertNull($button->attr('aria-label'));
    }

    public function testCustomLabels(): void
    {
        $button = $this->renderCopyButton('<twig:ea:CopyButton value="sk_live_123" aria-label="Copy API key" copiedLabel="API key copied" failedLabel="API key not copied" />');

        $this->assertSame('Copy API key', $button->attr('aria-label'));
        $this->assertSame('API key copied', $button->attr('data-ea-copy-copied-label'));
        $this->assertSame('API key not copied', $button->attr('data-ea-copy-failed-label'));
    }

    public function testLabelsAcceptTranslatableMessages(): void
    {
        $button = $this->renderCopyButton('<twig:ea:CopyButton value="sk_live_123" copiedLabel="{{ t(\'action.copied\', {}, \'EasyAdminBundle\') }}" failedLabel="{{ t(\'action.copy_failed\', {}, \'EasyAdminBundle\') }}" />');

        $this->assertSame('Copied', $button->attr('data-ea-copy-copied-label'));
        $this->assertSame('Couldn\'t copy', $button->attr('data-ea-copy-failed-label'));
    }

    public function testTarget(): void
    {
        $button = $this->renderCopyButton('<twig:ea:CopyButton target="#api-key" />');

        $this->assertSame('#api-key', $button->attr('data-ea-copy-target'));
        $this->assertNull($button->attr('data-ea-copy-value'));
    }

    public function testValueWinsOverTarget(): void
    {
        $button = $this->renderCopyButton('<twig:ea:CopyButton value="sk_live_123" target="#api-key" />');

        $this->assertSame('sk_live_123', $button->attr('data-ea-copy-value'));
        $this->assertNull($button->attr('data-ea-copy-target'));
    }

    #[TestWith(['value="{{ 0 }}"', '0'])]
    #[TestWith(['value="{{ 42 }}"', '42'])]
    #[TestWith(['value="0"', '0'])]
    #[TestWith(['value=""', ''])]
    #[TestWith(['value="{{ null }}"', ''])]
    #[TestWith(['', ''])]
    public function testFalsyAndNonStringValuesAreKept(string $valueAttribute, string $expectedValue): void
    {
        $button = $this->renderCopyButton(sprintf('<twig:ea:CopyButton %s />', $valueAttribute));

        $this->assertSame($expectedValue, $button->attr('data-ea-copy-value'));
    }

    public function testButtonPropsAreForwarded(): void
    {
        $button = $this->renderCopyButton('<twig:ea:CopyButton value="sk_live_123" color="primary" variant="ghost" size="sm" />');

        $this->assertSame('btn btn-primary btn-ghost btn-sm ea-copy-button ea-copy-button-icon-only', $button->attr('class'));
    }

    public function testExtraAttributesAreMergedIntoTheButton(): void
    {
        $button = $this->renderCopyButton('<twig:ea:CopyButton value="sk_live_123" class="ms-2" id="copy-api-key" aria-label="Copy the key" disabled />');

        $this->assertSame('btn btn-secondary btn-outline ea-copy-button ea-copy-button-icon-only ms-2', $button->attr('class'));
        $this->assertSame('copy-api-key', $button->attr('id'));
        $this->assertSame('Copy the key', $button->attr('aria-label'));
        $this->assertNotNull($button->attr('disabled'));
    }

    public function testTypeCanBeChanged(): void
    {
        $button = $this->renderCopyButton('<twig:ea:CopyButton value="sk_live_123" type="submit" />');

        $this->assertSame('submit', $button->attr('type'));
    }

    public function testTextPropsAreEscaped(): void
    {
        $html = $this->renderCopyButtonHtml('<twig:ea:CopyButton value=\'<iframe src="x"></iframe>\' aria-label="<b>Copy</b>" copiedLabel="<i>Done</i>" failedLabel="<u>Failed</u>" />');

        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('<i>', $html);
        $this->assertStringNotContainsString('<u>', $html);

        $button = (new Crawler($html))->filter('button');
        $this->assertSame('<iframe src="x"></iframe>', $button->attr('data-ea-copy-value'));
        $this->assertSame('<b>Copy</b>', $button->attr('aria-label'));
        $this->assertSame('<i>Done</i>', $button->attr('data-ea-copy-copied-label'));
        $this->assertSame('<u>Failed</u>', $button->attr('data-ea-copy-failed-label'));
    }

    private function renderCopyButton(string $template): Crawler
    {
        return (new Crawler($this->renderCopyButtonHtml($template)))->filter('button');
    }

    private function renderCopyButtonHtml(string $template): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render());
    }
}
