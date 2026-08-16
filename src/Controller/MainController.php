<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\SortiesFiltreesType;
use App\Repository\EtatRepository;
use App\Repository\SortieRepository;
use App\Util\Helper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class MainController extends AbstractController
{
    #[Route('/', name: 'main_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(Request $request, SortieRepository $sortieRepository, EtatRepository $etatRepository, Helper $helper, EntityManagerInterface $em): Response
    {
        //recuperation de l'utilisateur connecté : le @var pour dire que c'est un Utilisateur
        /** @var Utilisateur|null $user */
        $user = $this->getUser();

        //Cloture des sorties avec date inscription terminée  NEST PLUS UTILISE!!
        //$helper->CheckDateLimiteInscription();

        //recuperation du campus de l'utilisateur connecté
        //et ajout des états par défaut
        $filtresDefaut = ['campus' => $user->getCampus(),
            'libelles' => ['Ouverte', 'Clôturée', 'En Création', 'Annulée', 'Terminée'],
        ];

        //creation du formulaire
        $form = $this->createForm(SortiesFiltreesType::class, $filtresDefaut);
        $form->handleRequest($request);

        //soumission et validation du form (si pas soumis, on envoie le campus par défaut)
        //permet de faire une requete sur le campus de son choix si soumis
        $filtres = $form->isSubmitted() && $form->isValid() ? $form->getData() : $filtresDefaut;

        //requete pour recuperer la liste de noms (pour la recherche par nom)
        //elle prend le campus de $filtre en argument
        $listeNomsSorties = $sortieRepository->getNomsPourDatalist($filtres['campus']);

        //execution de la requete pour recuperer les sorties filtrees
        $sorties = $sortieRepository->afficherSorties($filtres, $user);

        return $this->render('main/index.html.twig', [
            'listeNomsSorties' => $listeNomsSorties,
            'sorties' => $sorties,
            'form' => $form,
        ]);
    }
}
