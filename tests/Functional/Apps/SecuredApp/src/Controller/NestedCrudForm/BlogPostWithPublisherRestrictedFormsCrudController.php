<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Controller\NestedCrudForm;

use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\BlogPost;

/**
 * The restricted forms use nested property paths and another field of the same form
 * can replace the entity that owns the entities edited by them.
 *
 * @extends AbstractCrudController<BlogPost>
 */
class BlogPostWithPublisherRestrictedFormsCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return BlogPost::class;
    }

    /**
     * The blog posts created as entries of the collection of a user are published by that user.
     */
    public function createEntity(string $entityFqcn): BlogPost
    {
        $blogPost = new BlogPost();
        $blogPost->setCreatedAt(new \DateTimeImmutable('2020-01-01 00:00:00'));
        $blogPost->setPublisher($this->getContext()->getEntity()->getInstance());

        return $blogPost;
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title');
        yield TextField::new('slug');
        yield TextField::new('content');
        yield AssociationField::new('publisher');
        yield AssociationField::new('publisher.favoriteCategory')->renderAsEmbeddedForm(RestrictedCategoryCrudController::class);
        yield CollectionField::new('publisher.blogPosts')->useEntryCrudForm(RestrictedBlogPostCrudController::class);
    }
}
