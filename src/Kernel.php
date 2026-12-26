<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        $contents = require $this->getProjectDir() . '/config/bundles.php';
        foreach ($contents as $class => $envs) {
            if ($envs[$this->environment] ?? $envs['all'] ?? false) {
                yield new $class();
            }
        }
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__);
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        // absolute paths: a relative one is resolved from the file of the kernel class, which a subclass moves
        $config = $this->getProjectDir() . '/config';
        $container->import($config . '/{packages}/*.yaml');
        $container->import($config . '/{packages}/' . $this->environment . '/*.yaml');
        $container->import($config . '/services.yaml');
        $container->import($config . '/{services}_' . $this->environment . '.yaml');

        $container->parameters()
            ->set('container.dumper.inline_class_loader', $this->debug)
            ->set('container.dumper.inline_factories', true)
        ;
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $config = $this->getProjectDir() . '/config';
        $routes->import($config . '/{routes}/' . $this->environment . '/*.yaml');
        $routes->import($config . '/{routes}/*.yaml');
        $routes->import($config . '/routes.yaml');
    }

    protected function build(ContainerBuilder $container): void
    {
        $container->addResource(new FileResource($this->getProjectDir() . '/config/bundles.php'));
    }
}
