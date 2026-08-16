<?php

namespace App\Security\Voter;

use App\Entity\Sortie;
use App\Entity\Utilisateur;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class SortieVoter extends Voter
{
    public const EDIT = 'EDIT';
    public const DELETE = 'DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        // replace with your own logic
        // https://symfony.com/doc/current/security/voters.html
        return in_array($attribute, [self::EDIT, self::DELETE])
            && $subject instanceof Sortie;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // si utilisateur non connecté l'accès est refusé
        if (!$user instanceof utilisateur) {
            return false;
        }

        /** @var Sortie $sortie */
        $sortie = $subject;

        return match ($attribute) {
            self::EDIT, self::DELETE => $sortie->getOrganisateur() === $user,
            default => false,
        };
    }
}
