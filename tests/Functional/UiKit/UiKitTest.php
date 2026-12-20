<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\UiKit;

use EasyCorp\Bundle\EasyAdminBundle\Config\Option\GrayScale;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\ThemeColor;
use EasyCorp\Bundle\EasyAdminBundle\UiKit\ComponentDocumentationReader;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

final class UiKitTest extends WebTestCase
{
    private const COMPONENTS_DIR = __DIR__.'/../../../templates/ui_kit/components';

    protected function tearDown(): void
    {
        parent::tearDown();
        self::ensureKernelShutdown();
    }

    public function testIndexListsTheComponents(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'EasyAdmin UI Kit');
        $this->assertSame('/admin/_ea_ui_kit/components/badge', $crawler->filter('#main ul a:contains("Badge")')->attr('href'));
    }

    public function testBreadcrumbLinksToTheDashboardAndToTheIndex(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/badge');

        $items = $crawler->filter('.ea-ui-kit-breadcrumb li');
        $this->assertCount(3, $items);
        $this->assertSame('/admin', $items->eq(0)->filter('a')->attr('href'));
        $this->assertSame('/admin/_ea_ui_kit', $items->eq(1)->filter('a')->attr('href'));
        $this->assertSame('Badge', $items->eq(2)->text());
        $this->assertSame('page', $items->eq(2)->attr('aria-current'));
    }

    public function testDetailPageRendersEachExampleNextToItsSource(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/badge');

        $this->assertResponseIsSuccessful();
        // the UI Kit renders inside the dashboard layout
        $this->assertSelectorExists('body.ea.ea-ui-kit #main-menu');
        $this->assertSelectorTextContains('h1', 'Badge');

        $colors = $crawler->filter('section#colors');
        $this->assertSame('Colors', $colors->filter('h2')->text());
        $this->assertStringContainsString('Use the color to tell what the label means', $colors->filter('p')->text());
        $this->assertSame('Paid', $colors->filter('.ea-ui-kit-preview .badge.badge-success')->text());

        $source = $colors->filter('.ea-ui-kit-source code');
        $this->assertStringStartsWith('<twig:ea:Badge color="success">Paid</twig:ea:Badge>', $source->text());
        $this->assertStringNotContainsString('{#', $source->text());
        $this->assertSame('twig:ea:Badge', $source->filter('.hl-tag .hl-name')->first()->text());
    }

    public function testResizableExamplesHaveAWidthSlider(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/breadcrumb');

        $this->assertResponseIsSuccessful();
        $this->assertCount(1, $crawler->filter('input[type="range"]'));
        $this->assertCount(1, $crawler->filter('section#long_trails .ea-ui-kit-preview label input[type="range"]'));
        $this->assertStringNotContainsString('range', $crawler->filter('section#long_trails .ea-ui-kit-source')->text());
    }

    public function testAnonymousComponentPageShowsItsPropsAndBlocks(): void
    {
        if (!ComponentDocumentationReader::isSupported()) {
            $this->markTestSkipped('Documentation comments require Twig 3.29 and TwigComponent 3.5 or higher.');
        }

        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/modal');

        $this->assertResponseIsSuccessful();
        $sizeCells = $crawler->filter('#props tbody tr')->reduce(static fn ($row): bool => 'size' === $row->filter('td')->first()->text())->filter('td');
        $this->assertSame("'sm'|'lg'|'xl'|null", $sizeCells->eq(1)->text());
        $this->assertSame('null', $sizeCells->eq(2)->text());
        $this->assertStringStartsWith('The window width', $sizeCells->eq(3)->text());
        $propNames = $crawler->filter('#props tbody tr td:first-child')->each(static fn ($cell) => $cell->text());
        $this->assertSame(['bodyClass', 'description', 'footerClass', 'headerClass', 'icon', 'size', 'title', 'topIcon'], $propNames);

        $this->assertSame('API Reference', $crawler->filter('section#api-reference h2')->text());
        $this->assertSame('Prop Name', $crawler->filter('#props thead th')->first()->text());
        $this->assertSame('Block Name', $crawler->filter('#blocks thead th')->first()->text());

        $blockNames = $crawler->filter('#blocks tbody tr td:first-child')->each(static fn ($cell) => $cell->text());
        $this->assertSame(['header', 'body', 'footer'], $blockNames);
    }

    public function testComponentPageShowsThePropsAndBlocksOfItsSubComponents(): void
    {
        if (!ComponentDocumentationReader::isSupported()) {
            $this->markTestSkipped('Documentation comments require Twig 3.29 and TwigComponent 3.5 or higher.');
        }

        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/modal');

        $this->assertResponseIsSuccessful();
        $trigger = $crawler->filter('section#sub-component-modal-trigger');
        $this->assertSame('<twig:ea:Modal:Trigger>', $trigger->filter('h3')->text());
        $this->assertSame(['target', 'type'], $trigger->filter('tbody tr td:first-child')->each(static fn ($cell) => $cell->text()));
        $this->assertSame('required', $trigger->filter('tbody tr')->first()->filter('td')->eq(2)->text());

        // nested sub-components are included too, sorted by their path
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/action_menu');
        $sectionIds = $crawler->filter('section[id^="sub-component-"]')->each(static fn ($section) => $section->attr('id'));
        $this->assertContains('sub-component-actionmenu-actionlist-item', $sectionIds);
        $this->assertLessThan(array_search('sub-component-actionmenu-button', $sectionIds, true), array_search('sub-component-actionmenu-actionlist', $sectionIds, true));
        // sub-components without props or blocks (e.g. the divider) are not listed
        $this->assertNotContains('sub-component-actionmenu-actionlist-divider', $sectionIds);
    }

    public function testClassBackedComponentPageShowsThePropsOfItsClass(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/badge');

        $this->assertResponseIsSuccessful();
        $sizeCells = $crawler->filter('#props tbody tr')->reduce(static fn ($row): bool => 'size' === $row->filter('td')->first()->text())->filter('td');
        $this->assertSame('Size|string', $sizeCells->eq(1)->text());
        $this->assertSame("'md'", $sizeCells->eq(2)->text());
        $this->assertStringStartsWith('The size of the badge', $sizeCells->eq(3)->text());
        // default values use the colors of the Symfony Docs syntax highlighting
        $this->assertSame('hl-string', $sizeCells->eq(2)->filter('code')->attr('class'));
        $iconDefault = $crawler->filter('#props tbody tr')->reduce(static fn ($row): bool => 'icon' === $row->filter('td')->first()->text())->filter('td')->eq(2);
        $this->assertSame('hl-literal', $iconDefault->filter('code')->attr('class'));
    }

    public function testExamplesAreSortedByTheirFileName(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/badge');

        $sectionIds = $crawler->filter('section.ea-ui-kit-example')->each(static fn ($section) => $section->attr('id'));
        $this->assertSame(['colors', 'light', 'solid', 'outline', 'dot', 'default', 'sizes', 'icons', 'links', 'dismissible', 'images_and_flags', 'radius', 'custom_colors'], $sectionIds);
    }

    public function testExamplesInASubdirectoryAreRenderedAsAGroup(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/badge');

        $group = $crawler->filter('section.ea-ui-kit-example-group#variants');
        $this->assertSame('Variants', $group->filter('h2')->text());
        $this->assertStringContainsString('The variant defines the visual style of the badge', $group->filter('p')->first()->text());

        $groupExamples = $group->filter('section.ea-ui-kit-example');
        $this->assertSame(['light', 'solid', 'outline', 'dot'], $groupExamples->each(static fn ($section) => $section->attr('id')));
        $this->assertSame(['Light', 'Solid', 'Outline', 'Dot'], $groupExamples->filter('h3')->each(static fn ($heading) => $heading->text()));
        $this->assertCount(0, $groupExamples->filter('h2'));
        $this->assertStringStartsWith('<twig:ea:Badge color="success" variant="solid">Paid</twig:ea:Badge>', $groupExamples->eq(1)->filter('.ea-ui-kit-source code')->text());
    }

    #[DataProvider('provideComponentDirNames')]
    public function testEveryComponentPageRendersAllItsExamples(string $componentDirName): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/'.$componentDirName);

        $this->assertResponseIsSuccessful();
        // the examples of a group are stored in a subdirectory, which also contains the _group.html.twig file
        $exampleFiles = array_merge(
            glob(sprintf('%s/%s/*.html.twig', self::COMPONENTS_DIR, $componentDirName)),
            glob(sprintf('%s/%s/*/[!_]*.html.twig', self::COMPONENTS_DIR, $componentDirName)),
        );
        $this->assertCount(\count($exampleFiles), $crawler->filter('section.ea-ui-kit-example'));
        $this->assertCount(0, $crawler->filter('.ea-ui-kit-preview:empty'));
        $this->assertCount(0, $this->findEmptyIcons($crawler));
        $this->assertSame([], $this->findExamplesShowingInternalIcons($crawler));
    }

    #[DataProvider('provideComponentDirNames')]
    public function testEveryComponentPageRendersWithCustomIconSet(string $componentDirName): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/custom_icon_set_admin/_ea_ui_kit/components/'.$componentDirName);

        $this->assertResponseIsSuccessful();
        $this->assertCount(0, $crawler->filter('.ea-ui-kit-preview:empty'));
        $this->assertCount(0, $this->findEmptyIcons($crawler));
        $this->assertSame([], $this->findExamplesShowingInternalIcons($crawler));
    }

    public function testExampleSourceShowsTheIconNamesOfTheDashboardIconSet(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/badge');
        $icons = $crawler->filter('section#icons');
        $this->assertStringContainsString('icon="fa-solid fa-check"', $icons->filter('.ea-ui-kit-source')->text());
        $this->assertCount(3, $icons->filter('.ea-ui-kit-preview .icon svg'));
        $this->assertCount(0, $crawler->filter('.ea-ui-kit-source-note'));

        $crawler = $client->request('GET', '/custom_icon_set_admin/_ea_ui_kit/components/badge');
        $icons = $crawler->filter('section#icons');
        $this->assertStringContainsString('icon="lucide:check"', $icons->filter('.ea-ui-kit-source')->text());
        $this->assertCount(1, $icons->filter('.ea-ui-kit-source-note'));
        $this->assertCount(0, $crawler->filter('section#variants .ea-ui-kit-source-note'));

        $crawler = $client->request('GET', '/custom_icon_set_with_prefix_admin/_ea_ui_kit/components/badge');
        $icons = $crawler->filter('section#icons');
        $this->assertStringContainsString('icon="check"', $icons->filter('.ea-ui-kit-source')->text());
        $this->assertCount(1, $icons->filter('.ea-ui-kit-source-note'));
    }

    public function testFontAwesomeExamplesAreOnlyShownWithFontAwesomeIconSet(): void
    {
        $client = static::createClient();

        $crawler = $client->request('GET', '/admin/_ea_ui_kit/components/icon');
        $this->assertCount(1, $crawler->filter('section#fontawesome'));

        $crawler = $client->request('GET', '/custom_icon_set_admin/_ea_ui_kit/components/icon');
        $this->assertCount(0, $crawler->filter('section#fontawesome'));
        $this->assertCount(1, $crawler->filter('section#sizes'));
    }

    public static function provideComponentDirNames(): iterable
    {
        foreach (glob(self::COMPONENTS_DIR.'/*', \GLOB_ONLYDIR) as $componentDir) {
            yield basename($componentDir) => [basename($componentDir)];
        }
    }

    public function testUnknownComponentReturnsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin/_ea_ui_kit/components/this_component_does_not_exist');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testIndexListsTheFoundations(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit');

        $this->assertSame('/admin/_ea_ui_kit/foundations/typography', $crawler->filter('#main ul a:contains("Typography")')->attr('href'));
        $this->assertSame('/admin/_ea_ui_kit/foundations/colors', $crawler->filter('#main ul a:contains("Colors")')->attr('href'));
        $this->assertSame('/admin/_ea_ui_kit/foundations/fonts', $crawler->filter('#main ul a:contains("Fonts")')->attr('href'));
    }

    public function testTypographyPageRendersTheSampleAndItsSource(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/foundations/typography');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.content-header-title', 'Typography');
        $preview = $crawler->filter('#ea-ui-kit-typography-preview');
        foreach (['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p.lead', 'ul ul', 'ol', 'dl', 'blockquote', 'table', 'pre', 'figure', 'details', 'hr', 'kbd', 'mark', '.footnotes'] as $selector) {
            $this->assertGreaterThan(0, $preview->filter($selector)->count(), sprintf('The typography sample includes the "%s" element.', $selector));
        }
        $this->assertStringContainsString('<h1>Shipping and returns policy</h1>', $crawler->filter('#ea-ui-kit-typography-html .ea-ui-kit-source')->text());
    }

    public function testColorsPageOffersEveryGrayScaleAndPredefinedAccentColor(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/foundations/colors');

        $this->assertResponseIsSuccessful();
        $grays = $crawler->filter('[data-ea-ui-kit-theme-picker="grays"] .ea-toggle-group-item');
        $this->assertCount(1 + \count((new \ReflectionClass(GrayScale::class))->getConstants()), $grays);
        $accentColors = $crawler->filter('[data-ea-ui-kit-theme-picker="accent-colors"] .ea-toggle-group-item');
        $this->assertCount(1 + \count(ThemeColor::cases()), $accentColors);
        $this->assertSame('', $accentColors->eq(0)->attr('data-css'));
        // the pickers are radio inputs and the current theme is selected without JavaScript
        $this->assertSame(['', ''], $crawler->filter('[data-ea-ui-kit-theme-picker] input[type="radio"][checked]')->each(static fn (Crawler $input): ?string => $input->attr('value')));

        $zinc = $grays->reduce(static fn (Crawler $option): bool => 'Zinc' === trim($option->text()));
        $this->assertSame('->grays(GrayScale::ZINC)', $zinc->attr('data-php'));
        $this->assertStringContainsString(':root, .ea-dark-scheme { --gray-', $zinc->attr('data-css'));

        $blue = $accentColors->reduce(static fn (Crawler $option): bool => 'Blue' === trim($option->text()));
        $this->assertSame('->primaryColor(ThemeColor::Blue)', $blue->attr('data-php'));
        $this->assertStringContainsString(':root, .ea-dark-scheme { --ea-primary: ', $blue->attr('data-css'));
        $this->assertStringContainsString('.ea-dark-scheme { --ea-primary: ', $blue->attr('data-css'));

        $this->assertSame(['Grays', 'Accent color', 'Index page', 'Form page'], $crawler->filter('.ea-ui-kit-caption')->each(static fn (Crawler $caption): string => $caption->text()));
        $mockups = $crawler->filter('.ea-ui-kit-mockup');
        $this->assertCount(2, $mockups);
        $mockups->each(function (Crawler $mockup): void {
            $this->assertCount(1, $mockup->filter('.btn-primary'));
            $this->assertCount(1, $mockup->filter('.is-active [aria-current="page"]'));
        });
        $this->assertSame(
            $mockups->eq(1)->filter('.form-tabs-tablist .nav-link')->each(static fn (Crawler $tab): ?string => $tab->attr('href')),
            $mockups->eq(1)->filter('.tab-content > .tab-pane')->each(static fn (Crawler $pane): string => '#'.$pane->attr('id')),
        );
    }

    public function testFontsPageOffersTheBundledFontsForText(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/admin/_ea_ui_kit/foundations/fonts');

        $this->assertResponseIsSuccessful();
        $options = $crawler->filter('[data-ea-ui-kit-theme-picker] .ea-toggle-group-item');
        $this->assertSame(['Your theme', 'System', 'Inter', 'IBM Plex Sans', 'Rubik', 'Atkinson Hyperlegible Next'], $options->each(static fn (Crawler $option): string => trim($option->text())));

        $rubik = $options->eq(4);
        $this->assertSame('->font(base: Font::Rubik)', $rubik->attr('data-php'));
        $this->assertStringContainsString('--font-family-sans-serif: "Rubik Variable", "Rubik Variable Fallback", var(--font-family-system-sans-serif); --font-weight-normal: 390;', $rubik->attr('data-css'));
    }

    public function testUnknownFoundationReturnsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin/_ea_ui_kit/foundations/this_foundation_does_not_exist');

        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * @return list<string> The ids of the examples whose source shows internal icon names
     */
    private function findExamplesShowingInternalIcons(Crawler $crawler): array
    {
        return $crawler->filter('section.ea-ui-kit-example')
            ->reduce(static fn (Crawler $example): bool => str_contains($example->filter('.ea-ui-kit-source')->text(), 'internal:'))
            ->each(static fn (Crawler $example): ?string => $example->attr('id'));
    }

    private function findEmptyIcons(Crawler $crawler): Crawler
    {
        return $crawler->filter('.ea-ui-kit-preview .icon')->reduce(static fn (Crawler $icon): bool => 0 === $icon->children()->count());
    }
}
