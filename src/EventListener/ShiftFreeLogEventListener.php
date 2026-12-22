<?php

namespace App\EventListener;

use App\Event\ShiftFreedEvent;
use App\Service\ShiftFreeLogService;
use Doctrine\ORM\EntityManager;
use Monolog\Logger;
use Doctrine\ORM\ORMException;

class ShiftFreeLogEventListener
{
    protected $em;
    protected $logger;

    public function __construct(EntityManager $entityManager, Logger $logger, private readonly ShiftFreeLogService $shiftFreeLogService)
    {
        $this->em = $entityManager;
        $this->logger = $logger;
    }

    /**
     * @throws ORMException
     */
    public function onShiftFreed(ShiftFreedEvent $event)
    {
        $this->logger->info('Shift Free Log Listener: onShiftFreed');
        $log = $this->shiftFreeLogService->initShiftFreeLog($event->getShift(), $event->getBeneficiary(), $event->getFixe(), $event->getReason());
        $this->em->persist($log);
        $this->em->flush();
    }
}
