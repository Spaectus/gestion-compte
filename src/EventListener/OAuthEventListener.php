<?php

namespace App\EventListener;

use Doctrine\ORM\EntityManager;
use FOS\OAuthServerBundle\Event\AbstractAuthorizationEvent;
use FOS\OAuthServerBundle\Event\PostAuthorizationEvent;
use FOS\OAuthServerBundle\Event\PreAuthorizationEvent;
use App\Entity\User;

class OAuthEventListener
{
    protected $em;

    public function __construct(EntityManager $entityManager)
    {
        $this->em = $entityManager;
    }

    public function onPreAuthorizationProcess(PreAuthorizationEvent $event)
    {
        if ($user = $this->getUser($event)) {
            $event->setAuthorizedClient(
                $user->isAuthorizedClient($event->getClient())
            );
        }
    }

    public function onPostAuthorizationProcess(PostAuthorizationEvent $event)
    {
        if ($event->isAuthorizedClient()) {
            if (null !== $client = $event->getClient()) {
                $user = $this->getUser($event);
                $user->addClient($client);
                $this->em->persist($user);
                $this->em->flush();
            }
        }
    }

    protected function getUser(AbstractAuthorizationEvent $event)
    {
        return $this->em->getRepository(User::class)->findOneBy(['username' => $event->getUser()->getUsername()]);
    }
}
