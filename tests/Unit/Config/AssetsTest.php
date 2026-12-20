<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Config;

use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\IconSet;
use PHPUnit\Framework\TestCase;

final class AssetsTest extends TestCase
{
    public function testDefaultIconSet(): void
    {
        $assetsConfig = Assets::new();

        $this->assertSame(IconSet::FontAwesome, $assetsConfig->getAsDto()->getIconSet());
        $this->assertSame('', $assetsConfig->getAsDto()->getDefaultIconPrefix());
    }

    public function testCustomIconSet(): void
    {
        $assetsConfig = Assets::new();
        $assetsConfig->useCustomIconSet();

        $this->assertSame(IconSet::Custom, $assetsConfig->getAsDto()->getIconSet());
        $this->assertSame('', $assetsConfig->getAsDto()->getDefaultIconPrefix());
    }

    public function testCustomIconSetWithDefaultPrefix(): void
    {
        $assetsConfig = Assets::new();
        $assetsConfig->useCustomIconSet('some-prefix');

        $this->assertSame(IconSet::Custom, $assetsConfig->getAsDto()->getIconSet());
        $this->assertSame('some-prefix', $assetsConfig->getAsDto()->getDefaultIconPrefix());
    }

    public function testAddRepriseEntryThrowsWhenRepriseNotInstalled(): void
    {
        // Symfony Reprise is not a dependency of this package, so the guard must throw.
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('composer require symfony/reprise');

        Assets::new()->addRepriseEntry('admin');
    }
}
