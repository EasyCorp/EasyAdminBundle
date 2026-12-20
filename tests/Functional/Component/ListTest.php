<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Rendering tests for the <twig:ea:List> and <twig:ea:List:Item> components.
 */
final class ListTest extends AbstractFieldFunctionalTestCase
{
    public function testDefaultList(): void
    {
        self::assertSame(
            '<ul class="ea-list" role="list"></ul>',
            $this->render('<twig:ea:List />')
        );
    }

    #[TestWith(['outline', 'ea-list ea-list-outline'])]
    #[TestWith(['muted', 'ea-list ea-list-muted'])]
    #[TestWith(['plain', 'ea-list'])]
    #[TestWith(['unknown', 'ea-list'])]
    public function testVariant(string $variant, string $expectedCssClass): void
    {
        self::assertSame(
            sprintf('<ul class="%s" role="list"></ul>', $expectedCssClass),
            $this->render(sprintf('<twig:ea:List variant="%s" />', $variant))
        );
    }

    #[TestWith(['sm', 'ea-list ea-list-sm'])]
    #[TestWith(['md', 'ea-list'])]
    #[TestWith(['lg', 'ea-list ea-list-lg'])]
    public function testSizeAsString(string $size, string $expectedCssClass): void
    {
        self::assertSame(
            sprintf('<ul class="%s" role="list"></ul>', $expectedCssClass),
            $this->render(sprintf('<twig:ea:List size="%s" />', $size))
        );
    }

    public function testSizeAsEnum(): void
    {
        self::assertSame(
            '<ul class="ea-list ea-list-lg" role="list"></ul>',
            $this->render('<twig:ea:List size="{{ size }}" />', ['size' => Size::Large])
        );
    }

    public function testDividedList(): void
    {
        self::assertSame(
            '<ul class="ea-list ea-list-divided" role="list"></ul>',
            $this->render('<twig:ea:List divided />')
        );
    }

    public function testExtraAttributesAreMergedIntoTheListElement(): void
    {
        self::assertSame(
            '<ul class="ea-list ea-list-outline w-100" role="list" id="team-members" aria-label="Team members"></ul>',
            $this->render('<twig:ea:List variant="outline" class="w-100" id="team-members" aria-label="Team members" />')
        );
    }

    public function testListRendersItsItems(): void
    {
        self::assertSame(
            '<ul class="ea-list" role="list"><li class="ea-list-item"><div class="ea-list-item-content"><div class="ea-list-item-title">Item 1</div></div></li><li class="ea-list-item"><div class="ea-list-item-content"><div class="ea-list-item-title">Item 2</div></div></li></ul>',
            $this->render('<twig:ea:List><twig:ea:List:Item title="Item 1" /><twig:ea:List:Item title="Item 2" /></twig:ea:List>')
        );
    }

    public function testItemsCanUseLoopVariablesInTheirBlocks(): void
    {
        $html = $this->render(
            '<twig:ea:List>{% for item in items %}<twig:ea:List:Item title="{{ item }}"><twig:block name="actions">{{ item }} action</twig:block></twig:ea:List:Item>{% endfor %}</twig:ea:List>',
            ['items' => ['Item 1', 'Item 2']]
        );

        self::assertStringContainsString('<div class="ea-list-item-actions">Item 1 action</div>', $html);
        self::assertStringContainsString('<div class="ea-list-item-actions">Item 2 action</div>', $html);
    }

    public function testEmptyItemOnlyRendersItsContentWrapper(): void
    {
        self::assertSame(
            '<li class="ea-list-item"><div class="ea-list-item-content"></div></li>',
            $this->render('<twig:ea:List:Item />')
        );
    }

    public function testItemWithTitleAndDescription(): void
    {
        self::assertSame(
            '<li class="ea-list-item"><div class="ea-list-item-content"><div class="ea-list-item-title">Item 1</div><p class="ea-list-item-description">Description 1</p></div></li>',
            $this->render('<twig:ea:List:Item title="Item 1" description="Description 1" />')
        );
    }

    public function testItemTextPropsAreEscaped(): void
    {
        $html = $this->render('<twig:ea:List:Item title="{{ title }}" description="{{ description }}" />', [
            'title' => '<script>alert(1)</script>',
            'description' => '<b>Description</b>',
        ]);

        self::assertStringContainsString('<div class="ea-list-item-title">&lt;script&gt;alert(1)&lt;/script&gt;</div>', $html);
        self::assertStringContainsString('<p class="ea-list-item-description">&lt;b&gt;Description&lt;/b&gt;</p>', $html);
    }

    public function testItemTextPropsAcceptTranslatableMessages(): void
    {
        $html = $this->render('<twig:ea:List:Item href="/products/1" title="{{ title }}" description="{{ description }}" />', [
            'title' => new TranslatableMessage('action.edit', [], 'EasyAdminBundle'),
            'description' => new TranslatableMessage('action.delete', [], 'EasyAdminBundle'),
        ]);

        self::assertStringContainsString('<a href="/products/1" class="ea-list-item-link">Edit</a>', $html);
        self::assertStringContainsString('<p class="ea-list-item-description">Delete</p>', $html);
    }

