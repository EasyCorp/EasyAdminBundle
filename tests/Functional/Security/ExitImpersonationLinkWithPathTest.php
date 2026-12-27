<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Security;

use EasyCorp\Bundle\EasyAdminBundle\Test\AbstractCrudTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\Impersonation\ImpersonationCategoryCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\UserMenuDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\ImpersonationPathKernel;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class ExitImpersonationLinkWithPathTest extends AbstractCrudTestCase
{
    protected static function getKernelClass(): string
    {
        return ImpersonationPathKernel::class;
    }

    protected function getControllerFqcn(): string
    {
        return ImpersonationCategoryCrudController::class;
    }

    protected function getDashboardFqcn(): string
    {
        return UserMenuDashboardController::class;
    }

    protected function setUp(): void
    {
        if (!ImpersonationPathKernel::isSupported()) {
            $this->markTestSkipped('The "path" and "enable_csrf" options of "switch_user" require SecurityBundle 8.2 or higher.');
        }

        parent::setUp();
        $this->client->followRedirects();
        $this->client->loginUser(new InMemoryUser('super_admin', '1234', ['ROLE_SUPER_ADMIN']), 'admin');
    }

    public function testExitLinkStopsTheImpersonation(): void
    {
        $indexUrl = $this->generateIndexUrl().'?page=1';
        $crawler = $this->client->request('GET', $indexUrl);
        $crawler = $this->client->click($crawler->filter('a.action-impersonate')->link());

        static::assertResponseIsSuccessful();
        static::assertSelectorExists('.user-menu-wrapper.user-is-impersonated');

        $exitLink = $crawler->filter('.user-menu-wrapper a[href*="_exit"]')->first();
        static::assertStringStartsWith('/admin/switch-user?', $exitLink->attr('href'));
        static::assertStringContainsString('_want_to_be_this_user=_exit', $exitLink->attr('href'));
        static::assertStringContainsString('_csrf_token=', $exitLink->attr('href'));

        $this->client->click($exitLink->link());

        static::assertResponseIsSuccessful();
        static::assertSelectorNotExists('.user-menu-wrapper.user-is-impersonated');
        static::assertStringEndsWith($indexUrl, $this->client->getRequest()->getUri());
    }
}
