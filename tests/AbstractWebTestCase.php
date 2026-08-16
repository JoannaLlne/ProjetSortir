<?php

namespace App\Tests;

use App\Tests\DataFixtures\CampusTestFixtures;
use App\Tests\DataFixtures\EtatTestFixtures;
use App\Tests\DataFixtures\LieuTestFixtures;
use App\Tests\DataFixtures\SortieTestFixtures;
use App\Tests\DataFixtures\UtilisateurTestFixtures;
use App\Tests\DataFixtures\VilleTestFixtures;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Loader;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;


class AbstractWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected UserPasswordHasherInterface $passwordHasher;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {

        $this->client = static::createClient();

        $container = static::getContainer();
        $this->passwordHasher = $container->get(UserPasswordHasherInterface::class);

        $this->em = $container->get(EntityManagerInterface::class);

        //chargement des fixtures
        $loader = new Loader();
        $loader->addFixture(new CampusTestFixtures());
        $loader->addFixture(new EtatTestFixtures());
        $loader->addFixture(new VilleTestFixtures());
        $loader->addFixture(new UtilisateurTestFixtures($this->passwordHasher));
        $loader->addFixture(new LieuTestFixtures());
        $loader->addFixture(new SortieTestFixtures());

        $purger = new ORMPurger($this->em);
        $executor = new ORMExecutor($this->em, $purger);
        $executor->execute($loader->getFixtures());
    }

}
