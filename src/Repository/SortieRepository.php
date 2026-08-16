<?php

namespace App\Repository;

use AllowDynamicProperties;
use App\Entity\Campus;
use App\Entity\Lieu;
use App\Entity\Sortie;
use App\Entity\Utilisateur;
use App\Entity\Ville;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @extends ServiceEntityRepository<Sortie>
 */
#[AllowDynamicProperties]
class SortieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Sortie::class);

    }

    //fonction qui filtre les sorties pour la page d'accueil
    //appelée dans mainController
    public function afficherSorties(array $filtre, Utilisateur $utilisateurConnecte): Paginator
    {
        $qb = $this->createQueryBuilder('s');

        //requête de base
        $qb->innerJoin('s.campus', 'c')
            ->addSelect('c')
            ->orderBy('c.nom', 'ASC')
            ->leftJoin('s.utilisateursInscrits', 'si')
            ->addSelect('si')
            ->innerJoin('s.organisateur', 'so')
            ->addSelect('so')
            ->innerJoin('s.etatSortie', 'e')
            ->addSelect('e')

            //filtrage par défaut
            ->addOrderBy('s.dateHeureDebut', 'DESC')
            ->andWhere('s.campus = :campus')
            ->setParameter('campus', $filtre['campus']);


        //depuis $filtre en argument

        //filtrage par Nom de sortie
        if (!empty($filtre['nomSortie'])) {
            $qb->andWhere('s.nom LIKE :nom')
                ->setParameter('nom', '%' . $filtre['nomSortie'] . '%');
        }

        //filtrage par date
        if (!empty($filtre['dateDebut']) && !empty($filtre['dateFin'])) {
            //ajout du setTime sur la date de fin, clonée du coup, pour afficher les sorties du jour de la dateFin
            //sinon le dateFin est à 00h00m00s donc aucune sortie du jour sera affichée !
            $dateFin = (clone$filtre['dateFin'])->setTime(23, 59, 59);
            $qb->andWhere('s.dateHeureDebut BETWEEN :dateDebut AND :dateFin')
                ->setParameter('dateDebut', $filtre['dateDebut'])
                ->setParameter('dateFin', $dateFin);
        }

        //filtrage des checkbox

        //variable qui ajoute des conditions OR si la case est cochée
        $conditions = $qb->expr()->orX();

        //si organisateur est coché
        if (!empty($filtre['isOrganisateur'])) {
            $conditions->add('so = :utilisateur');
        }

        //si inscrit est coché (mais pas nonInscrit).
        // L'utilisateur ne peut être à la fois MEMBER et NOT MEMBER
        if (!empty($filtre['isInscrit']) && empty($filtre['isNonInscrit'])) {
            $conditions->add(':utilisateur MEMBER OF s.utilisateursInscrits');
        }

        //si nonInscrit est coché (mais pas inscrit).
        if (!empty($filtre['isNonInscrit']) && empty($filtre['isInscrit'])) {
            $conditions->add(':utilisateur NOT MEMBER OF s.utilisateursInscrits');
        }

        //si au moins une case est cochée, on ajoute à la requete
        if ($conditions->count() > 0) {
            $qb->andWhere($conditions)
                ->setParameter('utilisateur', $utilisateurConnecte);
        }

        //filtrage sortie terminée
        if (!empty($filtre['isTermine'])) {
            //si la case est cochée
            $qb->andWhere('s.dateHeureDebut < :date')
                ->setParameter('date', new \DateTimeImmutable('-1 day'));
        } else {
            //sinon, on prend les états par défaut ($filtre['libelles'])
            $qb->andWhere('e.libelle IN (:libelles)')
                ->setParameter('libelles', $filtre['libelles']);
            //on ne veut pas afficher les sorties 'en création' aux utilisateurs
            //sauf si l'utilisateur est l'organisateur de la sortie
            $qb->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->neq('e.libelle', ':creation'), //soit ce n'est pas création
                    $qb->expr()->andX(
                        $qb->expr()->eq('e.libelle', ':creation'), //soit c'est création
                        $qb->expr()->eq('so', ':utilisateur') //ET l'utilisateur est l'organisateur
                    )
                )
            )
                ->setParameter('utilisateur', $utilisateurConnecte)
                ->setParameter('creation', 'En Création');
        }

        //execution de la requête
        $query = $qb->getQuery();
        $query->setMaxResults(30);
        return new Paginator($query);

    }

    //fonction qui récupère les noms de toutes(??) les sorties par campus pour la datalist de recherche par nom
    //appelee dans MainController
    public function getNomsPourDatalist(Campus $campus)
    {
        $qb = $this->createQueryBuilder('s');
        $qb->select('s.nom')
            ->orderBy('s.nom', 'ASC')
            ->andWhere('s.campus = :campus')
            ->setParameter('campus', $campus);
        $query = $qb->getQuery();
        return $query->getResult();
    }

    public function findAddressSortie(): array
    {
        $queryBuilder = $this->createQueryBuilder('s');
        // Jointure avec Lieu
        $queryBuilder->Innerjoin('s.lieu', 'l')
            ->addSelect('l');

        $query = $queryBuilder->getQuery( );
        return $query->getResult( );
    }

//    public function findSortiesTermineesDepuisUnMois(): array
//    {
//        //on crée une variable DateTime de -30j
//        $unMois = new \DateTimeImmutable('now - 30 days');
//        //on requete les sorties Terminées il y a -30j
//        $qb = $this->createQueryBuilder('s');
//        $qb->andWhere('s.dateHeureDebut <= :datelimite')
//            ->setParameter('datelimite', $unMois)
//            ->andWhere('s.libelle = :libelle')
//            ->setParameter('libelle', 'Terminée');
//        $query = $qb->getQuery( );
//        return $query->getResult( );
//    }
//
//    public function findSortiesClotureesQuiCommencentAujourdhui(): array
//    {
//        //variable now (DateTime??)
//        $now = new \DateTimeImmutable('now');
//        // on requete les sorties à l'état cloturé dont la dateDebut est now
//        $qb = $this->createQueryBuilder('s');
//        $qb->andWhere('s.dateHeureDebut = :now')
//            ->setParameter('now', $now)
//            ->andWhere('s.libelle = :libelle')
//            ->setParameter('libelle', 'Clôturée');
//        $query = $qb->getQuery( );
//        return $query->getResult( );
//    }


    //    /**
    //     * @return Sortie[] Returns an array of Sortie objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('s.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Sortie
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
    public function findAll(): array
    {
        return $this->findBy(array(), array('lieu' => 'ASC'));
    }
//    FONCTION UTILISEE DANS LE HELPER  :
//    public function findDateLimiteInscription(): array {
//        $now = new \DateTime();
//
//        $queryBuilder = $this->createQueryBuilder('s');
//        $queryBuilder->andWhere('s.dateLimiteInscription < :limiteInscription')
//        ->setParameter('limiteInscription', $now);
//        $query = $queryBuilder->getQuery( );
//        return $query->getResult( );
//    }
}
