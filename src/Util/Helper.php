<?php

namespace App\Util;

use App\Entity\Etat;
use App\Repository\EtatRepository;
use App\Repository\SortieRepository;
use Doctrine\ORM\EntityManagerInterface;

class Helper {


    public function __construct(private readonly EntityManagerInterface $em,
                                private readonly EtatRepository $etatRepository,
                                private readonly SortieRepository $sortieRepository)
    {
    }
//  FONCTION QUI NEST PLUS UTILISEE
//    public function CheckDateLimiteInscription() {
//        //Récupère l'état 'clôturée'
//        $etatCloturee = $this->etatRepository->findOneBy(['libelle' => 'Clôturée']);
//        //Chercher les sorties avec date inscription dépassée en bdd
//        $datas = $this->sortieRepository->findDateLimiteInscription();
//
//        foreach ($datas as $date) {
//            $date->setEtatSortie($etatCloturee);
//        }
//        $this->em->flush();
//    }

//    public function verificationDatesGlobale()
//    {
//        $this->verificationDatePourCommencerSortie();
//        $this->verificationDatePourHistorisation();
//    }
//
//    public function verificationDatePourHistorisation(): void
//    {
//        //recupération de l'état historisee
//        $etatHistorise = $this->etatRepository->findOneBy(['libelle'=>'Historisée']);
//        //requete querybuilder pour aller chercher les sorties terminées qui ont plus d'un mois
//        $datas = $this->sortieRepository->findSortiesTermineesDepuisUnMois();
//        //on passe chaque sortie au nouvel état
//        foreach ($datas as $date) {
//            $date->setEtatSortie($etatHistorise);
//        }
//        //on n'oublie pas le flush ;)
//        $this->em->flush();
//    }
//
//    public function verificationDatePourCommencerSortie(): void
//    {
//        //récupération de l'état en cours
//        $etatEnCours = $this->etatRepository->findOneBy(['libelle'=>'En cours']);
//        //requete qb pour aller chercher les sorties clôturées dont dateDebut est maintenant
//        $datas = $this->sortieRepository->findSortiesClotureesQuiCommencentAujourdhui();
//        //on passe ces sorties à l'état en cours
//        foreach ($datas as $date) {
//            $date->setEtatSortie($etatEnCours);
//        }
//        $this->em->flush();
//    }
//
//    public function verificationDatePourTerminerSortie(): void
//    {
//        //creation variable now
//        $now = new \DateTimeImmutable('now');
//        //recup des états
//        $etatTermine = $this->etatRepository->findOneBy(['libelle' => 'Terminée']);
//        $etatEnCours = $this->etatRepository->findOneBy(['libelle'=>'En cours']);
//        //récupération des sorties en cours
//        $datas = $this->sortieRepository->findBy(['etatSortie'=>$etatEnCours]);
//        foreach ($datas as $date) {
//            //on fait une dateFin qui additionne la durée à dateDebut
//            $dateFin = $date->getDateHeureDebut()->modify("+{$date->getDuree()} minutes");
//            if ($dateFin <= $now) {
//                $date->setEtatSortie($etatTermine);
//            }
//        }
//    }

}


