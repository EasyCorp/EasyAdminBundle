<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Component;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\AbstractFieldFunctionalTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Translation\TranslatableMessage;

/**
 * Rendering tests for the <twig:ea:Avatar> and <twig:ea:Avatar:Group> components.
 */
final class AvatarTest extends AbstractFieldFunctionalTestCase
{
    public function testAvatarWithNameDisplaysItsInitials(): void
    {
        self::assertSame(
            '<span class="ea-avatar ea-rounded-full" role="img" aria-label="María José Núñez"><span class="ea-avatar-initials">MN</span></span>',
            $this->render('<twig:ea:Avatar name="María José Núñez" />')
        );
    }

    public function testAvatarWithImageKeepsTheInitialsAsFallback(): void
    {
        self::assertSame(
            '<span class="ea-avatar ea-rounded-full" role="img" aria-label="Ada Lovelace"><span class="ea-avatar-initials">AL</span><img class="ea-avatar-image" src="https://example.com/ada.png" alt="" loading="lazy"></span>',
            $this->render('<twig:ea:Avatar name="Ada Lovelace" src="https://example.com/ada.png" />')
        );
    }

    public function testImageAttributesAreMergedIntoTheImage(): void
    {
        self::assertSame(
            '<span class="ea-avatar ea-rounded-full" role="img" aria-label="Ada Lovelace" id="author"><span class="ea-avatar-initials">AL</span><img class="ea-avatar-image grayscale" src="https://example.com/ada.png" alt="" loading="eager" referrerpolicy="no-referrer"></span>',
            $this->render('<twig:ea:Avatar name="Ada Lovelace" src="https://example.com/ada.png" id="author" image:class="grayscale" image:loading="eager" image:referrerpolicy="no-referrer" />')
        );
    }

    public function testAvatarWithoutNameIsHiddenFromAssistiveTechnologies(): void
    {
        $avatar = $this->renderAndCrawl('<twig:ea:Avatar src="https://example.com/ada.png" />')->filter('.ea-avatar');

        self::assertSame('true', $avatar->attr('aria-hidden'));
        self::assertNull($avatar->attr('role'));
        self::assertNull($avatar->attr('aria-label'));
    }

    public function testAvatarWithoutNameDisplaysTheDefaultIcon(): void
    {
        $avatar = $this->renderAndCrawl('<twig:ea:Avatar />')->filter('.ea-avatar');

        self::assertCount(1, $avatar->filter('.icon.ea-avatar-icon svg'));
        self::assertCount(0, $avatar->filter('.ea-avatar-initials'));
        self::assertCount(0, $avatar->filter('img'));
    }

    public function testAvatarWithCustomIcon(): void
    {
        $avatar = $this->renderAndCrawl('<twig:ea:Avatar icon="internal:gear" />')->filter('.ea-avatar');
        $gearIcon = $this->renderAndCrawl('<twig:ea:Icon name="internal:gear" />')->filter('svg');

        self::assertSame($gearIcon->outerHtml(), $avatar->filter('.ea-avatar-icon svg')->outerHtml());
    }

    public function testAvatarWithoutNameButWithAriaLabelIsAnImage(): void
    {
        $avatar = $this->renderAndCrawl('<twig:ea:Avatar aria-label="Unknown user" />')->filter('.ea-avatar');

        self::assertSame('img', $avatar->attr('role'));
        self::assertSame('Unknown user', $avatar->attr('aria-label'));
        self::assertNull($avatar->attr('aria-hidden'));
    }

    public function testAvatarWithoutNameButWithAriaLabelledbyIsAnImage(): void
    {
        $avatar = $this->renderAndCrawl('<twig:ea:Avatar aria-labelledby="author-name" />')->filter('.ea-avatar');

        self::assertSame('img', $avatar->attr('role'));
        self::assertNull($avatar->attr('aria-label'));
        self::assertNull($avatar->attr('aria-hidden'));
    }

    #[DataProvider('provideBlankLabels')]
    public function testBlankLabelsDontReplaceTheName(string $template): void
    {
        $this->assertSame(
            '<span class="ea-avatar ea-rounded-full" role="img" aria-label="Ada Lovelace"><span class="ea-avatar-initials">AL</span></span>',
            $this->render($template, ['label' => null])
        );
    }

