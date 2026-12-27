<?php

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Security\AdminAreaVoter;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Security\Core\User\InMemoryUser;

$configuration = [
    'enable_authenticator_manager' => true,

    'password_hashers' => [
        InMemoryUser::class => 'plaintext',
    ],

    'providers' => [
        'test_users' => [
            'memory' => [
                'users' => [
                    'user' => [
                        'password' => '1234',
                        'roles' => ['ROLE_USER'],
                    ],
                    'admin' => [
                        'password' => '1234',
                        'roles' => ['ROLE_ADMIN'],
                    ],
                    'super_admin' => [
                        'password' => '1234',
                        'roles' => ['ROLE_SUPER_ADMIN'],
                    ],
                ],
            ],
        ],
    ],

    'firewalls' => [
        'admin' => [
            'pattern' => '^/admin',
            'provider' => 'test_users',
            'http_basic' => null,
            'logout' => null,
            // use a custom parameter name to check that nothing relies on the default '_switch_user'
            'switch_user' => ['parameter' => '_want_to_be_this_user', 'role' => 'ROLE_SUPER_ADMIN'],
        ],
    ],

    'role_hierarchy' => [
        'ROLE_ADMIN' => ['ROLE_USER'],
        'ROLE_SUPER_ADMIN' => ['ROLE_ADMIN'],
    ],

    'access_control' => [
        // only an admin route of RouteNameSourceCrudController sets this attribute, so for any
        // other route this rule only matches requests whose attributes were not set by the router
        ['attributes' => ['public_area' => '^yes$'], 'roles' => [AuthenticatedVoter::PUBLIC_ACCESS]],
        // with the default 'affirmative' strategy these rules grant access when any of their
        // attributes is granted; the strategy kernels of this app make them stricter
        ['path' => '^/admin/access-control/role-and-full-login', 'roles' => ['ROLE_ADMIN', 'IS_AUTHENTICATED_FULLY']],
        ['path' => '^/admin/access-control/role-and-custom-voter', 'roles' => ['ROLE_USER', AdminAreaVoter::ADMIN_AREA]],
        // rules that match on route attributes instead of on the path
        ['attributes' => ['_controller' => 'AccessControlRuleController::controllerAttribute$'], 'roles' => ['ROLE_ADMIN']],
        ['route' => 'access_control_route_option', 'roles' => ['ROLE_ADMIN']],
        ['path' => '^/admin/secure', 'roles' => ['ROLE_ADMIN']],
        ['path' => '^/admin', 'roles' => ['ROLE_USER']],
    ],
];

unset($configuration['enable_authenticator_manager']);

$container->loadFromExtension('security', $configuration);
