<?php

namespace App\EventListener;

use App\Event\PeriodPositionFreedEvent;
use App\Service\PeriodPositionFreeLogService;
use Doctrine\ORM\EntityManager;
use Monolog\Logger;
use Doctrine\ORM\ORMException;

class PeriodPositionFreeLogEventListener
{
    protected $em;
    protected $logger;

    public function __construct(EntityManager $entityManager, Logger $logger, private readonly PeriodPositionFreeLogService $periodPositionFreeLogService)
    {
        $this->em = $entityManager;
        $this->logger = $logger;
    }

    /**
     * @throws ORMException
     */
    public function onPeriodPositionFreed(PeriodPositionFreedEvent $event)
    {
        $this->logger->info('PeriodPosition Free Log Listener: onPeriodPositionFreed');
        $log = $this->periodPositionFreeLogService->initPeriodPositionFreeLog($event->getPeriodPosition(), $event->getBeneficiary(), $event->getBookedTime());
        $this->em->persist($log);
        $this->em->flush();
    }
}
