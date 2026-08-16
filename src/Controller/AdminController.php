<?php

namespace App\Controller;

use App\Entity\Campus;
use App\Entity\Utilisateur;
use App\Entity\Ville;
use App\Form\CampusType;
use App\Form\UtilisateurType;
use App\Form\VillesFiltreesType;
use App\Form\VilleType;
use App\Repository\CampusRepository;
use App\Repository\UtilisateurRepository;
use App\Repository\VilleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;


final class AdminController extends AbstractController
{
    #[Route('/admin', name: 'admin_home')]
    #[IsGranted('ROLE_ADMIN')]
    public function index(): Response
    {
        return $this->render('admin/adminHome.html.twig', [
            'controller_name' => 'AdminController',
        ]);
    }

    #[Route('/admin/campus', name: 'admin_campus', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminShowCampus(Request $request, CampusRepository $campusRepository, EntityManagerInterface $em): Response
    {
        $search = $request->query->get('search');
        $campusSearch = $campusRepository->filterByName($search);
        $campusList = $campusRepository->findAll();

        $campus = new Campus();
        //Creation formulaire
        $campusForm = $this->createForm(CampusType::class, $campus);
        $campusForm->handleRequest($request);

        //si le formulaire est envoyé et valide
        if ($campusForm->isSubmitted() && $campusForm->isValid()) {
            $em->persist($campus);
            $em->flush();

            $this->addFlash('success', 'Ajout d\'un nouveau campus réussi !');
            return $this->redirectToRoute('admin_campus');
        }

        return $this->render('admin/adminCampus.html.twig', [
            'campus'=> $campusList,
            'campusSearch' => $campusSearch,
            'search' => $search,
            'campusForm' => $campusForm->createView(),
        ]);
    }


    #[Route('/admin/campus/{id}/delete', name: 'campus_delete', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(int $id, CampusRepository $campusRepository, Request $request, EntityManagerInterface $em): Response
    {
        $campus = $campusRepository->find($id);
        if (!$campus){
            throw $this->createNotFoundException('Suppression impossible');
        }
        //CSRF token
        if ($this->isCsrfTokenValid('delete-campus' . $campus->getId(), $request->query->get('_token'))) {
            $em->remove($campus);
            $em->flush();

            $this->addFlash('success', 'Sortie supprimée avec succès!');
        } else {
            $this->addFlash('danger', 'Token de sécurité invalide.');
        }
        return $this->redirectToRoute('admin_campus');
    }

    #[Route('/admin/villes', name: 'admin_villes', methods: ['GET', 'POST'])]
    #[IsGranted("ROLE_ADMIN")]
    public function adminVilles(VilleRepository $villeRepository, Request $request, EntityManagerInterface $em): Response
    {
        //on récupere les noms pour la datalist
        $liste = $villeRepository->getNomVillesPourDatalist();

        //on crée un formulaire de filtrage
        $filtreForm = $this->createForm(VillesFiltreesType::class);
        $filtreForm->handleRequest($request);

        //traitement du filtre
        $nomRecherche = null;
        if ($filtreForm->isSubmitted() && $filtreForm->isValid()) {
            $data = $filtreForm->getData();
            $nomRecherche = $data['nom'];
        }
        //requete des villes (si pas de submit du filtre : equivalent a un findAll)
        $villes = $villeRepository->findVillesByNom($nomRecherche);

        //formulaire d'ajout de ville
        //on crée une nouvelle ville
        $ville = new Ville();
        //on crée le formulaire et on y met la ville
        $villesForm = $this->createForm(VilleType::class, $ville);
        $villesForm->handleRequest($request);
        //si le formulaire est envoyé et valide
        if ($villesForm->isSubmitted() && $villesForm->isValid()) {
            $em->persist($ville);
            $em->flush();
            $this->addFlash('success', 'Ajout de ville réussi !');
            return $this->redirectToRoute('admin_villes');
        }

        return $this->render('admin/adminVilles.html.twig', [
            'listeNoms' => $liste,
            'filtreForm' => $filtreForm,
            'villesForm' => $villesForm,
            'villes' => $villes,
        ]);
    }

    #[Route('/admin/villes/delete/{id}', name: 'admin_deleteVille', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted("ROLE_ADMIN")]
    public function deleteVille(Ville $ville, EntityManagerInterface $em, Request $request): Response
    {
        //on valide le token
        if($this->isCsrfTokenValid('delete'.$ville->getId(), $request->query->get('_token'))){
            //si token valide : on supprime
            $em->remove($ville);
            $em->flush();
            $this->addFlash('success', 'La ville a bien été supprimée !');
        } else {
            //sinon, on renvoie un message d'erreur
            $this->addFlash('danger', 'Impossible de supprimer la ville !');
        }
        return $this->redirectToRoute('admin_villes');
    }

    #[Route('/admin/villes/update/{id}', name: 'admin_updateVille', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted("ROLE_ADMIN")]
    public function updateVille(Ville $ville, Request $request, EntityManagerInterface $em): Response
    {
        $villeForm = $this->createForm(VilleType::class, $ville);
        $villeForm->handleRequest($request);

        if ($villeForm->isSubmitted() && $villeForm->isValid()) {
            $em->flush();
            $this->addFlash('success', 'La ville a bien été modifiée !');
            return $this->redirectToRoute('admin_villes');
        }
        return $this->render('admin/adminVillesUpdate.html.twig', [
            'ville' => $ville,
            'villeForm' => $villeForm,
        ]);
    }


