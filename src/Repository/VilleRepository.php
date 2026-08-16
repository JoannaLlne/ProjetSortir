<?php

namespace App\Repository;

use App\Entity\Ville;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ville>
 */
class VilleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ville::class);
    }

    public function findVillesByNom(?string $nom): array
    {
        $qb = $this->createQueryBuilder('v');
        $qb->orderBy('v.nom', 'ASC');
        if ($nom) {
            $qb->andWhere('v.nom LIKE :nom')
                ->setParameter('nom', '%' . $nom . '%');
        }
        return $qb->getQuery()->getResult();

    }

    public function getNomVillesPourDatalist()
    {
        $qb = $this->createQueryBuilder('v');
        $qb->select('v.nom')
            ->orderBy('v.nom', 'ASC');
        return $qb->getQuery()->getResult();
    }


    //    /**
    //     * @return Ville[] Returns an array of Ville objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('v')
    //            ->andWhere('v.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('v.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Ville
    //    {
    //        return $this->createQueryBuilder('v')
    //            ->andWhere('v.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
