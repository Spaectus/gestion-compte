<?php

namespace App\Twig\Extension;

use App\Entity\Beneficiary;
use App\Entity\ProcessUpdate;
use App\Entity\Shift;
use Doctrine\Persistence\ManagerRegistry;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class ProcessUpdateExtension extends AbstractExtension
{
    public function __construct(private readonly ManagerRegistry $doctrine)
    {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('last_shift_date', $this->last_shift_date(...)),
            new TwigFilter('updates_list_from_date', $this->updates_list_from_date(...)),
            new TwigFilter('count_updates_list_from_date', $this->count_updates_list_from_date(...)),
            new TwigFilter('w3c_to_date', $this->w3c_to_date(...)),
        ];
    }

    // can return null in sore rare cases
    public function last_shift_date(Beneficiary $beneficiary)
    {
        $lastShifted = $this->doctrine->getManager()->getRepository(Shift::class)->findLastShifted($beneficiary);
        if ($lastShifted) {
            return $lastShifted->getStart();
        }

        return $beneficiary->getUser()->getLastLogin();
    }

    public function updates_list_from_date(\DateTime $date)
    {
        return $this->doctrine->getManager()->getRepository(ProcessUpdate::class)->findFrom($date);
    }

    public function count_updates_list_from_date(\DateTime $date)
    {
        return $this->doctrine->getManager()->getRepository(ProcessUpdate::class)->countFrom($date);
    }

    public function w3c_to_date($w3c)
    {
        return \DateTime::createFromFormat(\DateTimeInterface::W3C, $w3c);
    }
}
