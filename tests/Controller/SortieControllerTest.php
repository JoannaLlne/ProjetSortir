<?php

namespace App\Tests\Controller;

use App\Entity\Sortie;
use App\Entity\Utilisateur;
use App\Tests\AbstractWebTestCase;

class SortieControllerTest extends AbstractWebTestCase
{

    public function testOrganisateurPeutPublierSaSortie(): void
    {

        //recup de l'organisateur
        $organisateur = $this->em->getRepository(Utilisateur::class)->findOneBy(['email' => 'orga@test.fr']);
        //recup de la sortie qui lui appartient
        $sortie = $this->em->getRepository(Sortie::class)->findOneBy(['organisateur' => $organisateur]);

        $this->client->loginUser($organisateur);

        $this->client->request('POST', '/sortie/publier/' . $sortie->getId());

        //on assert que la réponse redirect
        $this->assertResponseRedirects('/');
        //on vérifie l'état en bdd
        $this->em->refresh($sortie);
        $this->assertSame('Ouverte', $sortie->getEtatSortie()->getLibelle());
    }

    public function testUtilisateurNonOrganisateurNePeutPasPublier(): void
    {

        //recup d'un utilisateur
        $user = $this->em->getRepository(Utilisateur::class)->findOneBy(['email' => 'user1@test.fr']);
        //recup d'une sortie associée
        $sortie = $this->em->getRepository(Sortie::class)->findOneBy([]);

        $this->client->loginUser($user);

        $this->client->request('POST', '/sortie/publier/' . $sortie->getId());

        $this->assertResponseStatusCodeSame(403);
    }
}
