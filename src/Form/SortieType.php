<?php

namespace App\Form;

use App\Entity\Campus;
use App\Entity\Etat;
use App\Entity\Lieu;
use App\Entity\Sortie;
use App\Entity\Utilisateur;
use App\Entity\Ville;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Http\EventListener\DefaultLogoutListener;

class SortieType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', null, [
                'label' => 'Nom de la sortie'
            ])
            ->add('dateHeureDebut', DateTimeType::class, [
                'html5'=>true,
                'widget' => 'single_text',
                'label' => 'Date et heure de la sortie'
            ])
            ->add('duree', IntegerType::class, [
                'label' => 'Durée (en minutes)',
                'data' => '60',
            ])

            ->add('dateLimiteInscription', DateType::class, [
                'html5'=> true,
                'widget' => 'single_text',
                'label' => 'Date limite d\'inscription',
            ])

            ->add('nbInscriptionMax', IntegerType::class, [
                'label' => 'Nombre de places'
            ])
            ->add('infosSortie', TextareaType::class, [
                'label' => 'Description et infos',
                'attr' => [
                    'rows' => 10,
                    'cols' => 50,
                ]
            ])

            ->add('campus', EntityType::class, [
                'disabled' => true,
                'class' => Campus::class,
                'choice_label' => 'nom',
            ])
            ->add('lieu', EntityType::class, [
                'class' => Lieu::class,
                'choice_label' => 'nom',
                'label' => 'Lieu',
                'placeholder' => 'Choisissez un lieu',

                'choice_attr' => function (?Lieu $lieu) {
                    if ($lieu === null) {
                        return [];
                    }

                    return [
                        'data-rue' => $lieu->getRue(),
                        'data-latitude' => $lieu->getLatitude(),
                        'data-longitude' => $lieu->getLongitude(),
                        'data-code-postal' => $lieu->getVilles()?->getCodePostal(),
                    ];
                },
            ])

            // Ces champs servent uniquement à l'affichage
            ->add('rue', TextType::class, [
                'mapped' => false,
                'required' => false,
                'disabled' => true,
                'label' => 'Rue',
            ])

            ->add('latitude', NumberType::class, [
                'mapped' => false,
                'required' => false,
                'disabled' => true,
                'label' => 'Latitude',
            ])

            ->add('longitude', NumberType::class, [
                'mapped' => false,
                'required' => false,
                'disabled' => true,
                'label' => 'Longitude',
            ])

            ->add('codePostal', TextType::class, [
                'mapped' => false,
                'required' => false,
                'disabled' => true,
                'label' => 'Code postal',
            ])

            ->add('save', SubmitType::class, [
                'label' => 'Enregistrer',
                'attr' => [
                    'class' => 'btnSave'
                ]
            ])
            ->add('published', SubmitType::class, [
                'label' => 'Publier',
                'attr' => [
                    'class' => 'btnPublished'
                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Sortie::class,
        ]);
    }
}
