<?php

namespace App\Twig\Extension;

use App\Service\MembershipService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class MembershipExtension extends AbstractExtension
{
    public function __construct(private readonly MembershipService $membershipService)
    {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('can_register', $this->membershipService->canRegister(...)),
            new TwigFilter('remainder', $this->membershipService->getRemainder(...)),
            new TwigFilter('uptodate', $this->membershipService->isUptodate(...)),
            new TwigFilter('expire', $this->membershipService->getExpire(...)),
        ];
    }
}
