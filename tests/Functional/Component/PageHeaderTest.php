<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Form\Extension\Core\Type\FormType;

/**
 * Rendering tests for the <twig:ea:PageHeader> component.
 */
final class PageHeaderTest extends AbstractFieldFunctionalTestCase
{
    public function testPageHeaderWithOnlyTheTitle(): void
    {
        self::assertSame(
            '<header class="ea-page-header"><div class="ea-page-header-main"><div class="ea-page-header-start"><div class="ea-page-header-heading"><div class="ea-page-header-title-row"><h1 class="ea-page-header-title">Customers</h1></div></div></div></div></header>',
            preg_replace('/>\s+</', '><', $this->renderPageHeader('<twig:ea:PageHeader title="Customers" />'))
        );
    }

    public function testDescription(): void
    {
        $header = $this->crawlPageHeader('<twig:ea:PageHeader title="Customers" description="All the customers of the store." />');

        self::assertSame('All the customers of the store.', $header->filter('.ea-page-header-heading > .ea-page-header-description')->text());
    }

    public function testOptionalElementsAreNotRenderedWhenEmpty(): void
    {
        $header = $this->crawlPageHeader('<twig:ea:PageHeader />');

        self::assertCount(0, $header->filter('.ea-page-header-context'));
        self::assertCount(0, $header->filter('.ea-page-header-media'));
        self::assertCount(0, $header->filter('.ea-page-header-title'));
        self::assertCount(0, $header->filter('.ea-page-header-title-end'));
        self::assertCount(0, $header->filter('.ea-page-header-metadata'));
        self::assertCount(0, $header->filter('.ea-page-header-description'));
        self::assertCount(0, $header->filter('.ea-page-header-actions'));
        self::assertCount(0, $header->filter('.ea-page-header-content'));
    }

    #[TestWith(['{{ 2 }}', 'h2'])]
    #[TestWith(['6', 'h6'])]
    #[TestWith(['{{ 0 }}', 'h1'])]
    #[TestWith(['{{ 7 }}', 'h1'])]
    #[TestWith(['{{ null }}', 'h1'])]
    #[TestWith(['section', 'h1'])]
    #[TestWith(['2.0', 'h1'])]
    #[TestWith(['02', 'h1'])]
    #[TestWith([' 2', 'h1'])]
    #[TestWith(['2.5', 'h1'])]
    public function testHeadingLevel(string $headingLevel, string $expectedTag): void
    {
        $header = $this->crawlPageHeader(sprintf('<twig:ea:PageHeader title="Customers" headingLevel="%s" />', $headingLevel));

        self::assertSame($expectedTag, $header->filter('.ea-page-header-title')->nodeName());
    }

    public function testTitleAndDescriptionBlocksOverrideTheProps(): void
    {
        $header = $this->crawlPageHeader(<<<'TWIG'
            <twig:ea:PageHeader title="Title prop" description="Description prop">
                <twig:block name="title">Order <strong>#10427</strong></twig:block>
                <twig:block name="description">Placed by <a href="/customers/7">Customer 7</a></twig:block>
            </twig:ea:PageHeader>
            TWIG);

        self::assertSame('Order <strong>#10427</strong>', $header->filter('h1.ea-page-header-title')->html());
        self::assertSame('Placed by <a href="/customers/7">Customer 7</a>', $header->filter('.ea-page-header-description')->html());
    }

    public function testContextIsRenderedAboveTheTitle(): void
    {
        $header = $this->crawlPageHeader(<<<'TWIG'
            <twig:ea:PageHeader title="Notifications">
                <twig:block name="context"><a href="/settings">Settings</a></twig:block>
            </twig:ea:PageHeader>
            TWIG);

        $children = $header->children();
        self::assertSame('ea-page-header-context', $children->eq(0)->attr('class'));
        self::assertSame('<a href="/settings">Settings</a>', $children->eq(0)->html());
        self::assertSame('ea-page-header-main', $children->eq(1)->attr('class'));
    }

