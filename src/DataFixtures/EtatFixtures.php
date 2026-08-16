<?php

namespace App\DataFixtures;

use App\Entity\Etat;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class EtatFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $datas = [
            'En création',
            'Ouverte',
            'Annulée',
            'Clôturée',
            'Terminée'
        ];

        foreach ($datas as $data) {
            $etat = new Etat();
            $etat->setLibelle($data);
            $this->setReference($data, $etat);
            $manager->persist($etat);
        }

        $manager->flush();

    }
}
