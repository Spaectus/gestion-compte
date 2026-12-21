<?php

namespace App\DataFixtures\ORM;

use App\DataFixtures\FixturesConstants;
use App\Entity\Client;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\OrderedFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use App\Entity\Service;

class ClientFixtures extends Fixture implements FixtureGroupInterface, OrderedFixtureInterface
{
    public function load(ObjectManager $manager): void
    {

        $clientCounts = FixturesConstants::CLIENTS_COUNT;

        for ($i = 1; $i <= $clientCounts; ++$i) {
            // The secret of the fixtures is 'secret_N', stored hashed as the OAuth2 server wants
            $client = new Client('client ' . $i, 'client_id_' . $i, password_hash('secret_' . $i, PASSWORD_BCRYPT, ['cost' => 4]));
            $client->setRedirectUriStrings(['http://example.com/callback_' . $i]);
            $client->setGrantNames(['password', 'refresh_token']);

            $client->setService($this->getReference('service_' . $i, Service::class));

            $this->addReference('client_' . $i, $client);

            $manager->persist($client);
        }

        $manager->flush();

        echo $clientCounts . " clients created\n";

    }

    public static function getGroups(): array
    {
        return ['period'];
    }

    public function getOrder(): int
    {
        return 7;
    }
}