    public static function provideBlankLabels(): iterable
    {
        yield 'empty aria-label' => ['<twig:ea:Avatar name="Ada Lovelace" aria-label="" />'];
        yield 'whitespace aria-label' => ['<twig:ea:Avatar name="Ada Lovelace" aria-label="  " />'];
        yield 'null aria-label' => ['<twig:ea:Avatar name="Ada Lovelace" :aria-label="label" />'];
        yield 'valueless aria-label' => ['<twig:ea:Avatar name="Ada Lovelace" aria-label />'];
        yield 'empty aria-labelledby' => ['<twig:ea:Avatar name="Ada Lovelace" aria-labelledby="" />'];
    }

    public function testAvatarWithoutNameAndWithBlankLabelIsHiddenFromAssistiveTechnologies(): void
    {
        $avatar = $this->renderAndCrawl('<twig:ea:Avatar aria-label="" />')->filter('.ea-avatar');

        self::assertSame('true', $avatar->attr('aria-hidden'));
        self::assertNull($avatar->attr('role'));
        self::assertNull($avatar->attr('aria-label'));
    }

    public function testNullIconDisplaysTheDefaultIcon(): void
    {
        $avatar = $this->renderAndCrawl('<twig:ea:Avatar icon="{{ icon }}" />', ['icon' => null])->filter('.ea-avatar');
        $userIcon = $this->renderAndCrawl('<twig:ea:Avatar />')->filter('.ea-avatar');

        self::assertSame($userIcon->filter('svg')->outerHtml(), $avatar->filter('.ea-avatar-icon svg')->outerHtml());
    }

    public function testBlankImageUrlIsIgnored(): void
    {
        self::assertSame(
            '<span class="ea-avatar ea-rounded-full" role="img" aria-label="Ada Lovelace"><span class="ea-avatar-initials">AL</span></span>',
            $this->render('<twig:ea:Avatar name="Ada Lovelace" src=" " />')
        );
        self::assertSame(
            '<span class="ea-avatar ea-rounded-full" role="img" aria-label="Ada Lovelace"><span class="ea-avatar-initials">AL</span></span>',
            $this->render('<twig:ea:Avatar name="Ada Lovelace" src="{{ src }}" />', ['src' => null])
        );
    }

    public function testTranslatableNameIsTranslated(): void
    {
        $avatar = $this->renderAndCrawl('<twig:ea:Avatar name="{{ name }}" />', ['name' => new TranslatableMessage('page_title.dashboard', [], 'EasyAdminBundle')])->filter('.ea-avatar');

        self::assertSame('Dashboard', $avatar->attr('aria-label'));
        self::assertSame('D', $avatar->filter('.ea-avatar-initials')->text());
    }

    public function testTranslatableInitialsAreTranslated(): void
    {
        $avatar = $this->renderAndCrawl('<twig:ea:Avatar name="3 more users" initials="{{ initials }}" />', ['initials' => new TranslatableMessage('+%count%', ['%count%' => 3])])->filter('.ea-avatar');

        self::assertSame('+3', $avatar->filter('.ea-avatar-initials')->text());
    }

    public function testStringableNameIsAccepted(): void
    {
        $name = new class {
            public function __toString(): string
            {
                return 'Ada Lovelace';
            }
        };

        self::assertSame('Ada Lovelace', $this->renderAndCrawl('<twig:ea:Avatar name="{{ name }}" />', ['name' => $name])->filter('.ea-avatar')->attr('aria-label'));
    }

    public function testExplicitInitialsWinOverTheName(): void
    {
        self::assertSame(
            '<span class="ea-avatar ea-rounded-full" role="img" aria-label="3 more users"><span class="ea-avatar-initials">+3</span></span>',
            $this->render('<twig:ea:Avatar name="3 more users" initials="+3" />')
        );
    }

    public function testSizeAndRadius(): void
    {
        self::assertSame(
            '<span class="ea-avatar ea-avatar-lg ea-rounded-md" role="img" aria-label="Acme"><span class="ea-avatar-initials">A</span></span>',
            $this->render('<twig:ea:Avatar name="Acme" size="lg" radius="md" />')
        );
    }

    public function testExtraAttributesAreMergedIntoTheRootElement(): void
    {
        self::assertSame(
            '<span class="ea-avatar ea-rounded-full me-2" role="img" aria-label="Ada Lovelace" id="author-avatar" title="Ada Lovelace"><span class="ea-avatar-initials">AL</span></span>',
            $this->render('<twig:ea:Avatar name="Ada Lovelace" class="me-2" id="author-avatar" title="Ada Lovelace" />')
        );
    }

