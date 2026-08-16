<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Form\UtilisateurType;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UtilisateurController extends AbstractController
{
    #[Route('/profil/{id}', name: 'profil_show', requirements: ['id'=>'\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function show(Utilisateur $user): Response
    {
        return $this->render('utilisateur/profil.html.twig', [
            'utilisateur' => $user,
        ]);
    }

    //modification de son profil
    #[Route('/update/{id}', name: 'profil_update', requirements: ['id'=>'\d+'], methods: ['GET','POST'])]
    #[IsGranted('ROLE_USER')]
    public function update(int $id, UtilisateurRepository $utilisateurRepository, Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher): Response
    {
        //récupération de l'utilisateur connecté
        /** @var Utilisateur|null $user */
        $user = $this->getUser();
        //on vérifie que le profil est bien celui de l'utilisateur connecté
        if ($user->getId() !== $id) {
            throw $this->createAccessDeniedException('Seul l\'utilisateur connecté peut modifier son profil !');
        }
        // récupère user en fonction de l'id présent dans l'URL
        $utilisateur = $utilisateurRepository->find($id);

        // s'il n'existe pas en bdd, on déclenche une erreur 404
        if (!$utilisateur) {
            throw $this->createNotFoundException('Cet utilisateur n\'existe pas.');
        }
        // notre formulaire, associée à l'entité vide
        $updateForm = $this->createForm(UtilisateurType::class, $utilisateur);
        // récupère les données du form et les injecter
        $updateForm->handleRequest($request);

        // si le formulaire est soumis et valide...
        if ($updateForm->isSubmitted() && $updateForm->isValid()) {

            $user->setPassword(
                $passwordHasher->hashPassword($user,$updateForm->get('password')->getData()));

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
                    $user->setFilename($newFilename);
                } catch (FileException $e) {
                    // handle exception
                }
            }
                    $em->persist($utilisateur);
                    $em->flush();
                    return $this->redirectToRoute('profil_show', ['id' => $utilisateur->getId()]);
                }

                // affiche le formulaire
                return $this->render('utilisateur/update.html.twig', [
                    'updateForm' => $updateForm
                ]);
            }
        }


