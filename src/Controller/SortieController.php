<?php

namespace App\Controller;

use App\Entity\Etat;
use App\Entity\Lieu;
use App\Entity\Sortie;
use App\Form\LieuType;

use App\Form\SortieModifType;
use App\Form\SortieType;
use App\Repository\EtatRepository;
use App\Repository\LieuRepository;
use App\Repository\SortieRepository;
use App\Security\Voter\SortieVoter;
use App\Repository\UtilisateurRepository;
use DateTimeImmutable;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class SortieController extends AbstractController
{

    //page d'affichage d'une sortie
    #[Route('/sortie/{id}', name: 'sortie_show', requirements: ['id'=>'\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function show(Sortie $sortie): Response
    {
        return $this->render('sortie/sortie_show.html.twig', [
            'sortie' => $sortie,
        ]);
    }

    //modification sortie
    #[Route('/sortie/{id}/update', name: 'sortie_update', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function update(Sortie $sortie, Request $request, EntityManagerInterface $em, EtatRepository $etatRepository): Response
    {
        //récupération de l'utilisateur connecté
        /** @var Utilisateur|null $user */
        $user = $this->getUser();

        //si utilisateur connecté différent organisateur de la sortie
        if ($user->getId() !== $sortie->getOrganisateur()->getId()) {
            $this->addFlash('danger', "Seul l'organisateur peut modifier cette sortie !");
            return $this->redirectToRoute('main_index');
        }

        $sortieModifForm = $this->createForm(sortieModifType::class, $sortie);
        $sortieModifForm->handleRequest($request);

        if ($sortieModifForm->isSubmitted() && $sortieModifForm->isValid()) {

            //publication ou enregistrement
            if ($sortieModifForm->get('published')->isClicked()) {
                $etat = $etatRepository->findOneBy(['libelle' => 'Ouverte']);
                $this->addFlash('success', 'Sortie publiée avec succès!');
            } else {
                $etat = $etatRepository->findOneBy(['libelle' => 'En création']);
                $this->addFlash('success', 'Sortie enregistrée avec succès!');
            }

            $sortie->setEtatSortie($etat);
            $em->flush();

            return $this->redirectToRoute('sortie_update', ['id' => $sortie->getId()]);
        }

        return $this->render('sortie/sortie_update.html.twig', [
            'sortieModifForm' => $sortieModifForm,
            'sortie' => $sortie,
        ]);
    }

    //annulation sortie
    #[Route('/sortie/{id}/cancel', name: 'sortie_cancel', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function cancel(Sortie $sortie, Request $request, EntityManagerInterface $em, EtatRepository $etatRepository, MailerInterface $mailer): Response
    {
        /** @var Utilisateur|null $user */
        $user = $this->getUser();

        //si utilisateur connecté différent utilisateur organisateur
        if ($user->getId() !== $sortie->getOrganisateur()->getId()) {
            $this->addFlash('danger', "Seul l'organisateur peut annuler cette sortie !");
            return $this->redirectToRoute('main_index');
        }

        //CSRF token
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('cancel-' . $sortie->getId(), $request->request->get('_token'))) {
                $this->addFlash('danger', 'Token de sécurité invalide.');
                return $this->redirectToRoute('sortie_cancel', ['id' => $sortie->getId()]);
            }

            //motif annulation obligatoire
            $motif = trim($request->request->get('motif', ''));
            if ($motif === '') {
                $this->addFlash('danger', 'Merci de renseigner le motif de l\'annulation.');
                return $this->redirectToRoute('sortie_cancel', ['id' => $sortie->getId()]);
            }

            // Récupère les personnes inscrites
            $inscrits = $sortie->getUtilisateursInscrits()->toArray();

            $etat = $etatRepository->findOneBy(['libelle' => 'Annulée']);
            $sortie->setEtatSortie($etat);
            $sortie->setMotifAnnulation($motif);

            // Désinscription des personnes inscrites
            foreach ($inscrits as $inscrit) {
                $sortie->removeUtilisateursInscrits($inscrit);
            }

            $em->flush();

            // Envoi mail pour indiquer annulation aux personnes qui étaient inscrites
            foreach ($inscrits as $inscrit) {
                $email = (new TemplatedEmail())
                    ->from('admin@sortir-eni.fr')
                    ->to($inscrit->getEmail())
                    ->subject('Sortie annulée : ' . $sortie->getNom())
                    ->htmlTemplate('emails/annulation.html.twig')
                    ->context([
                        'pseudo' => $inscrit->getPseudo(),
                        'sortie' => $sortie,
                        'motif' => $motif,
                    ]);

                $mailer->send($email);
            }

            $this->addFlash('success', 'Sortie annulée avec succès!');
            return $this->redirectToRoute('sortie_show', ['id' => $sortie->getId()]);
        }

        return $this->render('sortie/sortie_cancel.html.twig', [
            'sortie' => $sortie,
        ]);
    }

    //suppression sortie
    #[Route('/sortie/{id}/delete', name: 'sortie_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(Sortie $sortie, Request $request, EntityManagerInterface $em): Response
    {
        /** @var Utilisateur|null $user */
        $user = $this->getUser();

        //si utilisateur connecté différent utilisateur organisateur
        if ($user->getId() !== $sortie->getOrganisateur()->getId()) {
            $this->addFlash('danger', "Seul l'organisateur peut supprimer cette sortie !");
            return $this->redirectToRoute('main_index');
        }

        //CSRF token
        if ($this->isCsrfTokenValid('delete-sortie-' . $sortie->getId(), $request->request->get('_token'))) {
            $em->remove($sortie);
            $em->flush();

            $this->addFlash('success', 'Sortie supprimée avec succès!');
        } else {
            $this->addFlash('danger', 'Token de sécurité invalide.');
        }

        return $this->redirectToRoute('main_index');
    }


    #[Route('/sortie/publier/{id}', name: 'sortie_publish', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function publish(Sortie $sortie, Request $request, EntityManagerInterface $em, EtatRepository $etatRepository): Response
    {
        //récupération de l'utilisateur connecté
        /** @var Utilisateur|null $user */
        $user = $this->getUser();

        //recuperation de l'état 'Ouverte'
        $etatOuvert = $etatRepository->findOneBy(['libelle' => 'Ouverte']);

        //si l'utilisateur connecté n'est pas l'organisateur de la sortie
        if ($user->getId() !== $sortie->getOrganisateur()->getId()) {
            throw $this->createAccessDeniedException("Seul l'organisateur peut publier cette sortie");
        }
        //verification du token
        if ($this->isCsrfTokenValid('publish-' . $sortie->getId(), $request->request->get('csrf_token'))) {
            //on met la sortie à l'état 'Ouverte'
            $sortie->setEtatSortie($etatOuvert);
            $em->flush();
            $this->addFlash('success', 'La sortie à bien été publiée !');
        } else {
            $this->addFlash('danger', 'Cette Sortie ne peut pas être publiée !');
        }

        return $this->redirect($request->headers->get('referer'));
    }

    #[Route('/creerSortie', name: 'sortie_create', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(Request $request, SortieRepository $sortieRepository, LieuRepository $lieuRepository, EtatRepository $etatRepository, EntityManagerInterface $em): Response
    {
        //recuperation de l'utilisateur connecté : @var pour dire que c'est un Utilisateur
        /** @var Utilisateur|null $user */
        $user = $this->getUser();

        // notre entité vide
        $sortie = new Sortie();
        // notre formulaire, associée à l'entité vide
        $sortieForm = $this->createForm(SortieType::class, $sortie);

        // récupère les données du form et les injecte dans notre $sortie
        $sortieForm->handleRequest($request);


        // si le formulaire est soumis et est valide
        if ($sortieForm->isSubmitted() && $sortieForm->isValid()) {

            $sortie->setOrganisateur($user);
            $sortie->setCampus($user->getCampus());

            if ($sortieForm->get('published')->isClicked()) {
                $etat = $etatRepository->findOneBy([
                    'libelle' => 'Ouverte',
                ]);
                $sortie->setEtatSortie($etat);
            }

            if ($sortieForm->get('save')->isClicked()) {
                $etat = $etatRepository->findOneBy([
                    'libelle' => 'En création'
                ]);
                $sortie->setEtatSortie($etat);
            }

            //execution de la requete pour recuperer ville+lieu
            $sortiesAddress = $sortieRepository->findAddressSortie();
            $sortiesCodePostal = $lieuRepository->findCodePostal();

            // sauvegarde en bdd
            $em->persist($sortie);
            $em->flush();
            // affiche un message sur la prochaine page si soumission
            $this->addFlash('success', 'Une nouvelle sortie a été ajouté');
            // redirige vers la page de détails de l'idée fraîchement créée
            return $this->redirectToRoute('sortie_show', ['id' => $sortie->getId()]);
        }
        // affiche le formulaire
        return $this->render('sortie/create.html.twig', [
            //'sortiesAddress' => $sortiesAddress,
            'sortieForm' => $sortieForm,
            'sortie' => $sortie,
        ]);
    }

    #[Route('/lieu/{id}/infos', name: 'lieu_infos', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function infos(Lieu $lieu): JsonResponse
    {
        return $this->json([
            'rue' => $lieu->getRue(),
            'codePostal' => $lieu->getVilles()?->getCodePostal(),
            'latitude' => $lieu->getLatitude(),
            'longitude' => $lieu->getLongitude(),
        ]);
    }

    #[Route('/sortie/inscription/{id}', name: 'sortie_inscrireUtilisateur', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function inscrireUtilisateur(Sortie $sortie, EntityManagerInterface $em, Request $request): Response
    {
        //recuperation de l'utilisateur connecté : le @var pour dire que c'est un Utilisateur
        /** @var Utilisateur|null $user */
        $user = $this->getUser();
        $etatCloturee = $em->getRepository(Etat::class)->findOneBy(['libelle' => 'Clôturée']);

        //on vérifie si l'utilisateur est déjà dans la liste des inscrits
        $listeInscrits = $sortie->getUtilisateursInscrits();
        //si OUI, on le redirige vers la page d'accueil, avec un message flash
        if ($listeInscrits->contains($user)) {
            $this->addFlash('danger', 'Vous êtes déjà inscrit à cette sortie !');
            return $this->redirectToRoute('main_index');
        }

        //on vérifie que la dateLimiteInscription est supérieur à aujourd'hui, sinon on renvoie
        if ($sortie->getDateLimiteInscription() <= new \DateTimeImmutable('now')) {
            $this->addFlash('danger', 'La date limite d\'inscription est dépassée !');
            return $this->redirectToRoute('main_index');
        }

        //on vérifie qu'il reste de la place, sinon on renvoie
        if ($sortie->getUtilisateursInscrits()->count() >= $sortie->getNbInscriptionMax()) {
            $this->addFlash('danger', 'Il n\'y a plus de place disponible pour cette sortie !');
            return $this->redirectToRoute('main_index');
        }

        //on verifie le token
        if ($this->isCsrfTokenValid('inscription-'.$sortie->getId(), $request->request->get('csrf_token'))) {
            //on ajoute l'utilisateur à la liste d'inscrits
            //on lui affecte le role Participant
            $sortie->addUtilisateursInscrits($user);

            if ($sortie->getUtilisateursInscrits()->count() >= $sortie->getNbInscriptionMax()) {
                $sortie->setEtatSortie($etatCloturee);
            }

            $em->flush();

            $this->addFlash('success', 'Vous êtes bien inscrit(e) à cette sortie !');
        } else {
            $this->addFlash('danger', 'Vous ne pouvez pas vous inscrire !');
        }
        //on redirige vers la page d'accueil
        return $this->redirect($request->headers->get('referer'));
    }


