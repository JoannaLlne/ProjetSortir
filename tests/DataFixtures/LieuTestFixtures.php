<?php

namespace App\Tests\DataFixtures;

use App\Entity\Lieu;
use App\Entity\Ville;
use App\Tests\DataFixtures\VilleTestFixtures;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class LieuTestFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $faker = \Faker\Factory::create('fr_FR');
        $villes = $manager->getRepository(Ville::class)->findAll();

        for ($i = 1; $i <= 30; $i++) {
            $lieu = new Lieu();
            $lieu->setNom($faker->company());
            $lieu->setRue($faker->streetAddress());
            $lieu->setLatitude($faker->latitude());
            $lieu->setLongitude($faker->longitude());
            $lieu->setVilles($faker->randomElement($villes));
            $manager->persist($lieu);
        }

        $manager->flush();
    }


}
