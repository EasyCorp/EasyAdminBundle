<?php

// Compiles DefaultApp from scratch and creates the "_seed" database that the tests copy.

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\BlogPostFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\CategoryFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\FormTestEntityFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Factory\UserFactory;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Kernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Filesystem\Filesystem;

require __DIR__.'/../../vendor/autoload.php';
date_default_timezone_set('UTC');
$_SERVER['TEST_TOKEN'] = $_ENV['TEST_TOKEN'] = '_seed';

$kernel = new Kernel();
// this app doesn't use the debug mode, so its cache is never refreshed when the code changes
(new Filesystem())->remove($kernel->getCacheDir());
$kernel->boot();
// this generates the EasyAdmin route cache, which the workers of the PHP server share
$kernel->getContainer()->get('router')->getRouteCollection();

$application = new Application($kernel);
$application->setAutoExit(false);
if (0 !== $application->run(new ArrayInput(['command' => 'doctrine:schema:create', '--quiet' => true]))) {
    exit(1);
}

$authors = [];
foreach (['User 1', 'User 2', 'User 3'] as $i => $name) {
    $authors[] = UserFactory::createOne(['name' => $name, 'email' => sprintf('user%d@example.com', $i + 1)]);
}

$categories = [];
for ($i = 1; $i <= 30; ++$i) {
    $categories[] = CategoryFactory::createOne([
        'name' => sprintf('Category %02d', $i),
        'slug' => sprintf('category-%02d', $i),
        'active' => 0 === $i % 2,
    ]);
}

for ($i = 1; $i <= 8; ++$i) {
    BlogPostFactory::createOne([
        'title' => sprintf('Blog Post %d', $i),
        'slug' => sprintf('blog-post-%d', $i),
        'content' => sprintf('Content of the post %d', $i),
        'author' => $authors[$i % 3],
        'categories' => [$categories[$i]],
    ]);
}

FormTestEntityFactory::createOne([
    'name' => 'Form 1',
    'description' => implode("\n", array_map(static fn (int $n): string => 'Line '.$n, range(1, 15))),
    'email' => 'form1@example.com',
    'street' => 'Street 1',
    'city' => 'City 1',
    'country' => 'ES',
    'isActive' => true,
    'createdAt' => new DateTime('2020-01-01 10:00:00'),
    'tags' => ['Tag 1', 'Tag 2'],
    'priority' => 1,
]);
