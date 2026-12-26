<?php

namespace App\Tests\Support\Kernel;

use App\Kernel;
use App\Providers\Helloasso\HelloassoClient;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The application kernel with the clients of remote services replaced by
 * fakes (private services cannot be replaced from a test container). Used
 * through UsesFakeRemoteServices.
 *
 * @internal
 */
class FakeRemoteServicesKernel extends Kernel
{
    protected function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new class implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                $container->getDefinition(HelloassoClient::class)->setClass(FakeHelloassoClient::class);
            }
        });
    }
}
