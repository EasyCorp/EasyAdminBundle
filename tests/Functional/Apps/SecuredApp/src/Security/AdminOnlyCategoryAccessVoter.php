<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Security;

use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Security\Permission;
use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * A custom voter of Permission::EA_ACCESS_ENTITY: only admins can access the category with
 * the slug below. These voters are asked by all controllers, so it abstains for any other entity.
 *
 * @extends Voter<string, EntityDto<Category>>
 */
class AdminOnlyCategoryAccessVoter extends Voter
{
    public const ADMIN_ONLY_CATEGORY_SLUG = 'admin-only-category-access-voter';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return Permission::EA_ACCESS_ENTITY === $attribute
            && $subject instanceof EntityDto
            && $subject->getInstance() instanceof Category
            && self::ADMIN_ONLY_CATEGORY_SLUG === $subject->getInstance()->getSlug();
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return \in_array('ROLE_ADMIN', $token->getRoleNames(), true);
    }
}
