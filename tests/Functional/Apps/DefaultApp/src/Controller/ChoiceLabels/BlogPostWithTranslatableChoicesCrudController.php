<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\ChoiceLabels;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\BlogPost;
use function Symfony\Component\Translation\t;

/**
 * Tests the choices whose labels are translatable objects.
 *
 * @extends AbstractCrudController<BlogPost>
 */
class BlogPostWithTranslatableChoicesCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return BlogPost::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield ChoiceField::new('slug')->setTranslatableChoices(['slug-1' => t('Slug 1'), 'slug-2' => t('Slug 2')]);
    }
}
