<?php

namespace App\DataFixtures;

use App\Entity\Campus;
use App\Entity\Etat;
use App\Entity\Lieu;
use App\Entity\Sortie;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class SortieFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $campus = $manager->getRepository(Campus::class)->findAll();
        $libelles = ['En création', 'Ouverte', 'Annulée',];
        $etats = $manager->getRepository(Etat::class)->findBy(['libelle' => $libelles]);
        $lieux = $manager->getRepository(Lieu::class)->findAll();
        $participant = $manager->getRepository(Utilisateur::class)->findAll();
        $faker = \Faker\Factory::create('fr_FR');

        for ($i = 1; $i <= 100; $i++) {
            $sortie = new Sortie();
            $sortie->setNom($faker->sentence(3));
            $dateDebut = $faker->dateTimeBetween($startDate = '-15 days', $endDate = '+60 days');
            $sortie->setDateHeureDebut(\DateTimeImmutable::createFromMutable($dateDebut));
            $sortie->setDuree($faker->numberBetween(30, 240));
            $dateFin = (clone $dateDebut)->modify('-' . rand(1, 3) . ' days');
            $sortie->setDateLimiteInscription(\DateTimeImmutable::createFromMutable($dateFin));
            $nbMax = $faker->numberBetween(2,20);
            $sortie->setNbInscriptionMax($nbMax);
            $sortie->setInfosSortie($faker->text(200));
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

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [EtatFixtures::class, CampusFixtures::class, UtilisateurFixtures::class, VilleFixtures::class, LieuFixtures::class ];
    }
}
