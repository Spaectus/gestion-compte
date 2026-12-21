<?php

namespace App\Command;

use App\DataFixtures\Purger\CustomPurgerFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'app:custom-purge', description: 'Purges the database with a custom purger.')]
class CustomPurgerCommand extends Command
{
    private $entityManager;
    private $purgerFactory;

    public function __construct(EntityManagerInterface $entityManager, CustomPurgerFactory $purgerFactory)
    {
        $this->entityManager = $entityManager;
        $this->purgerFactory = $purgerFactory;
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setHelp('This command allows you to purge the database while excluding specific tables (migration_versions, dynamic_content)')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $purger = $this->purgerFactory->createForEntityManager('default', $this->entityManager, []);
        $purger->purge();

        $output->writeln('Database purged successfully with custom purger.');

        return 0;
    }
}
