<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Orientation;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Rendering tests for the <twig:ea:Steps> and <twig:ea:Steps:Item> components.
 */
final class StepsTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultStepsAreHorizontalAndMedium(): void
    {
        self::assertSame(
            '<ol class="ea-steps"><li class="ea-steps-item ea-steps-item-upcoming"><div class="ea-steps-item-body"><span class="ea-steps-item-indicator" aria-hidden="true"></span><div class="ea-steps-item-content"><span class="ea-steps-item-label">Payment</span> <span class="visually-hidden">Upcoming</span></div></div></li></ol>',
            $this->render('<twig:ea:Steps><twig:ea:Steps:Item label="Payment" /></twig:ea:Steps>')
        );
    }

    public function testVerticalSteps(): void
    {
        self::assertSame(
            '<ol class="ea-steps ea-steps-vertical"></ol>',
            $this->render('<twig:ea:Steps orientation="vertical"></twig:ea:Steps>')
        );
    }

    #[TestWith([Orientation::Horizontal, '<ol class="ea-steps"></ol>'])]
    #[TestWith([Orientation::Vertical, '<ol class="ea-steps ea-steps-vertical"></ol>'])]
    public function testOrientationAsEnum(Orientation $orientation, string $expectedHtml): void
    {
        self::assertSame(
            $expectedHtml,
            $this->render('<twig:ea:Steps orientation="{{ orientation }}"></twig:ea:Steps>', ['orientation' => $orientation])
        );
    }

    #[TestWith(['sm', '<ol class="ea-steps ea-steps-sm"></ol>'])]
    #[TestWith(['md', '<ol class="ea-steps"></ol>'])]
    #[TestWith(['lg', '<ol class="ea-steps ea-steps-lg"></ol>'])]
    #[TestWith(['xl', '<ol class="ea-steps"></ol>'])]
    public function testSize(string $size, string $expectedHtml): void
    {
        self::assertSame($expectedHtml, $this->render(sprintf('<twig:ea:Steps size="%s"></twig:ea:Steps>', $size)));
    }

    public function testSizeAsEnum(): void
    {
        self::assertSame(
            '<ol class="ea-steps ea-steps-lg"></ol>',
            $this->render('<twig:ea:Steps size="{{ size }}"></twig:ea:Steps>', ['size' => Size::Large])
        );
    }

    public function testExtraAttributesAreMergedIntoTheRootElements(): void
    {
        $crawler = $this->crawl('<twig:ea:Steps class="my-3" id="checkout-steps"><twig:ea:Steps:Item label="Cart" class="fw-bold" data-step="cart" /></twig:ea:Steps>');

        self::assertSame('ea-steps my-3', $crawler->filter('ol')->attr('class'));
        self::assertSame('checkout-steps', $crawler->filter('ol')->attr('id'));
        self::assertSame('ea-steps-item ea-steps-item-upcoming fw-bold', $crawler->filter('li')->attr('class'));
        self::assertSame('cart', $crawler->filter('li')->attr('data-step'));
    }

    public function testCurrentStep(): void
    {
        $crawler = $this->crawl('<twig:ea:Steps:Item label="Shipping" status="current" />');

        self::assertSame('ea-steps-item ea-steps-item-current', $crawler->filter('li')->attr('class'));
        self::assertSame('step', $crawler->filter('li')->attr('aria-current'));
        self::assertSame('Current step', $crawler->filter('.visually-hidden')->text());
        self::assertCount(0, $crawler->filter('.ea-steps-item-indicator *'));
    }

    public function testCompleteStepDisplaysACheck(): void
    {
        $crawler = $this->crawl('<twig:ea:Steps:Item label="Cart" status="complete" />');

        self::assertSame('ea-steps-item ea-steps-item-complete', $crawler->filter('li')->attr('class'));
        self::assertNull($crawler->filter('li')->attr('aria-current'));
        self::assertSame('Completed', $crawler->filter('.visually-hidden')->text());
        self::assertCount(1, $crawler->filter('.ea-steps-item-indicator[aria-hidden="true"] > .icon svg'));
    }

    public function testUnknownStatusIsRenderedAsUpcoming(): void
    {
        $crawler = $this->crawl('<twig:ea:Steps:Item label="Payment" status="skipped" />');

        self::assertSame('ea-steps-item ea-steps-item-upcoming', $crawler->filter('li')->attr('class'));
        self::assertSame('Upcoming', $crawler->filter('.visually-hidden')->text());
    }

    #[TestWith(['upcoming'])]
    #[TestWith(['current'])]
    #[TestWith(['complete'])]
    public function testIconReplacesTheNumberAndTheCheck(string $status): void
    {
        $crawler = $this->crawl(sprintf('<twig:ea:Steps:Item label="Profile" status="%s" icon="internal:user" />', $status));

        self::assertCount(1, $crawler->filter('.ea-steps-item-indicator > .icon'));
        self::assertStringNotContainsString(
            $this->crawl('<twig:ea:Icon name="internal:check" />')->filter('svg')->outerHtml(),
            $crawler->filter('.ea-steps-item-indicator')->html()
        );
    }

    public function testDescription(): void
    {
        self::assertSame(
            '<li class="ea-steps-item ea-steps-item-upcoming"><div class="ea-steps-item-body"><span class="ea-steps-item-indicator" aria-hidden="true"></span><div class="ea-steps-item-content"><span class="ea-steps-item-label">Company</span> <span class="visually-hidden">Upcoming</span><div class="ea-steps-item-description">Billing details</div></div></div></li>',
            $this->render('<twig:ea:Steps:Item label="Company" description="Billing details" />')
        );
    }

    public function testContentBlockReplacesTheDescription(): void
    {
        $crawler = $this->crawl('<twig:ea:Steps:Item label="Shipped" description="Ignored"><a href="/tracking">Track the package</a></twig:ea:Steps:Item>');

        self::assertSame('<a href="/tracking">Track the package</a>', $crawler->filter('.ea-steps-item-description')->html());
    }

    public function testContentBlockIsRenderedOnlyOnce(): void
    {
        $messages = new \ArrayIterator(['First message', 'Second message']);

        $html = $this->render(
            '<twig:ea:Steps:Item label="Shipped">{{ messages.current }}{% do messages.next %}</twig:ea:Steps:Item>',
            ['messages' => $messages]
        );

        self::assertStringContainsString('<div class="ea-steps-item-description">First message</div>', $html);
        self::assertSame('Second message', $messages->current());
    }

    public function testWhitespaceOnlyContentKeepsTheDescription(): void
    {
        $crawler = $this->crawl("<twig:ea:Steps:Item label=\"Company\" description=\"Billing details\">\n    </twig:ea:Steps:Item>");

        self::assertSame('Billing details', $crawler->filter('.ea-steps-item-description')->html());
    }

    public function testStepWithLink(): void
    {
        self::assertSame(
            '<li class="ea-steps-item ea-steps-item-upcoming"><a class="ea-steps-item-body" href="/products/new?step=2"><span class="ea-steps-item-indicator" aria-hidden="true"></span><div class="ea-steps-item-content"><span class="ea-steps-item-label">Images</span> <span class="visually-hidden">Upcoming</span></div></a></li>',
            $this->render('<twig:ea:Steps:Item label="Images" href="/products/new?step=2" />')
        );
    }

    public function testCurrentStepWithLinkAddsAriaCurrentToTheLink(): void
    {
        $crawler = $this->crawl('<twig:ea:Steps:Item label="Pricing" status="current" href="/products/new?step=3" />');

        self::assertNull($crawler->filter('li')->attr('aria-current'));
        self::assertSame('step', $crawler->filter('a.ea-steps-item-body')->attr('aria-current'));
    }

    public function testTextPropsAreEscaped(): void
    {
        $html = $this->render('<twig:ea:Steps:Item label="{{ label }}" description="{{ description }}" href="{{ href }}" />', [
            'label' => '<b>Cart</b>',
            'description' => '<i>Items</i>',
            'href' => '/cart?a=1&b="2"',
        ]);

        self::assertStringContainsString('<span class="ea-steps-item-label">&lt;b&gt;Cart&lt;/b&gt;</span>', $html);
        self::assertStringContainsString('<div class="ea-steps-item-description">&lt;i&gt;Items&lt;/i&gt;</div>', $html);
        self::assertStringContainsString('href="/cart?a=1&amp;b=&quot;2&quot;"', $html);
    }

    public function testTextPropsAcceptTranslatableMessages(): void
    {
        $crawler = new Crawler($this->render('<twig:ea:Steps:Item label="{{ label }}" description="{{ description }}" />', [
            'label' => new TranslatableMessage('action.edit', [], 'EasyAdminBundle'),
            'description' => new TranslatableMessage('action.new', ['%entity_label_singular%' => 'Product'], 'EasyAdminBundle'),
        ]));

        self::assertSame('Edit', $crawler->filter('.ea-steps-item-label')->text());
        self::assertSame('Add Product', $crawler->filter('.ea-steps-item-description')->text());
    }

    public function testStatusOfNestedStepsIsIndependent(): void
    {
        $crawler = $this->crawl('<twig:ea:Steps><twig:ea:Steps:Item label="Shipped" status="current"><twig:ea:Steps size="sm"><twig:ea:Steps:Item label="Packed" status="complete" /><twig:ea:Steps:Item label="Labeled" /></twig:ea:Steps></twig:ea:Steps:Item></twig:ea:Steps>');

        self::assertCount(1, $crawler->filter('[aria-current="step"]'));
        self::assertSame(['Current step', 'Completed', 'Upcoming'], $crawler->filter('.visually-hidden')->each(static fn (Crawler $node): string => $node->text()));
        self::assertCount(1, $crawler->filter('.ea-steps-item-description > ol.ea-steps.ea-steps-sm'));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }

    private function crawl(string $template): Crawler
    {
        return new Crawler($this->render($template));
    }
}