    public function testActionsAreRenderedAfterTheHeading(): void
    {
        $header = $this->crawlPageHeader(<<<'TWIG'
            <twig:ea:PageHeader title="Reports">
                <twig:block name="actions"><button type="button">Export</button></twig:block>
            </twig:ea:PageHeader>
            TWIG);

        $mainChildren = $header->filter('.ea-page-header-main')->children();
        self::assertSame('ea-page-header-start', $mainChildren->eq(0)->attr('class'));
        self::assertSame('ea-page-header-actions', $mainChildren->eq(1)->attr('class'));
        self::assertSame('<button type="button">Export</button>', $mainChildren->eq(1)->html());
        self::assertCount(0, $header->filter('.ea-page-header-content'));
    }

    public function testContentIsRenderedBelowTheMainRow(): void
    {
        $header = $this->crawlPageHeader(<<<'TWIG'
            <twig:ea:PageHeader title="Products">
                <twig:block name="actions"><button type="button">Add product</button></twig:block>
                <nav class="product-filters">Filters</nav>
            </twig:ea:PageHeader>
            TWIG);

        $children = $header->children();
        self::assertCount(2, $children);
        self::assertSame('ea-page-header-content', $children->eq(1)->attr('class'));
        self::assertSame('<nav class="product-filters">Filters</nav>', trim($children->eq(1)->html()));
    }

    public function testWhitespaceOnlyBlocksAreNotRendered(): void
    {
        $header = $this->crawlPageHeader(<<<'TWIG'
            <twig:ea:PageHeader title="Reports">
                <twig:block name="actions">
                    {% if false %}<button type="button">Export</button>{% endif %}
                </twig:block>
            </twig:ea:PageHeader>
            TWIG);

        self::assertCount(0, $header->filter('.ea-page-header-actions'));
        self::assertCount(0, $header->filter('.ea-page-header-content'));
    }

    public function testEmptyWrappersAreNotRendered(): void
    {
        self::assertSame(
            '<header class="ea-page-header"></header>',
            $this->renderPageHeader('<twig:ea:PageHeader />')
        );

        $header = $this->crawlPageHeader(<<<'TWIG'
            <twig:ea:PageHeader>
                <twig:block name="actions"><button type="button">Export</button></twig:block>
            </twig:ea:PageHeader>
            TWIG);

        self::assertCount(0, $header->filter('.ea-page-header-start'));
        self::assertCount(1, $header->filter('.ea-page-header-main > .ea-page-header-actions'));
    }

    public function testEachBlockIsRenderedOnlyOnce(): void
    {
        $blocks = ['context', 'media', 'title', 'title_end', 'description', 'metadata', 'actions', 'content'];
        $formBuilder = static::getContainer()->get('form.factory')->createNamedBuilder('search', FormType::class, null, ['csrf_protection' => false]);
        foreach ($blocks as $block) {
            $formBuilder->add($block);
        }

        $template = '<twig:ea:PageHeader title="Customers">';
        foreach ($blocks as $block) {
            $widget = sprintf('{{ form_widget(form.%s) }}', $block);
            $template .= 'content' === $block ? $widget : sprintf('<twig:block name="%s">%s</twig:block>', $block, $widget);
        }
        $template .= '</twig:ea:PageHeader>';

        // rendering a form field twice throws an exception, so this also fails if any block runs twice
        $html = $this->renderPageHeader($template, ['form' => $formBuilder->getForm()->createView()]);

        foreach ($blocks as $block) {
            self::assertSame(1, substr_count($html, sprintf('name="search[%s]"', $block)), sprintf('The "%s" block is rendered once.', $block));
        }
    }

