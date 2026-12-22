<?php

namespace App\Twig\Extension;

use App\Service\BeneficiaryService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class BeneficiaryExtension extends AbstractExtension
{
    public function __construct(private readonly BeneficiaryService $beneficiaryService)
    {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('print_with_number_and_status_icon', [$this->beneficiaryService, 'getDisplayNameWithMemberNumberAndStatusIcon']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('is_new_beneficiary', [$this->beneficiaryService, 'isNew']),
        ];
    }
}
