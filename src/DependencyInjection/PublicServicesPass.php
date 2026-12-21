<?php

namespace App\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Some listeners and controllers still look up Symfony services by name in
 * the container (container->get('twig'), 'router', 'event_dispatcher'), which
 * Symfony 5 kept public and Symfony 6 makes private. Until they are given
 * these services by injection, the three of them stay public.
 */
class PublicServicesPass implements CompilerPassInterface
{
    private const SERVICES = ['twig', 'router', 'event_dispatcher'];

    public function process(ContainerBuilder $container): void
    {
        foreach (self::SERVICES as $id) {
            if ($container->hasAlias($id)) {
                $container->getAlias($id)->setPublic(true);
            } elseif ($container->hasDefinition($id)) {
                $container->getDefinition($id)->setPublic(true);
            }
        }
    }
}
