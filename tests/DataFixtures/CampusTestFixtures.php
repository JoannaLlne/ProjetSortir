<?php

namespace App\Tests\DataFixtures;

use App\Entity\Campus;
use App\Entity\Etat;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class CampusTestFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $sites = [
            'SAINT-HERBLAIN',
            'CHARTRES DE BRETAGNE',
            'LA ROCHE SUR YON'
        ];

        foreach ($sites as $site) {
            $campus = new Campus();
            $campus->setNom($site);
            $manager->persist($campus);
        }
        $manager->flush();
    }
}