    public function testEmptyTitleAndDescriptionBlocksFallBackToTheProps(): void
    {
        $header = $this->crawlPageHeader(<<<'TWIG'
            {% set show_custom_contents = false %}
            <twig:ea:PageHeader title="Customers" description="All the customers.">
                <twig:block name="title">{% if show_custom_contents %}VIP customers{% endif %}</twig:block>
                <twig:block name="description">
                    {% if show_custom_contents %}Only the VIP customers.{% endif %}
                </twig:block>
            </twig:ea:PageHeader>
            TWIG);

        self::assertSame('Customers', $header->filter('h1.ea-page-header-title')->text());
        self::assertSame('All the customers.', $header->filter('.ea-page-header-description')->text());
    }

    public function testTitleBlockCanDecorateTheTitleProp(): void
    {
        $header = $this->crawlPageHeader(<<<'TWIG'
            <twig:ea:PageHeader title="Lucia Fernandez">
                <twig:block name="title"><small>#7</small> {{ parent() }}</twig:block>
            </twig:ea:PageHeader>
            TWIG);

        self::assertSame('<small>#7</small> Lucia Fernandez', $header->filter('h1.ea-page-header-title')->html());
    }

    public function testIconIsRenderedInsideTheHeadingBeforeTheTitle(): void
    {
        $header = $this->crawlPageHeader('<twig:ea:PageHeader title="Customers" icon="fa fa-users" />');

        $icon = $header->filter('h1.ea-page-header-title > .ea-page-header-icon');
        self::assertCount(1, $icon);
        self::assertSame('true', $icon->attr('aria-hidden'));
        self::assertSame('Customers', $header->filter('h1.ea-page-header-title')->text());
        self::assertCount(0, $this->crawlPageHeader('<twig:ea:PageHeader title="Customers" />')->filter('.ea-page-header-icon'));
    }

    public function testTitleEndIsRenderedOutsideTheHeading(): void
    {
        $header = $this->crawlPageHeader(<<<'TWIG'
            <twig:ea:PageHeader title="Order #10427">
                <twig:block name="title_end"><twig:ea:Badge color="success">Paid</twig:ea:Badge></twig:block>
            </twig:ea:PageHeader>
            TWIG);

        $titleRow = $header->filter('.ea-page-header-title-row')->children();
        self::assertCount(2, $titleRow);
        self::assertSame('Order #10427', $titleRow->eq(0)->text());
        self::assertSame('ea-page-header-title-end', $titleRow->eq(1)->attr('class'));
        self::assertSame('Paid', $titleRow->eq(1)->text());
    }

    public function testRegionsAreRenderedInVisualOrder(): void
    {
        $header = $this->crawlPageHeader(<<<'TWIG'
            <twig:ea:PageHeader title="Lucia Fernandez" description="lucia@example.com">
                <twig:block name="context">Customers</twig:block>
                <twig:block name="media"><img src="/avatar.png" alt=""></twig:block>
                <twig:block name="title_end">VIP</twig:block>
                <twig:block name="metadata">Member since 2021</twig:block>
                <twig:block name="actions"><button type="button">Edit</button></twig:block>
                Tabs
            </twig:ea:PageHeader>
            TWIG);

        $classes = $header->filter('[class^="ea-page-header-"]')->each(static fn (Crawler $node): string => $node->attr('class'));
        self::assertSame([
            'ea-page-header-context',
            'ea-page-header-main',
            'ea-page-header-start',
            'ea-page-header-media',
            'ea-page-header-heading',
            'ea-page-header-title-row',
            'ea-page-header-title',
            'ea-page-header-title-end',
            'ea-page-header-description',
            'ea-page-header-metadata',
            'ea-page-header-actions',
            'ea-page-header-content',
        ], $classes);
    }

