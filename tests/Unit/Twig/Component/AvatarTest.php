<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Twig\Component;

use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Avatar;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Radius;
use EasyCorp\Bundle\EasyAdminBundle\Twig\Component\Option\Size;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Translation\TranslatableMessage;

final class AvatarTest extends TestCase
{
    public function testMountDefaults(): void
    {
        $avatar = new Avatar(new IdentityTranslator());
        $avatar->mount();

        $this->assertSame(Size::Medium, $avatar->size);
        $this->assertSame(Radius::Full, $avatar->radius);
        $this->assertSame('ea-avatar ea-rounded-full', $avatar->getDefaultCssClass());
    }

    #[TestWith(['sm', Size::Small])]
    #[TestWith(['md', Size::Medium])]
    #[TestWith(['lg', Size::Large])]
    #[TestWith(['xl', Size::Medium])]
    public function testMountSize(string $size, Size $expectedSize): void
    {
        $avatar = new Avatar(new IdentityTranslator());
        $avatar->mount(size: $size);

        $this->assertSame($expectedSize, $avatar->size);
    }

    #[TestWith(['none', Radius::None])]
    #[TestWith(['md', Radius::Medium])]
    #[TestWith(['full', Radius::Full])]
    #[TestWith(['circle', Radius::Full])]
    public function testMountRadius(string $radius, Radius $expectedRadius): void
    {
        $avatar = new Avatar(new IdentityTranslator());
        $avatar->mount(radius: $radius);

        $this->assertSame($expectedRadius, $avatar->radius);
    }

    public function testMountWithEnums(): void
    {
        $avatar = new Avatar(new IdentityTranslator());
        $avatar->mount(Size::Large, Radius::Small);

        $this->assertSame('ea-avatar ea-avatar-lg ea-rounded-sm', $avatar->getDefaultCssClass());
    }

    #[DataProvider('provideNames')]
    public function testInitialsOfTheName(?string $name, string $expectedInitials): void
    {
        $avatar = new Avatar(new IdentityTranslator());
        $avatar->name = $name;

        $this->assertSame($expectedInitials, $avatar->getDisplayedInitials());
    }

    public static function provideNames(): iterable
    {
        yield 'two words' => ['Ada Lovelace', 'AL'];
        yield 'first and last word' => ['María José Núñez', 'MN'];
        yield 'one word' => ['javier', 'J'];
        yield 'lowercase multibyte letters' => ['élodie ñúñez', 'ÉÑ'];
        yield 'extra whitespace' => ["  Grace \t Hopper  ", 'GH'];
        yield 'words that start with symbols' => ['(Acme) Inc.', 'AI'];
        yield 'words without letters' => ['Research & Development', 'RD'];
        yield 'digits' => ['3M Company', '3C'];
        yield 'non-Latin scripts' => ['Дмитрий Иванов', 'ДИ'];
        yield 'combining marks' => ["e\u{0301}lodie Smith", "E\u{0301}S"];
        yield 'decomposed Hangul syllables' => ["\u{1112}\u{1161}\u{11AB}\u{1100}\u{1173}\u{11AF} Kim", "\u{1112}\u{1161}\u{11AB}K"];
        yield 'hyphenated words' => ['Jean-Luc Picard', 'JP'];
        yield 'particles' => ['Ludwig van Beethoven', 'LB'];
        yield 'email' => ['ada.lovelace@example.com', 'A'];
        yield 'emoji' => ['🚀 Rocket Team', 'RT'];
        yield 'scripts without case' => ['山田 太郎', '山太'];
        yield 'letters that uppercase to several letters' => ['ßtraße Ölmann', 'ßÖ'];
        yield 'no letters' => ['- & -', ''];
        yield 'empty name' => ['', ''];
        yield 'null name' => [null, ''];
    }

    public function testExplicitInitialsWinOverTheName(): void
    {
        $avatar = new Avatar(new IdentityTranslator());
        $avatar->name = '3 more users';
        $avatar->initials = ' +3 ';

        $this->assertSame('+3', $avatar->getDisplayedInitials());
    }

    public function testBlankInitialsUseTheName(): void
    {
        $avatar = new Avatar(new IdentityTranslator());
        $avatar->name = 'Ada Lovelace';
        $avatar->initials = '  ';

        $this->assertSame('AL', $avatar->getDisplayedInitials());
    }

    #[TestWith([null, null])]
    #[TestWith(['', null])]
    #[TestWith(['   ', null])]
    #[TestWith([' Ada Lovelace ', 'Ada Lovelace'])]
    public function testAccessibleName(?string $name, ?string $expectedAccessibleName): void
    {
        $avatar = new Avatar(new IdentityTranslator());
        $avatar->name = $name;

        $this->assertSame($expectedAccessibleName, $avatar->getAccessibleName());
    }

    public function testMountTranslatesTranslatableNameAndInitials(): void
    {
        $avatar = new Avatar(new IdentityTranslator());
        $avatar->mount(name: new TranslatableMessage('%team% team', ['%team%' => 'Marketing']), initials: new TranslatableMessage('+%count%', ['%count%' => 3]));

        $this->assertSame('Marketing team', $avatar->name);
        $this->assertSame('+3', $avatar->getDisplayedInitials());
    }
}
