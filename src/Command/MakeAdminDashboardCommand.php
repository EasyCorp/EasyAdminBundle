<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Command;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\DashboardControllerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Maker\ClassMaker;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;
use function Symfony\Component\String\u;

/**
 * Generates the PHP class needed to define a Dashboard controller.
 *
 * @author Javier Eguiluz <javier.eguiluz@gmail.com>
 */
#[AsCommand(
    name: 'make:admin:dashboard',
    description: 'Creates a new EasyAdmin Dashboard class',
)]
class MakeAdminDashboardCommand extends Command
{
    /**
     * @param iterable<DashboardControllerInterface>|null $dashboardControllers
     */
    public function __construct(
        private readonly ClassMaker $classMaker,
        private readonly string $projectDir,
        ?string $name = null,
        private readonly ?iterable $dashboardControllers = null,
        private readonly ?RouterInterface $router = null,
    ) {
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this
            ->setHelp($this->getCommandHelp())
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $fs = new Filesystem();

        $controllerClassName = $io->ask(
            'Which class name do you prefer for your Dashboard controller?',
            'DashboardController',
            static fn (string $className): string => u($className)->ensureEnd('Controller')->toString()
        );

        $projectDir = $this->projectDir;
        $controllerDir = $io->ask(
            sprintf('In which directory of your project do you want to generate "%s"?', $controllerClassName),
            'src/Controller/Admin/',
            static function (string $selectedDir) use ($fs, $projectDir): string {
                $relativeDir = u($selectedDir)->trimPrefix($projectDir.\DIRECTORY_SEPARATOR)->replaceMatches('#[/\\\\]+#', '/')->replaceMatches('#(?<=^|/)\.(/|$)#', '')->trim('/')->toString();
                if (str_contains($relativeDir, '..')) {
                    throw new \RuntimeException(sprintf('The given directory path can\'t contain ".." and must be relative to the project directory (which is "%s")', $projectDir));
                }

                $absoluteDir = $projectDir.\DIRECTORY_SEPARATOR.$relativeDir;
                $fs->mkdir($absoluteDir);

                if (!$fs->exists($absoluteDir)) {
                    throw new \RuntimeException("The given directory does not exist and couldn't be created. Type in the path of an existing directory relative to your project root (e.g. src/Controller/Admin/)");
                }

                return $relativeDir;
            }
        );

        $controllerFilePath = sprintf('%s/%s.php', u($controllerDir)->ensureStart($projectDir.\DIRECTORY_SEPARATOR), $controllerClassName);
        if ($fs->exists($controllerFilePath)) {
            throw new \RuntimeException(sprintf('The "%s.php" file already exists in the given "%s" directory. Use a different controller name or generate it in a different directory.', $controllerClassName, $controllerDir));
        }

        [$routePath, $routeName] = $this->getRoutePathAndName($io, $controllerClassName);

        $generatedFilePath = $this->classMaker->make(sprintf('%s/%s.php', $controllerDir, $controllerClassName), 'dashboard.tpl', [
            'namespace' => $this->guessNamespace($controllerDir),
            'route_path' => $routePath,
            'route_name' => $routeName,
            'site_title' => $this->getSiteTitle($this->projectDir),
        ]);

        $io = new SymfonyStyle($input, $output);
        $io->success('Your dashboard class has been successfully generated.');
        $io->text('Next steps:');
        $io->listing([
            sprintf('Open "%s" in your browser to see your Dashboard (its route name is "%s")', $routePath, $routeName),
            sprintf('Configure your Dashboard at "%s"', $generatedFilePath),
            'Run "make:admin:crud" to generate CRUD controllers and link them from the Dashboard.',
            'Run "easyadmin:ai:install" to teach your AI coding agent how to use EasyAdmin.',
        ]);

        return Command::SUCCESS;
    }

    private function guessNamespace(string $controllerDir): string
    {
        $namespace = null;
        $longestPathLength = -1;
        foreach ($this->getPsr4Mapping() as $prefix => $paths) {
            foreach ((array) $paths as $path) {
                $path = u($path)->trimPrefix('./')->trim('/')->toString();
                $pathLength = \strlen($path);
                if ($pathLength <= $longestPathLength || ('' !== $path && !str_starts_with($controllerDir.'/', $path.'/'))) {
                    continue;
                }

                $longestPathLength = $pathLength;
                $namespace = trim($prefix.str_replace('/', '\\', trim(substr($controllerDir, $pathLength), '/')), '\\');
            }
        }

        return $namespace
            ?? u($controllerDir)->replace('/', ' ')->replace('\\', ' ')->title(true)->replace(' ', '\\')->trimEnd('\\')->toString();
    }

    /**
     * @return array<string, string|string[]>
     */
    private function getPsr4Mapping(): array
    {
        $composerJsonPath = $this->projectDir.'/composer.json';
        $composerConfig = is_file($composerJsonPath) ? json_decode((string) file_get_contents($composerJsonPath), true) : null;

        return $composerConfig['autoload']['psr-4'] ?? ['App\\' => 'src/'];
    }

