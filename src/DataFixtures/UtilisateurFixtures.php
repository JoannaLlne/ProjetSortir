<?php

namespace App\DataFixtures;

use App\Entity\Campus;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UtilisateurFixtures extends Fixture
{

    public function __construct(private readonly UserPasswordHasherInterface $userPasswordHasher)
    {

    }

    public function load(ObjectManager $manager): void
    {
        $faker = \Faker\Factory::create('fr_FR');

        $campus = $manager->getRepository(Campus::class)->findAll();


        for ($i = 1; $i <= 30; $i++) {
            $utilisateur = new Utilisateur();
            $utilisateur->setEmail("user$i@test.fr");
            $utilisateur->setRoles(['ROLE_USER']);
            $utilisateur->setPassword($this->userPasswordHasher->hashPassword($utilisateur, 'user'));
            $utilisateur->setNom($faker->lastName());
            $utilisateur->setPrenom($faker->firstName());
            $utilisateur->setPseudo($faker->userName());
            $utilisateur->setTelephone($faker->phoneNumber());
            $utilisateur->setActif(true);
            $utilisateur->setCampus($faker->randomElement($campus));
            $manager->persist($utilisateur);
        }


        $admin = new Utilisateur();
        $admin->setEmail('admin@test.fr');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->userPasswordHasher->hashPassword($admin, 'admin'));
        $admin->setNom($faker->lastName());
        $admin->setPrenom($faker->firstName());
        $admin->setPseudo('admin');
        $admin->setTelephone($faker->phoneNumber());
        $admin->setActif(true);
        $admin->setCampus($faker->randomElement($campus));
        $manager->persist($admin);


        $manager->flush();
    }
}