//SE DESISTER D'UNE SORTIE
    #[Route('/sortie/desister/{id}', name: 'sortie_desister', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function seDesister(Sortie $sortie, EntityManagerInterface $em, Request $request): Response
    {
        //recupère utilisateur connecté
        /** @var Utilisateur $user */
        $user = $this->getUser();
        $etatOuvert = $em->getRepository(Etat::class)->findOneBy(['libelle' => 'Ouverte']);

        $inscrits = $sortie->getUtilisateursInscrits();
        $dateLimiteInscrip = $sortie->getDateLimiteInscription();
        $now = new \DateTimeImmutable();
        $sortieNonPassee = $now < $sortie->getDateHeureDebut();

            //si mon user est inscrit et la sortie non démarrée
            if ($inscrits->contains($user) && $sortieNonPassee) {
                if ($now < $dateLimiteInscrip) {
                    if ($this->isCsrfTokenValid('desister' . $sortie->getId(), $request->request->get('csrf_token'))) {
                        $sortie->removeUtilisateursInscrits($user);
                        $sortie->setEtatSortie($etatOuvert);

                        $em->flush();
                        $this->addFlash('success', 'Vous êtes bien désinscrit de la sortie !');
                    } else {
                        throw $this->createAccessDeniedException();
                    }
                }
            }
        return $this->redirect($request->headers->get('referer'));
    }
}

