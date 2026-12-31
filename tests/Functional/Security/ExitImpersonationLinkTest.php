<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\CategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\UserMenuDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Kernel;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class ExitImpersonationLinkTest extends AbstractCrudTestCase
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
        return UserMenuDashboardController::class;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->followRedirects();
        $this->client->loginUser(new InMemoryUser('super_admin', '1234', ['ROLE_SUPER_ADMIN']), 'admin');
    }

    public function testExitLinkStopsTheImpersonation(): void
    {
        $crawler = $this->client->request('GET', $this->generateIndexUrl().'?_want_to_be_this_user=admin');

        static::assertResponseIsSuccessful();
        static::assertSelectorExists('.user-menu-wrapper.user-is-impersonated');

        $exitLink = $crawler->filter('.user-menu-wrapper a[href*="_exit"]')->first();
        static::assertStringEndsWith('?_want_to_be_this_user=_exit', $exitLink->attr('href'));

        $this->client->click($exitLink->link());

        static::assertResponseIsSuccessful();
        static::assertSelectorNotExists('.user-menu-wrapper.user-is-impersonated');
    }

    public function testExitLinkIsNotDisplayedWhenNotImpersonating(): void
    {
        $this->client->request('GET', $this->generateIndexUrl());

        static::assertResponseIsSuccessful();
        static::assertSelectorNotExists('.user-menu-wrapper.user-is-impersonated');
        static::assertSelectorNotExists('a[href*="_exit"]');
    }
}