    public function testItemWithIcon(): void
    {
        $crawler = $this->crawl('<twig:ea:List:Item icon="internal:user" title="Item 1" />');

        self::assertCount(1, $crawler->filter('li.ea-list-item > .ea-list-item-media:first-child > span.icon svg'));
    }

    public function testMediaBlockReplacesTheIcon(): void
    {
        self::assertSame(
            '<li class="ea-list-item"><div class="ea-list-item-media"><img src="/avatar.png" alt=""></div><div class="ea-list-item-content"><div class="ea-list-item-title">Item 1</div></div></li>',
            $this->render('<twig:ea:List:Item icon="internal:user" title="Item 1"><twig:block name="media"><img src="/avatar.png" alt=""></twig:block></twig:ea:List:Item>')
        );
    }

    public function testItemWithHrefMakesTheTitleALink(): void
    {
        self::assertSame(
            '<li class="ea-list-item ea-list-item-linked"><div class="ea-list-item-content"><div class="ea-list-item-title"><a href="/orders/1?tab=items&amp;page=2" class="ea-list-item-link">Item 1</a></div></div></li>',
            $this->render('<twig:ea:List:Item href="/orders/1?tab=items&page=2" title="Item 1" />')
        );
    }

    public function testItemWithHrefAndNoTitleIsNotALink(): void
    {
        self::assertSame(
            '<li class="ea-list-item"><div class="ea-list-item-content"><p class="ea-list-item-description">Description 1</p></div></li>',
            $this->render('<twig:ea:List:Item href="/orders/1" description="Description 1" />')
        );
    }

    public function testHrefIsEscaped(): void
    {
        $html = $this->render('<twig:ea:List:Item href="{{ url }}" title="Item 1" />', ['url' => '/search?q="><script>']);

        self::assertStringContainsString('href="/search?q=&quot;&gt;&lt;script&gt;"', $html);
    }

    public function testRichTitleAndDescriptionBlocks(): void
    {
        self::assertSame(
            '<li class="ea-list-item ea-list-item-linked"><div class="ea-list-item-content"><div class="ea-list-item-title"><a href="/users/1" class="ea-list-item-link">Item <strong>1</strong></a></div><p class="ea-list-item-description">Description <em>1</em></p></div></li>',
            $this->render('<twig:ea:List:Item href="/users/1" title="Ignored" description="Ignored"><twig:block name="title">Item <strong>1</strong></twig:block><twig:block name="description">Description <em>1</em></twig:block></twig:ea:List:Item>')
        );
    }

    public function testContentIsDisplayedBelowTheDescription(): void
    {
        self::assertSame(
            '<li class="ea-list-item"><div class="ea-list-item-content"><div class="ea-list-item-title">Item 1</div><p class="ea-list-item-description">Description 1</p><span class="tag">Tag 1</span></div></li>',
            $this->render('<twig:ea:List:Item title="Item 1" description="Description 1"><span class="tag">Tag 1</span></twig:ea:List:Item>')
        );
    }

    public function testActionsBlock(): void
    {
        self::assertSame(
            '<li class="ea-list-item"><div class="ea-list-item-content"><div class="ea-list-item-title">Item 1</div></div><div class="ea-list-item-actions"><button type="button">Action 1</button></div></li>',
            $this->render('<twig:ea:List:Item title="Item 1"><twig:block name="actions"><button type="button">Action 1</button></twig:block></twig:ea:List:Item>')
        );
    }

    public function testFormFieldsCanBeRenderedInTheActionsBlock(): void
    {
        $form = static::getContainer()->get('form.factory')
            ->createNamedBuilder('settings', options: ['csrf_protection' => false])
            ->add('enabled', CheckboxType::class)
            ->getForm();

        $html = $this->render(
            '<twig:ea:List:Item title="Item 1"><twig:block name="actions">{{ form_widget(form.enabled) }}</twig:block></twig:ea:List:Item>',
            ['form' => $form->createView()]
        );

        self::assertCount(1, (new Crawler($html))->filter('.ea-list-item-actions input[name="settings[enabled]"]'));
    }

    #[TestWith(['media'])]
    #[TestWith(['title'])]
    #[TestWith(['description'])]
    #[TestWith(['content'])]
    #[TestWith(['actions'])]
    public function testBlocksAreEvaluatedOnlyOnce(string $blockName): void
    {
        $evaluations = new \ArrayObject();

        $html = $this->render(
            sprintf('<twig:ea:List:Item><twig:block name="%s">{%% do evaluations.append(1) %%}Block contents</twig:block></twig:ea:List:Item>', $blockName),
            ['evaluations' => $evaluations]
        );

        self::assertStringContainsString('Block contents', $html);
        self::assertCount(1, $evaluations);
    }

    public function testExtraAttributesAreMergedIntoTheItemElement(): void
    {
        self::assertSame(
            '<li class="ea-list-item ea-list-item-linked unread" id="notification-1" data-id="1"><div class="ea-list-item-content"><div class="ea-list-item-title"><a href="/notifications/1" class="ea-list-item-link">Item 1</a></div></div></li>',
            $this->render('<twig:ea:List:Item href="/notifications/1" title="Item 1" class="unread" id="notification-1" data-id="1" />')
        );
    }

    private function render(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }

    private function crawl(string $template): Crawler
    {
        return new Crawler($this->render($template));
    }
}
