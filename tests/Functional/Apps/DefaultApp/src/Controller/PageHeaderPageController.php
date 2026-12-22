<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Renders a custom admin page that uses the PageHeader component as the docs
 * recommend, to test it inside the real layout.
 */
class PageHeaderPageController extends AbstractController
{
    #[AdminRoute(path: '/custom-page-with-page-header', name: 'page_header_page')]
    public function pageHeaderPage(): Response
    {
        return $this->render('admin/page_header_page.html.twig');
    }
}