    //affichage liste utilisateurs en mode admin
    #[Route('/admin/users', name: 'admin_users', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function adminShowUsers(Request $request, UtilisateurRepository $utilisateurRepository, CampusRepository $campusRepository, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $id = $request->request->get('id');
            $utilisateur = $utilisateurRepository->find($id);

            if ($utilisateur) {
                $tokenId = $utilisateur->isActif() ? 'desactive-' . $utilisateur->getId() : 'reactive-' . $utilisateur->getId();

                if ($this->isCsrfTokenValid($tokenId, $request->request->get('csrf_token'))) {
                    $utilisateur->setActif(!$utilisateur->isActif());
                    $em->flush();

                    if ($utilisateur->isActif()) {
                        $this->addFlash('success', 'Utilisateur réactivé avec succès !');
                    } else {
                        $this->addFlash('success', 'Utilisateur désactivé avec succès !');
                    }
                }
            }

            return $this->redirect($request->headers->get('referer'));
        }

        $campus = $request->query->get('campus');

        $listeUtilisateurs = $campus
            ? $utilisateurRepository->getUsersPourDataList(['campus' => $campus])
            : $utilisateurRepository->findAll();

        $listeCampus = $campusRepository->findAll();

        return $this->render('admin/adminUsers.html.twig', [
            'utilisateurs' => $listeUtilisateurs,
            'campus' => $listeCampus,
        ]);
    }

    //modification d'un utilisateur en mode admin
    #[Route('/admin/users/update/{id}', name: 'adminUsers_update', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(int $id, UtilisateurRepository $utilisateurRepository, Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $em): Response
    {
        // récupère utilisateur // id dans l'URL
        $utilisateur = $utilisateurRepository->find($id);

        // s'il n'existe pas en bdd, on déclenche une erreur 404
        if (!$utilisateur) {
            throw $this->createNotFoundException('Cet utilisateur n\'existe pas.');
        }
        // notre formulaire, associé à l'entité vide
        $updateForm = $this->createForm(UtilisateurType::class, $utilisateur, [
            'is_admin' => true,
        ]);

        // récupère les données du form et les injecter
        $updateForm->handleRequest($request);

        // si le formulaire est soumis et valide...
        if ($updateForm->isSubmitted() && $updateForm->isValid()) {

            $utilisateur->setPassword(
                $passwordHasher->hashPassword($utilisateur, $updateForm->get('password')->getData())
            );

            /** @var UploadedFile $image */
            $imageFile = $updateForm->get('image')->getData();
            if ($imageFile) {
                $newFilename = uniqid() . '.' . $imageFile->guessExtension();

                // On déplace le fichier uploadé dans un répertoire présent dans "public"
                try {
                    $imageFile->move(
                        $this->getParameter('app.project_images_directory'),
                        $newFilename
                    );
                    $utilisateur->setFilename($newFilename);
                } catch (FileException $e) {

                }
                $this->addFlash('success', 'Profil utilisateur modifié avec succès!');
            }
            $em->persist($utilisateur);
            $em->flush();
            return $this->redirectToRoute('admin_users');
        }

        // affiche le formulaire
        return $this->render('admin/adminUsers_update.html.twig', [
            'updateForm' => $updateForm
        ]);
    }

    //créer un utilisateur en mode admin
    #[Route('/admin/users/create', name: 'adminUsers_create', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ADMIN')]

    public function create(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $em): Response
    {

        // notre entité vide
        $utilisateur = new Utilisateur();
        // notre formulaire, associée à l'entité vide
        $utilisateurForm = $this->createForm(UtilisateurType::class, $utilisateur);

        // récupère les données du form et les injecte dans notre $sortie
        $utilisateurForm->handleRequest($request);


        // si le formulaire est soumis et est valide
        if ($utilisateurForm->isSubmitted() && $utilisateurForm->isValid()) {

            $utilisateur->setActif(true);
            $utilisateur->setRoles(['ROLE_USER']);

            // hashage du mdp
            $hashedPassword = $passwordHasher->hashPassword($utilisateur, $utilisateur->getPassword());
            $utilisateur->setPassword($hashedPassword);

            /** @var UploadedFile $image */
            $imageFile = $utilisateurForm->get('image')->getData();
            if ($imageFile) {
                $newFilename = uniqid() . '.' . $imageFile->guessExtension();

                // On déplace le fichier uploadé dans un répertoire présent dans "public"
                try {
                    $imageFile->move(
                        $this->getParameter('app.project_images_directory'),
                        $newFilename
                    );
                    $utilisateur->setFilename($newFilename);
                } catch (FileException $e) {
                    // handle exception
                }
            }

            // sauvegarde en bdd
            $em->persist($utilisateur);
            $em->flush();

            $this->addFlash('success', 'Un nouvel utilisateur a été créé');
            return $this->redirectToRoute('profil_show', ['id' => $utilisateur->getId()]);

        }
        // affiche le formulaire
        return $this->render('admin/adminUsers_create.html.twig', [

            'utilisateurForm' => $utilisateurForm,
            'utilisateur' => $utilisateur,
        ]);
    }

}