    /**
     * @return array{string, string}
     */
    private function getRoutePathAndName(SymfonyStyle $io, string $controllerClassName): array
    {
        $usedRoutePaths = [];
        $usedRouteNames = [];
        $hasDashboards = false;
        foreach ($this->dashboardControllers ?? [] as $dashboardController) {
            $hasDashboards = true;
            $attribute = ((new \ReflectionClass($dashboardController))->getAttributes(AdminDashboard::class)[0] ?? null)?->newInstance();
            if (null !== $attribute?->routePath) {
                $usedRoutePaths[] = $this->normalizeRoutePath($attribute->routePath);
            }
            if (null !== $attribute?->routeName) {
                $usedRouteNames[] = $attribute->routeName;
            }
        }

        if (!$hasDashboards) {
            return ['/admin', 'admin'];
        }

        foreach ($this->router?->getRouteCollection() ?? [] as $existingRouteName => $existingRoute) {
            $usedRoutePaths[] = $this->normalizeRoutePath($existingRoute->getPath());
            $usedRouteNames[] = $existingRouteName;
        }

        [$defaultRoutePath, $defaultRouteName] = $this->getAvailableRoutePathAndName($controllerClassName, $usedRoutePaths, $usedRouteNames);

        $io->text('Your application already has other dashboards, so this one needs a different route.');

        $routePath = $io->ask('Route path of the Dashboard', $defaultRoutePath, function (string $routePath) use ($usedRoutePaths): string {
            $routePath = $this->normalizeRoutePath($routePath);
            if (1 !== preg_match('#^/(?:[a-zA-Z0-9_./-]|\{\w+\})*$#D', $routePath)) {
                throw new \RuntimeException(sprintf('The "%s" route path is not valid. It can only contain letters, numbers, slashes, dashes, underscores, dots, and placeholders (e.g. "/{_locale}/admin").', $routePath));
            }
            if (\in_array($routePath, $usedRoutePaths, true)) {
                throw new \RuntimeException(sprintf('The "%s" route path is already used by another route. Type in a different path.', $routePath));
            }

            // the routes of the CRUD actions add '{entityId}' to the path of the dashboard, so
            // compile the longest path to detect invalid and repeated placeholders
            (new Route(rtrim($routePath, '/').'/{entityId}'))->compile();

            return $routePath;
        });

        $routeName = $io->ask('Route name of the Dashboard', $defaultRouteName, function (string $routeName) use ($usedRouteNames): string {
            if (1 !== preg_match('/^[a-zA-Z0-9_.-]+$/D', $routeName)) {
                throw new \RuntimeException(sprintf('The "%s" route name is not valid. It can only contain letters, numbers, dashes, underscores, and dots.', $routeName));
            }
            if (!$this->isRouteNameAvailable($routeName, $usedRouteNames)) {
                throw new \RuntimeException(sprintf('The "%1$s" route name is already used by another route or there are routes whose names start with "%1$s_", like the ones generated for this dashboard. Type in a different name.', $routeName));
            }

            return $routeName;
        });

        return [$routePath, $routeName];
    }

    /**
     * The path starts with '/admin' instead of being nested under it: '/admin/support' could be
     * the URL of a CRUD controller of the first dashboard, while '/admin-support' is still
     * protected by the usual '^/admin' rule of the 'access_control' security option.
     *
     * @param string[] $usedRoutePaths
     * @param string[] $usedRouteNames
     *
     * @return array{string, string}
     */
    private function getAvailableRoutePathAndName(string $controllerClassName, array $usedRoutePaths, array $usedRouteNames): array
    {
        $suffix = u(preg_replace(['/(Dashboard)?Controller$/', '/^Admin(?=[A-Z]|$)/'], '', $controllerClassName))->ascii()->snake()->toString();
        $baseRouteName = '' === $suffix ? 'admin' : 'admin_'.$suffix;

        $routeName = 'admin';
        for ($i = 1; !$this->isRouteNameAvailable($routeName, $usedRouteNames) || \in_array($this->getRoutePathFromName($routeName), $usedRoutePaths, true); ++$i) {
            $routeName = 1 === $i ? $baseRouteName : $baseRouteName.'_'.$i;
        }

        return [$this->getRoutePathFromName($routeName), $routeName];
    }

    /**
     * The names of all the routes of a dashboard start with the name of the dashboard route
     * (e.g. 'admin_support_product_index'), so they can only collide with the existing routes
     * whose names start with it too (e.g. the ones of SupportProductCrudController in 'admin').
     *
     * @param string[] $usedRouteNames
     */
    private function isRouteNameAvailable(string $routeName, array $usedRouteNames): bool
    {
        foreach ($usedRouteNames as $usedRouteName) {
            if ($routeName === $usedRouteName || str_starts_with($usedRouteName, $routeName.'_')) {
                return false;
            }
        }

        return true;
    }

    private function getRoutePathFromName(string $routeName): string
    {
        return '/'.str_replace('_', '-', $routeName);
    }

    private function normalizeRoutePath(string $routePath): string
    {
        return '/'.trim($routePath, '/');
    }

    private function getSiteTitle(string $projectDir): string
    {
        $guessedTitle = (new AsciiSlugger())
            ->slug(basename($projectDir), ' ')
            ->title(true)
            ->trim()
            ->toString();

        return '' === $guessedTitle ? 'EasyAdmin' : $guessedTitle;
    }

    private function getCommandHelp(): string
    {
        return <<<'HELP'
            The <info>%command.name%</info> command creates a new EasyAdmin Dashboard class
            in your application. Follow the steps shown by the command to configure the
            name and location of the new class. If your application already has a dashboard,
            the command also asks for the route path and route name of the new one.

            This command never changes or overwrites an existing class, so you can run it
            safely as many times as needed to create multiple dashboards.
            HELP;
    }
}