    public function testTextPropsAreEscaped(): void
    {
        $html = $this->render('<twig:ea:Avatar name="{{ name }}" src="{{ src }}" initials="{{ initials }}" />', [
            'name' => '<b>Ada</b> "Lovelace"',
            'src' => 'https://example.com/a.png" data-injected="1',
            'initials' => '<i>',
        ]);
        $avatar = (new Crawler('<body>'.$html.'</body>'))->filter('.ea-avatar');

        self::assertStringNotContainsString('<b>', $html);
        self::assertStringNotContainsString('<i>', $html);
        self::assertSame('<b>Ada</b> "Lovelace"', $avatar->attr('aria-label'));
        self::assertSame('<i>', $avatar->filter('.ea-avatar-initials')->text());
        self::assertSame('https://example.com/a.png" data-injected="1', $avatar->filter('img')->attr('src'));
        self::assertNull($avatar->filter('img')->attr('data-injected'));
    }

    public function testGroup(): void
    {
        self::assertSame(
            '<div class="ea-avatar-group" role="group" aria-label="Team members"><span class="ea-avatar ea-rounded-full" role="img" aria-label="Ada Lovelace"><span class="ea-avatar-initials">AL</span></span><span class="ea-avatar ea-rounded-full" role="img" aria-label="3 more users"><span class="ea-avatar-initials">+3</span></span></div>',
            $this->render('<twig:ea:Avatar:Group aria-label="Team members"><twig:ea:Avatar name="Ada Lovelace" /><twig:ea:Avatar name="3 more users" initials="+3" /></twig:ea:Avatar:Group>')
        );
    }

    public function testGroupWithAvatarsCreatedInALoop(): void
    {
        $template = <<<'TWIG'
            {% set hidden_members = members|length - 2 %}
            <twig:ea:Avatar:Group>
                {% for member in members|slice(0, 2) %}
                    <twig:ea:Avatar name="{{ member }}"/>
                {% endfor %}
                {% if hidden_members > 0 %}
                    <twig:ea:Avatar initials="+{{ hidden_members }}"
                        name="{{ hidden_members }} more members"/>
                {% endif %}
            </twig:ea:Avatar:Group>
            TWIG;
        $avatars = $this->renderAndCrawl($template, ['members' => ['User 1', 'User 2', 'User 3', 'User 4']])->filter('.ea-avatar-group > .ea-avatar');

        self::assertSame(['User 1', 'User 2', '2 more members'], $avatars->each(static fn (Crawler $avatar): ?string => $avatar->attr('aria-label')));
        self::assertSame(['U1', 'U2', '+2'], $avatars->each(static fn (Crawler $avatar): string => $avatar->text()));
    }

    public function testGroupSize(): void
    {
        self::assertSame('ea-avatar-group ea-avatar-group-sm', $this->renderAndCrawl('<twig:ea:Avatar:Group size="sm" />')->filter('div')->attr('class'));
        self::assertSame('ea-avatar-group ea-avatar-group-lg', $this->renderAndCrawl('<twig:ea:Avatar:Group size="{{ enum(\'EasyCorp\\\\Bundle\\\\EasyAdminBundle\\\\Twig\\\\Component\\\\Option\\\\Size\').Large }}" />')->filter('div')->attr('class'));
        self::assertSame('ea-avatar-group ea-avatar-group-md', $this->renderAndCrawl('<twig:ea:Avatar:Group size="md" />')->filter('div')->attr('class'));
    }

    public function testGroupWithoutSizeOrWithUnknownSizeKeepsTheSizeOfEachAvatar(): void
    {
        self::assertSame('ea-avatar-group', $this->renderAndCrawl('<twig:ea:Avatar:Group />')->filter('div')->attr('class'));
        self::assertSame('ea-avatar-group', $this->renderAndCrawl('<twig:ea:Avatar:Group size="xl" />')->filter('div')->attr('class'));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context = []): string
    {
        return trim(static::getContainer()->get('twig')->createTemplate($template)->render($context));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderAndCrawl(string $template, array $context = []): Crawler
    {
        return new Crawler('<body>'.$this->render($template, $context).'</body>');
    }
}
