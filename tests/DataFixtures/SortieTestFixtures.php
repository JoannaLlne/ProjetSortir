<?php

namespace App\Tests\DataFixtures;

use App\Entity\Campus;
use App\Entity\Etat;
use App\Entity\Lieu;
use App\Entity\Sortie;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class SortieTestFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $campus = $manager->getRepository(Campus::class)->findAll();
        $etats = $manager->getRepository(Etat::class)->findAll();
        $lieux = $manager->getRepository(Lieu::class)->findAll();
        $participant = $manager->getRepository(Utilisateur::class)->findAll();
        $faker = \Faker\Factory::create('fr_FR');

        for ($i = 1; $i <= 50; $i++) {
            $sortie = new Sortie();
            $sortie->setNom($faker->sentence(3));
            $dateDebut = $faker->dateTimeBetween($startDate = '+7 days', $endDate = '+60 days');
            $sortie->setDateHeureDebut(\DateTimeImmutable::createFromMutable($dateDebut));
            $sortie->setDuree($faker->numberBetween(30, 240));
            $dateFin = (clone $dateDebut)->modify('-' . rand(1, 3) . ' days');
            $sortie->setDateLimiteInscription(\DateTimeImmutable::createFromMutable($dateFin));
            $nbMax = $faker->numberBetween(2,20);
            $sortie->setNbInscriptionMax($nbMax);
            $sortie->setInfosSortie($faker->paragraph());
            $sortie->setCampus($faker->randomElement($campus));
            $sortie->setLieu($faker->randomElement($lieux));
            $sortie->setEtatSortie($faker->randomElement($etats));
            $nbParticipant = $faker->numberBetween(0, $nbMax);
            $particpantsAleatoires = $faker->randomElements($participant, $nbParticipant);
            foreach ($particpantsAleatoires as $participantAleatoire) {
                $sortie->addUtilisateursInscrits($participantAleatoire);
            }
            $sortie->setOrganisateur($faker->randomElement($participant));

            $manager->persist($sortie);
        }

        $sortie = new Sortie();
        $sortie->setNom($faker->sentence(3));
        $dateDebut = $faker->dateTimeBetween($startDate = '+7 days', $endDate = '+60 days');
        $sortie->setDateHeureDebut(\DateTimeImmutable::createFromMutable($dateDebut));
        $sortie->setDuree($faker->numberBetween(30, 240));
        $dateFin = (clone $dateDebut)->modify('-' . rand(1, 3) . ' days');
        $sortie->setDateLimiteInscription(\DateTimeImmutable::createFromMutable($dateFin));
        $nbMax = $faker->numberBetween(2,20);
        $sortie->setNbInscriptionMax($nbMax);
        $sortie->setInfosSortie($faker->paragraph());
        $sortie->setCampus($faker->randomElement($campus));
        $sortie->setLieu($faker->randomElement($lieux));
        //$etatOuvert = $manager->getRepository(Etat::class)->findOneBy(['libelle' => 'Ouverte']);
        $sortie->setEtatSortie($this->getReference('En création', Etat::class));
        $nbParticipant = $faker->numberBetween(0, $nbMax);
        $particpantsAleatoires = $faker->randomElements($participant, $nbParticipant);
        foreach ($particpantsAleatoires as $participantAleatoire) {
            $sortie->addUtilisateursInscrits($participantAleatoire);
        }
        $orga = $manager->getRepository(Utilisateur::class)->findOneBy(['email'=> 'orga@test.fr']);
        $sortie->setOrganisateur($orga);
        $manager->persist($sortie);


        $manager->flush();
    }

}
