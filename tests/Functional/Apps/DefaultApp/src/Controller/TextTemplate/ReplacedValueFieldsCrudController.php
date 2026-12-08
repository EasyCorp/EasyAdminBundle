<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Controller\TextTemplate;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\BlogPost;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\FieldConfigurator\ReplacedValueConfigurator;

/**
 * Fields whose configurator marks the formatted value as safe HTML, but that value is
 * replaced later by ReplacedValueConfigurator or by a formatValue() callable that
 * doesn't return a string.
 *
 * @extends AbstractCrudController<BlogPost>
 *
 * @see ReplacedValueConfigurator
 */
class ReplacedValueFieldsCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return BlogPost::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            'id',
            // 'title' is mapped as a string column, so EasyAdmin uses a TextField for it
            'title',
            TextField::new('slug'),
            TextareaField::new('content'),
            'author.name',
            ChoiceField::new('author.address.city')->setChoices(['City 1' => 'city1']),
            TextField::new('displayTitle')->formatValue(static fn (?string $value, BlogPost $blogPost): User => $blogPost->getAuthor()),
        ];
    }
}