    public function testNestedAttributesAreRenderedInTheirElements(): void
    {
        $header = $this->crawlPageHeader(<<<'TWIG'
            <twig:ea:PageHeader title="Customers" description="All the customers."
                title:id="customers-title" title:class="text-primary"
                description:class="lead" context:class="small"
                media:class="rounded" actions:data-role="toolbar" content:class="mt-2"
                title_end:class="gap-1" metadata:id="customers-metadata" icon="fa fa-users" icon:class="text-primary"
                aria-labelledby="customers-title"
            >
                <twig:block name="context">Home</twig:block>
                <twig:block name="media"><img src="/logo.png" alt=""></twig:block>
                <twig:block name="title_end">VIP</twig:block>
                <twig:block name="metadata">Since 2021</twig:block>
                <twig:block name="actions"><button type="button">Add</button></twig:block>
                Tabs
            </twig:ea:PageHeader>
            TWIG);

        self::assertSame('customers-title', $header->filter('h1')->attr('id'));
        self::assertSame('ea-page-header-title-end gap-1', $header->filter('.ea-page-header-title-end')->attr('class'));
        self::assertSame('customers-metadata', $header->filter('.ea-page-header-metadata')->attr('id'));
        self::assertStringContainsString('text-primary', $header->filter('h1 > .ea-page-header-icon')->attr('class'));
        self::assertSame('true', $header->filter('h1 > .ea-page-header-icon')->attr('aria-hidden'));
        self::assertSame('ea-page-header-title text-primary', $header->filter('h1')->attr('class'));
        self::assertSame('ea-page-header-description lead', $header->filter('.ea-page-header-description')->attr('class'));
        self::assertSame('ea-page-header-context small', $header->filter('.ea-page-header-context')->attr('class'));
        self::assertSame('ea-page-header-media rounded', $header->filter('.ea-page-header-media')->attr('class'));
        self::assertSame('toolbar', $header->filter('.ea-page-header-actions')->attr('data-role'));
        self::assertSame('ea-page-header-content mt-2', $header->filter('.ea-page-header-content')->attr('class'));
        self::assertSame('customers-title', $header->attr('aria-labelledby'));
        self::assertNull($header->attr('id'));
        self::assertSame('ea-page-header', $header->attr('class'));
    }

    public function testZeroIsNotConsideredEmpty(): void
    {
        $header = $this->crawlPageHeader('<twig:ea:PageHeader title="0" description="0" />');

        self::assertSame('0', $header->filter('h1.ea-page-header-title')->text());
        self::assertSame('0', $header->filter('.ea-page-header-description')->text());
    }

    public function testTextPropsAcceptTranslatableMessages(): void
    {
        $header = $this->crawlPageHeader(<<<'TWIG'
            <twig:ea:PageHeader title="{{ t('action.edit', {}, 'EasyAdminBundle') }}" description="{{ t('action.new', {'%entity_label_singular%': 'customer'}, 'EasyAdminBundle') }}" />
            TWIG);

        self::assertSame('Edit', $header->filter('h1.ea-page-header-title')->text());
        self::assertSame('Add customer', $header->filter('.ea-page-header-description')->text());
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        $header = $this->crawlPageHeader('<twig:ea:PageHeader title="Customers" class="mb-4" id="customers-header" data-section="crm" />');

        self::assertSame('header', $header->nodeName());
        self::assertSame('ea-page-header mb-4', $header->attr('class'));
        self::assertSame('customers-header', $header->attr('id'));
        self::assertSame('crm', $header->attr('data-section'));
    }

    public function testTextPropsAreEscaped(): void
    {
        $html = $this->renderPageHeader('<twig:ea:PageHeader title="<script>alert(1)</script>" description="<b>Bold</b>" />');

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('<b>', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringContainsString('&lt;b&gt;Bold&lt;/b&gt;', $html);
    }

    public function testCustomPageRendersItInsideTheContentHeaderOfTheLayout(): void
    {
        static::ensureKernelShutdown();
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/custom-page-with-page-header');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('h1'));
        self::assertCount(1, $crawler->filter('article.content > section.content-header > header.ea-page-header'));
        self::assertSame('Monthly sales report', $crawler->filter('section.content-header h1.ea-page-header-title')->text());
        self::assertSame('Monthly sales report', $crawler->filter('head title')->text());
    }

    private function crawlPageHeader(string $template): Crawler
    {
        return (new Crawler($this->renderPageHeader($template)))->filter('header');
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderPageHeader(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }
}
