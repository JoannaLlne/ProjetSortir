<?php

namespace App\Tests\DataFixtures;

use App\Entity\Etat;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class EtatTestFixtures extends Fixture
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
            $this->addReference($data, $etat);
            $manager->persist($etat);
        }

        $manager->flush();

    }
}
