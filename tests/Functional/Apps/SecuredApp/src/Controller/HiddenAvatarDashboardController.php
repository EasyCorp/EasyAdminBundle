<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The query string of the request defines the user name and whether it's displayed.
 */
#[AdminDashboard(routePath: '/admin/hidden-avatar', routeName: 'admin_hidden_avatar')]
class HiddenAvatarDashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly RequestStack $requestStack,
    ) {
    }

    public function index(): Response
    {
        return parent::index();
    }

    public function configureUserMenu(UserInterface $user): UserMenu
    {
        $query = $this->requestStack->getCurrentRequest()->query;

        return parent::configureUserMenu($user)
            ->setName($query->getString('user_name', 'Custom User Name'))
            ->setAvatarUrl('https://example.com/avatar.png')
            ->displayUserName(!$query->getBoolean('hide_user_name'))
            ->displayUserAvatar(false);
    }
}
