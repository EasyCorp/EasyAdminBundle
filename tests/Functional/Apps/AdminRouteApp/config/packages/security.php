<?php

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\AdminRouteApp\Kernel;

$configuration = [
    'enable_authenticator_manager' => true,

    'firewalls' => [
        'main' => [
            'lazy' => true,
        ],
    ],
];

unset($configuration['enable_authenticator_manager']);

$container->loadFromExtension('security', $configuration);
