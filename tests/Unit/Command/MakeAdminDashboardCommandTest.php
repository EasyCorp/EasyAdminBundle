<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Command;

use EasyCorp\Bundle\EasyAdminBundle\Command\MakeAdminDashboardCommand;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\DashboardControllerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Maker\ClassMaker;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Router\Fixtures\SameRouteNameFirstDashboardController;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

final class MakeAdminDashboardCommandTest extends KernelTestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir().'/easyadmin_'.bin2hex(random_bytes(8));
        (new Filesystem())->mkdir($this->projectDir);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->projectDir);

        parent::tearDown();
    }

    public function testFirstDashboardUsesTheDefaultRoute(): void
    {
        $commandTester = $this->createCommandTester([]);
        $commandTester->execute([], ['interactive' => false]);

        $code = $this->getGeneratedCode('src/Controller/Admin/DashboardController.php');
        $this->assertStringContainsString('namespace App\Controller\Admin;', $code);
        $this->assertStringContainsString("#[AdminDashboard(routePath: '/admin', routeName: 'admin')]", $code);
    }

    public function testFirstDashboardDoesNotAskForTheRoute(): void
    {
        $commandTester = $this->createCommandTester([]);
        $commandTester->setInputs(['SupportDashboardController', '']);
        $commandTester->execute([]);

        $this->assertStringNotContainsString('Route path', $commandTester->getDisplay());
        $this->assertStringContainsString("routePath: '/admin', routeName: 'admin'", $this->getGeneratedCode('src/Controller/Admin/SupportDashboardController.php'));
    }

    #[TestWith(['DashboardController', '/admin-2', 'admin_2'])]
    #[TestWith(['AdminDashboardController', '/admin-2', 'admin_2'])]
    #[TestWith(['CustomerSupportDashboardController', '/admin-customer-support', 'admin_customer_support'])]
    public function testNextDashboardsGetAnotherDefaultRoute(string $className, string $expectedPath, string $expectedName): void
    {
        $commandTester = $this->createCommandTester([new SameRouteNameFirstDashboardController()]);
        $commandTester->setInputs([$className, '', '', '']);
        $commandTester->execute([]);

        $this->assertStringContainsString(sprintf("routePath: '%s', routeName: '%s'", $expectedPath, $expectedName), $this->getGeneratedCode('src/Controller/Admin/'.$className.'.php'));
    }

    public function testNextDashboardWithoutInteraction(): void
    {
        $commandTester = $this->createCommandTester([new SameRouteNameFirstDashboardController()]);
        $commandTester->execute([], ['interactive' => false]);

        $this->assertStringContainsString("routePath: '/admin-2', routeName: 'admin_2'", $this->getGeneratedCode('src/Controller/Admin/DashboardController.php'));
    }

    #[TestWith(["/it's", 'route path is not valid'])]
    #[TestWith(['/admin/{id', 'route path is not valid'])]
    #[TestWith(['/admin/{id}/{id}', 'cannot reference variable name "id" more than once'])]
    #[TestWith(['/admin/{123}', 'cannot start with a digit'])]
    #[TestWith(['/admin/{entityId}', 'cannot reference variable name "entityId" more than once'])]
    #[TestWith(['/admin/', 'route path is already used'])]
    public function testInvalidRoutePathsAreRejected(string $routePath, string $expectedError): void
    {
        $commandTester = $this->createCommandTester([new SameRouteNameFirstDashboardController()]);
        $commandTester->setInputs(['', '', $routePath, '/{_locale}/support', 'support']);
        $commandTester->execute([]);

        $this->assertStringContainsString($expectedError, preg_replace('/\s+/', ' ', $commandTester->getDisplay()));
        $this->assertStringContainsString("routePath: '/{_locale}/support', routeName: 'support'", $this->getGeneratedCode('src/Controller/Admin/DashboardController.php'));
    }

    #[TestWith(["it's", 'route name is not valid'])]
    #[TestWith(['admin', 'route name is already used'])]
    public function testInvalidRouteNamesAreRejected(string $routeName, string $expectedError): void
    {
        $commandTester = $this->createCommandTester([new SameRouteNameFirstDashboardController()]);
        $commandTester->setInputs(['', '', '/support', $routeName, 'support']);
        $commandTester->execute([]);

        $this->assertStringContainsString($expectedError, preg_replace('/\s+/', ' ', $commandTester->getDisplay()));
        $this->assertStringContainsString("routePath: '/support', routeName: 'support'", $this->getGeneratedCode('src/Controller/Admin/DashboardController.php'));
    }

    #[TestWith([null, 'src/App/Controller', 'App\App\Controller'])]
    #[TestWith([['App\\' => 'src/'], 'src', 'App'])]
    #[TestWith([['App\\' => 'src/'], 'src/App/Controller', 'App\App\Controller'])]
    #[TestWith([['App\\' => 'src/App/'], 'src/App/Controller', 'App\Controller'])]
    #[TestWith([['App\\' => 'src/', 'Acme\\' => ['lib/', './src/Acme']], 'src/Acme/Admin', 'Acme\Admin'])]
    #[TestWith([['App\\' => 'src/'], 'srcs/admin', 'Srcs\Admin'])]
    #[TestWith([['App\\' => 'src/'], 'src\Controller\Admin', 'App\Controller\Admin'])]
    #[TestWith([['App\\' => 'src/'], 'src//Controller/Admin/', 'App\Controller\Admin'])]
    #[TestWith([['App\\' => 'src/'], './src/Controller/Admin', 'App\Controller\Admin'])]
    #[TestWith([['App\\' => 'src/'], '.\src\.\Controller\Admin\.', 'App\Controller\Admin'])]
    public function testNamespace(?array $psr4Mapping, string $dir, string $expectedNamespace): void
    {
        if (null !== $psr4Mapping) {
            file_put_contents($this->projectDir.'/composer.json', json_encode(['autoload' => ['psr-4' => $psr4Mapping]]));
        }

        $commandTester = $this->createCommandTester([]);
        $commandTester->setInputs(['', $dir]);
        $commandTester->execute([]);

        $this->assertStringContainsString(sprintf('namespace %s;', $expectedNamespace), $this->getGeneratedCode(str_replace('\\', '/', $dir).'/DashboardController.php'));
    }

    /**
     * @param DashboardControllerInterface[] $dashboardControllers
     */
    private function createCommandTester(array $dashboardControllers): CommandTester
    {
        $classMaker = new ClassMaker(self::bootKernel(), $this->projectDir);

        return new CommandTester(new MakeAdminDashboardCommand($classMaker, $this->projectDir, null, $dashboardControllers));
    }

    private function getGeneratedCode(string $relativePath): string
    {
        return (string) file_get_contents($this->projectDir.'/'.$relativePath);
    }
}
