<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\HiddenAvatarDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use PHPUnit\Framework\Attributes\TestWith;

final class HiddenUserAvatarTest extends AbstractCrudTestCase
{
    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return CategoryCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return HiddenAvatarDashboardController::class;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->followRedirects();
        $this->client->setServerParameters(['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => '1234']);
    }

    public function testAvatarIsHiddenInTheWholePage(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl());

        static::assertResponseIsSuccessful();
        static::assertStringNotContainsString('https://example.com/avatar.png', $crawler->html());

        // the responsive header and the desktop header render the same dropdown
        $userDetails = $crawler->filter('.dropdown-user-details');
        static::assertCount(2, $userDetails);
        static::assertCount(0, $userDetails->filter('.user-avatar'));
        static::assertSame('Custom User Name', $userDetails->filter('.user-name')->text());

        $desktopButton = $crawler->filter('.content-top .user-details');
        static::assertCount(1, $desktopButton);
        static::assertCount(0, $desktopButton->filter('.user-avatar'));
        static::assertSame('Custom User Name', $desktopButton->text());

        static::assertCount(1, $crawler->filter('.responsive-header .user-details .user-avatar svg'));
    }

    #[TestWith([['hide_user_name' => '1'], 'Custom User Name'], 'hidden name')]
    #[TestWith([['user_name' => ''], 'Unnamed User'], 'empty name')]
    #[TestWith([['user_name' => '  '], 'Unnamed User'], 'blank name')]
    public function testDesktopButtonShowsGenericIconWhenThereIsNoNameToShow(array $query, string $expectedButtonLabel): void
    {
        $url = $this->generateIndexUrl();
        $crawler = $this->client->request('GET', $url.(str_contains($url, '?') ? '&' : '?').http_build_query($query));

        static::assertResponseIsSuccessful();
        static::assertStringNotContainsString('https://example.com/avatar.png', $crawler->html());
        static::assertCount(1, $crawler->filter('.content-top .user-details .user-avatar svg'));
        static::assertSame($expectedButtonLabel, $crawler->filter('.content-top .user-details')->attr('aria-label'));
        static::assertCount(0, $crawler->filter('.dropdown-user-details .user-avatar'));
    }
}
