<?php

namespace App\EntityListener;

use App\Entity\Etat;
use App\Entity\Sortie;
use App\Repository\EtatRepository;

class SortieListener
{
    private Etat $etatTermine;
    private Etat $etatCloture;
    public function __construct(private readonly EtatRepository $etatRepository)
    {
        $this->etatTermine = $this->etatRepository->findOneBy(['libelle' => 'Terminée']);
        $this->etatCloture = $this->etatRepository->findOneBy(['libelle' => 'Clôturée']);
    }

    public function postLoad(Sortie $sortie): void
    {

        if($sortie->getDateLimiteInscription() < new \DateTimeImmutable('now')){
            $sortie->setEtatSortie($this->etatCloture);
        }

        if ($sortie->getDateHeureDebut() < new \DateTimeImmutable('- 1 day')) {
            $sortie->setEtatSortie($this->etatTermine);
        }

    }
}
