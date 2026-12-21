<?php

namespace App\Twig\Extension;

use App\Service\GravatarService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * {{ gravatar(email, size) }}.
 */
class GravatarExtension extends AbstractExtension
{
    /** @var GravatarService */
    private $gravatarService;

    public function __construct(GravatarService $gravatarService)
    {
        $this->gravatarService = $gravatarService;
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('gravatar', $this->gravatarService->getUrl(...)),
        ];
    }
}
