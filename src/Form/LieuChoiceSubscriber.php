<?php

namespace App\Form;

use App\Entity\Lieu;
use App\Entity\Sortie;
use App\Repository\LieuRepository;
use App\Repository\SortieRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\Event\PreSetDataEvent;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

class LieuChoiceSubscriber extends \App\Repository\LieuRepository implements EventSubscriberInterface
{

    public function __construct(private LieuRepository $lieuRepository)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            FormEvents::POST_SUBMIT => 'onPostSubmit',
        ];
    }

    public function onPostSubmit(PreSetDataEvent $event): void
    {
        $lieu = $event->getData();

        if (!$lieu instanceof Lieu) {
            return;
        }

        $form = $event->getForm();
        $data = $form->getData();

        $data->setRue($lieu->getRue());
        $data->setLongitude($lieu->getLongitude());
        $data->setLatitude($lieu->getLatitude());
    }

}

