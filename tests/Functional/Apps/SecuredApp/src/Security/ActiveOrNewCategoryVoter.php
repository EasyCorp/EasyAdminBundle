<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\SecuredApp\Security;

use EasyCorp\Bundle\EasyAdminBundle\Tests\Functional\Apps\DefaultApp\Entity\Category;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Admins manage all categories; the other users can create categories (the subject
 * is NULL because the category doesn't exist yet) and manage the active ones.
 *
 * @extends Voter<string, Category|null>
 */
class ActiveOrNewCategoryVoter extends Voter
{
    public const MANAGE_ACTIVE_OR_NEW_CATEGORY = 'MANAGE_ACTIVE_OR_NEW_CATEGORY';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::MANAGE_ACTIVE_OR_NEW_CATEGORY === $attribute && (null === $subject || $subject instanceof Category);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return \in_array('ROLE_ADMIN', $token->getRoleNames(), true) || null === $subject || $subject->isActive();
    }
}
