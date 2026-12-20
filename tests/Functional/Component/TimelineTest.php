<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Color;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Rendering tests for the <twig:ea:Timeline> and <twig:ea:Timeline:Item> components.
 */
final class TimelineTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultTimeline(): void
    {
        self::assertSame(
            '<ol class="ea-timeline" role="list"></ol>',
            $this->renderTimeline('<twig:ea:Timeline></twig:ea:Timeline>')
        );
    }

    #[TestWith(['sm', 'ea-timeline ea-timeline-sm'])]
    #[TestWith(['md', 'ea-timeline'])]
    #[TestWith(['lg', 'ea-timeline ea-timeline-lg'])]
    #[TestWith(['xl', 'ea-timeline'])]
    public function testSize(string $size, string $expectedCssClass): void
    {
        $html = $this->renderTimeline(sprintf('<twig:ea:Timeline size="%s"></twig:ea:Timeline>', $size));

        self::assertSame($expectedCssClass, (new Crawler($html))->filter('ol')->attr('class'));
    }

    public function testSizeAsEnum(): void
    {
        $html = $this->renderTimeline('<twig:ea:Timeline size="{{ size }}"></twig:ea:Timeline>', ['size' => Size::Large]);

        self::assertSame('ea-timeline ea-timeline-lg', (new Crawler($html))->filter('ol')->attr('class'));
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        self::assertSame(
            '<ol class="ea-timeline my-3" role="list" id="order-history"></ol>',
            $this->renderTimeline('<twig:ea:Timeline class="my-3" id="order-history"></twig:ea:Timeline>')
        );
    }

    public function testDefaultItem(): void
    {
        self::assertSame(
            '<li class="ea-timeline-item">'
                .'<span class="ea-timeline-marker" aria-hidden="true"><span class="ea-timeline-dot"></span></span>'
                .'<div class="ea-timeline-body">'
                .'<div class="ea-timeline-header"><div class="ea-timeline-title">Order placed</div></div>'
                .'</div>'
            .'</li>',
            $this->renderTimeline('<twig:ea:Timeline:Item title="Order placed" />')
        );
    }

    public function testItemWithTimeAndDatetime(): void
    {
        self::assertSame(
            '<div class="ea-timeline-header">'
                .'<div class="ea-timeline-title">Order placed</div>'
                .'<time class="ea-timeline-time" datetime="2026-12-11T10:30:00+01:00">Dec 11, 10:30</time>'
            .'</div>',
            $this->renderTimelineElement('<twig:ea:Timeline:Item title="Order placed" time="Dec 11, 10:30" datetime="2026-12-11T10:30:00+01:00" />', '.ea-timeline-header')
        );
    }

    public function testItemWithTimeButWithoutDatetimeDoesNotUseTheTimeElement(): void
    {
        self::assertSame(
            '<span class="ea-timeline-time">2 hours ago</span>',
            $this->renderTimelineElement('<twig:ea:Timeline:Item title="Order placed" time="2 hours ago" />', '.ea-timeline-time')
        );
    }

    public function testItemWithDatetimeButWithoutTimeDisplaysTheDatetime(): void
    {
        self::assertSame(
            '<time class="ea-timeline-time" datetime="2026-12-11">2026-12-11</time>',
            $this->renderTimelineElement('<twig:ea:Timeline:Item title="Order placed" datetime="2026-12-11" />', '.ea-timeline-time')
        );
    }

    public function testItemWithOnlyTimeHasNoTitle(): void
    {
        self::assertSame(
            '<div class="ea-timeline-header"><span class="ea-timeline-time">Yesterday</span></div>',
            $this->renderTimelineElement('<twig:ea:Timeline:Item time="Yesterday" />', '.ea-timeline-header')
        );
    }

    public function testItemWithoutTitleAndTimeHasNoHeader(): void
    {
        $html = $this->renderTimeline('<twig:ea:Timeline:Item>The customer paid the order.</twig:ea:Timeline:Item>');

        self::assertCount(0, (new Crawler($html))->filter('.ea-timeline-header'));
        self::assertSame(
            '<div class="ea-timeline-body"><div class="ea-timeline-content">The customer paid the order.</div></div>',
            (new Crawler($html))->filter('.ea-timeline-body')->outerHtml()
        );
    }

    public function testItemWithContent(): void
    {
        self::assertSame(
            '<div class="ea-timeline-content"><p>Paid with a credit card.</p></div>',
            $this->renderTimelineElement('<twig:ea:Timeline:Item title="Payment received"><p>Paid with a credit card.</p></twig:ea:Timeline:Item>', '.ea-timeline-content')
        );
    }

    public function testItemWithIcon(): void
    {
        $html = $this->renderTimeline('<twig:ea:Timeline:Item title="Order shipped" icon="internal:check" />');
        $marker = (new Crawler($html))->filter('.ea-timeline-marker');

        self::assertSame('ea-timeline-marker ea-timeline-marker-icon', $marker->attr('class'));
        self::assertSame('true', $marker->attr('aria-hidden'));
        self::assertCount(1, $marker->filter('.icon svg'));
        self::assertCount(0, $marker->filter('.ea-timeline-dot'));
    }

    public function testItemWithFontAwesomeIcon(): void
    {
        $html = $this->renderTimeline('<twig:ea:Timeline:Item title="Payment failed" icon="{{ isError ? \'fa-solid fa-xmark\' : \'fa-solid fa-check\' }}" />', ['isError' => true]);

        self::assertSame('fa-solid fa-xmark', (new Crawler($html))->filter('.ea-timeline-marker-icon .icon i')->attr('class'));
    }

    #[TestWith(['primary', 'ea-timeline-item ea-timeline-item-primary'])]
    #[TestWith(['success', 'ea-timeline-item ea-timeline-item-success'])]
    #[TestWith(['warning', 'ea-timeline-item ea-timeline-item-warning'])]
    #[TestWith(['danger', 'ea-timeline-item ea-timeline-item-danger'])]
    #[TestWith(['info', 'ea-timeline-item ea-timeline-item-info'])]
    #[TestWith(['purple', 'ea-timeline-item'])]
    public function testItemColor(string $color, string $expectedCssClass): void
    {
        $html = $this->renderTimeline(sprintf('<twig:ea:Timeline:Item title="Order placed" color="%s" />', $color));

        self::assertSame($expectedCssClass, (new Crawler($html))->filter('li')->attr('class'));
    }

    public function testItemColorAsEnum(): void
    {
        $html = $this->renderTimeline('<twig:ea:Timeline:Item title="Order placed" color="{{ color }}" />', ['color' => Color::Success]);

        self::assertSame('ea-timeline-item ea-timeline-item-success', (new Crawler($html))->filter('li')->attr('class'));
    }

    public function testItemWithCustomMarker(): void
    {
        $html = $this->renderTimeline(<<<'TWIG'
            <twig:ea:Timeline:Item title="Comment added" icon="internal:check">
                <twig:block name="marker"><img src="/avatars/jane.png" alt="Jane Doe"></twig:block>
            </twig:ea:Timeline:Item>
            TWIG);
        $marker = (new Crawler($html))->filter('.ea-timeline-marker');

        // the custom marker is not hidden, so the alternative text of images is announced
        self::assertSame('<span class="ea-timeline-marker"><img src="/avatars/jane.png" alt="Jane Doe"></span>', $marker->outerHtml());
    }

    public function testItemWithTitleBlock(): void
    {
        $html = $this->renderTimeline(<<<'TWIG'
            <twig:ea:Timeline:Item title="This is ignored">
                <twig:block name="title"><a href="/orders/1234">Order #1234</a> was shipped</twig:block>
            </twig:ea:Timeline:Item>
            TWIG);

        self::assertSame(
            '<div class="ea-timeline-title"><a href="/orders/1234">Order #1234</a> was shipped</div>',
            (new Crawler($html))->filter('.ea-timeline-title')->outerHtml()
        );
    }

    public function testBlocksWithOnlyWhiteSpaceAreEmpty(): void
    {
        $html = $this->renderTimeline(<<<'TWIG'
            <twig:ea:Timeline:Item time="Yesterday">
                <twig:block name="marker">   </twig:block>
                <twig:block name="title">
                    {% if false %}Order placed{% endif %}
                </twig:block>
                <twig:block name="content">
                    {% if false %}The customer paid the order.{% endif %}
                </twig:block>
            </twig:ea:Timeline:Item>
            TWIG);
        $item = (new Crawler($html))->filter('li');

        self::assertCount(1, $item->filter('.ea-timeline-marker > .ea-timeline-dot'));
        self::assertCount(0, $item->filter('.ea-timeline-title'));
        self::assertCount(0, $item->filter('.ea-timeline-content'));
    }

    #[TestWith(['marker'])]
    #[TestWith(['title'])]
    #[TestWith(['content'])]
    public function testBlocksAreRenderedOnlyOnce(string $blockName): void
    {
        // generators throw an exception when they are traversed twice
        $steps = (static function (): \Generator {
            yield 'Packed';
            yield 'Shipped';
        })();
        $html = $this->renderTimeline(sprintf(<<<'TWIG'
            <twig:ea:Timeline:Item>
                <twig:block name="%s">{%% for step in steps %%}<b>{{ step }}</b>{%% endfor %%}</twig:block>
            </twig:ea:Timeline:Item>
            TWIG, $blockName), ['steps' => $steps]);

        self::assertSame('<b>Packed</b><b>Shipped</b>', (new Crawler($html))->filter('.ea-timeline-'.$blockName)->html());
    }

    public function testTextPropsAreEscaped(): void
    {
        $html = $this->renderTimeline('<twig:ea:Timeline:Item title="{{ title }}" time="{{ time }}" datetime="{{ datetime }}" />', [
            'title' => '<b>Order</b> placed',
            'time' => '<i>today</i>',
            'datetime' => '2026-12-11" onclick="alert(1)',
        ]);

        self::assertStringContainsString('<div class="ea-timeline-title">&lt;b&gt;Order&lt;/b&gt; placed</div>', $html);
        self::assertStringContainsString('&lt;i&gt;today&lt;/i&gt;</time>', $html);
        self::assertStringContainsString('datetime="2026-12-11&quot; onclick=&quot;alert(1)"', $html);
        self::assertCount(0, (new Crawler($html))->filter('[onclick]'));
    }

    public function testTextPropsAcceptTranslatableMessages(): void
    {
        $html = $this->renderTimeline('<twig:ea:Timeline:Item title="{{ title }}" time="{{ time }}" />', [
            'title' => new TranslatableMessage('Order %id% placed', ['%id%' => 1234]),
            'time' => new TranslatableMessage('%count% hours ago', ['%count%' => 2]),
        ]);

        self::assertSame('Order 1234 placed', (new Crawler($html))->filter('.ea-timeline-title')->text());
        self::assertSame('2 hours ago', (new Crawler($html))->filter('.ea-timeline-time')->text());
    }

    public function testDatetimeAcceptsDateObjects(): void
    {
        $html = $this->renderTimeline('<twig:ea:Timeline:Item title="Order placed" time="Dec 11, 10:30" datetime="{{ date }}" />', [
            'date' => new \DateTimeImmutable('2026-12-11 10:30:00', new \DateTimeZone('Europe/Madrid')),
        ]);

        self::assertSame(
            '<time class="ea-timeline-time" datetime="2026-12-11T10:30:00+01:00">Dec 11, 10:30</time>',
            (new Crawler($html))->filter('.ea-timeline-time')->outerHtml()
        );
    }

    public function testDateObjectWithoutTimeIsDisplayedWithTheDefaultDateFormat(): void
    {
        $html = $this->renderTimeline('<twig:ea:Timeline:Item title="Order placed" datetime="{{ date }}" />', [
            'date' => new \DateTimeImmutable('2026-12-11 10:30:00', new \DateTimeZone('UTC')),
        ]);
        $time = (new Crawler($html))->filter('time');

        self::assertSame('2026-12-11T10:30:00+00:00', $time->attr('datetime'));
        self::assertStringStartsWith('December 11, 2026', $time->text());
    }

    public function testEmptyTimeAndDatetimeRenderNothing(): void
    {
        $html = $this->renderTimeline('<twig:ea:Timeline:Item title="Order placed" time="" datetime="" />');

        self::assertCount(0, (new Crawler($html))->filter('.ea-timeline-time'));
    }

    public function testEmptyTimeFallsBackToDatetime(): void
    {
        self::assertSame(
            '<time class="ea-timeline-time" datetime="2026-12-11">2026-12-11</time>',
            $this->renderTimelineElement('<twig:ea:Timeline:Item title="Order placed" time="" datetime="2026-12-11" />', '.ea-timeline-time')
        );
    }

    public function testExtraAttributesAreMergedIntoTheItemElement(): void
    {
        $html = $this->renderTimeline('<twig:ea:Timeline:Item title="Order placed" color="success" class="is-new" data-event-id="42" />');
        $item = (new Crawler($html))->filter('li');

        self::assertSame('ea-timeline-item ea-timeline-item-success is-new', $item->attr('class'));
        self::assertSame('42', $item->attr('data-event-id'));
    }

    public function testItemsRenderedInALoopCanUseTheLoopVariableInPropsAndBlocks(): void
    {
        $html = $this->renderTimeline(<<<'TWIG'
            <twig:ea:Timeline>
                {% for event in events %}
                    <twig:ea:Timeline:Item title="{{ event.name }}" time="{{ event.date }}" color="{{ event.status }}">
                        Changed by {{ event.author }}
                        <twig:block name="marker"><img src="{{ event.avatar }}" alt="{{ event.author }}"></twig:block>
                    </twig:ea:Timeline:Item>
                {% endfor %}
            </twig:ea:Timeline>
            TWIG, ['events' => [
            ['name' => 'Order placed', 'date' => 'Dec 10', 'status' => 'primary', 'author' => 'Jane', 'avatar' => '/jane.png'],
            ['name' => 'Order shipped', 'date' => 'Dec 11', 'status' => 'success', 'author' => 'John', 'avatar' => '/john.png'],
        ]]);
        $items = (new Crawler($html))->filter('.ea-timeline > li');

        self::assertCount(2, $items);
        self::assertSame('ea-timeline-item ea-timeline-item-primary', $items->eq(0)->attr('class'));
        self::assertSame('Order placed', $items->eq(0)->filter('.ea-timeline-title')->text());
        self::assertSame('Dec 10', $items->eq(0)->filter('.ea-timeline-time')->text());
        self::assertSame('Changed by Jane', $items->eq(0)->filter('.ea-timeline-content')->text());
        self::assertSame('/jane.png', $items->eq(0)->filter('.ea-timeline-marker img')->attr('src'));
        self::assertSame('Order shipped', $items->eq(1)->filter('.ea-timeline-title')->text());
        self::assertSame('Changed by John', $items->eq(1)->filter('.ea-timeline-content')->text());
        self::assertSame('John', $items->eq(1)->filter('.ea-timeline-marker img')->attr('alt'));
    }

    private function renderTimeline(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }

    private function renderTimelineElement(string $template, string $selector): string
    {
        return (new Crawler($this->renderTimeline($template)))->filter($selector)->outerHtml();
    }
}
