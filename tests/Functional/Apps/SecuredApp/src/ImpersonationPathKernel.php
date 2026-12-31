<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp;

use Composer\InstalledVersions;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * SecuredApp that only switches users in a dedicated path and with a valid CSRF token.
 * These options require SecurityBundle 8.2 or higher.
 */
class ImpersonationPathKernel extends Kernel
{
    public static function isSupported(): bool
    {
        // don't check the Symfony version of the kernel, because each Symfony package can have a different version
        return version_compare(InstalledVersions::getVersion('symfony/security-bundle'), '8.2', '>=');
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/com.github.easycorp.easyadmin/tests/secured_impersonation_path/var/'.$this->environment.'/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/com.github.easycorp.easyadmin/tests/secured_impersonation_path/var/'.$this->environment.'/log';
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);

        $routes->add('switch_user', '/admin/switch-user');
    }

    protected function configureContainer(ContainerBuilder $containerBuilder, LoaderInterface $loader): void
    {
        parent::configureContainer($containerBuilder, $loader);

        $containerBuilder->loadFromExtension('security', [
            'firewalls' => [
                'admin' => [
                    'switch_user' => ['path' => 'switch_user', 'enable_csrf' => true],
                ],
            ],
        ]);
    }
}
