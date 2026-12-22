<?php

namespace App\Tests\Functional\Migrations;

use app\Migrations\Version20261221100000;
use App\Tests\Functional\DatabasePrimer;
use App\Tests\PHPUnit\SkipDatabaseRollback;
use App\Tests\Support\Builder\UserBuilder;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use Psr\Log\NullLogger;

// Migration classes are not autoloaded (see Version20211223205749Test).
require_once dirname(__DIR__, 3) . '/src/Migrations/Version20261221100000_oauth2_server_bundle.php';

/**
 * The switch from the OAuth server of FOSOAuthServerBundle to the one of
 * league/oauth2-server-bundle must not take anything away from the former
 * version of the application: it keeps running on the same database, and can
 * be put back if the new one has to be given up.
 *
 * The test database already went through the migration. The test removes
 * what the migration made, seeds the tables of the former bundle the way the
 * former version fills them, replays the migration, and checks that:
 *  - the clients are carried over (same public id, secret hashed, grants renamed);
 *  - the tables of the former bundle hold the same rows, and answer the queries
 *    of the former version;
 *  - undoing the migration leaves the former tables as they were.
 *
 * The ALTER/CREATE/DROP statements commit implicitly, so the test cannot run
 * inside the per-test transaction: it owns its cleanup, and ends with the
 * migration replayed.
 *
 * @internal
 */
class Version20261221100000Test extends DatabasePrimer implements SkipDatabaseRollback
{
    private const FORMER_TABLES = ['client', 'users_clients', 'access_token', 'refresh_token', 'auth_code'];
    private const NEW_TABLES = ['users_oauth2_clients', 'oauth2_access_token', 'oauth2_refresh_token', 'oauth2_authorization_code', 'oauth2_client'];

    private Connection $connection;

    /** @var null|int */
    private $userId;

    protected function setUp(): void
    {
        $kernel = static::bootKernel();
        $this->connection = $kernel->getContainer()->get('doctrine.dbal.default_connection');
        $this->removeWhatTheMigrationMade();
    }

    protected function tearDown(): void
    {
        // Back to the state the other tests expect: migrated, and empty
        if (!$this->tableExists('oauth2_client')) {
            $this->runMigration('up');
        }
        foreach (array_merge(self::NEW_TABLES, ['access_token', 'refresh_token', 'auth_code', 'users_clients', 'client']) as $table) {
            $this->connection->executeStatement('DELETE FROM ' . $table);
        }
        if (null !== $this->userId) {
            $this->connection->executeStatement('DELETE FROM fos_user WHERE id = ?', [$this->userId]);
        }
        parent::tearDown();
    }

    public function testTheClientsAreCarriedOverWithTheirPublicIdAndAHashedSecret(): void
    {
        [$passwordClient, $withoutGrant] = $this->seedFormerClients();

        $this->runMigration('up');

        $client = $this->connection->fetchAssociative('SELECT * FROM oauth2_client WHERE identifier = ?', [$passwordClient . '_abc']);
        $this->assertNotFalse($client, 'The client keeps its public id: <id>_<random id>.');
        $this->assertTrue(password_verify('topsecret', $client['secret']));
        $this->assertNotSame('topsecret', $client['secret']);
        // "token" is the former name of the implicit grant; the extension grant is dropped
        $this->assertSame('password refresh_token implicit', $client['grants']);
        $this->assertSame('oauth_login', $client['scopes']);
        $this->assertSame('http://client.test/callback', $client['redirect_uris']);
        $this->assertSame('1', (string) $client['active']);

        $switchedOff = $this->connection->fetchAssociative('SELECT * FROM oauth2_client WHERE identifier = ?', [$withoutGrant . '_nogrant']);
        $this->assertSame('0', (string) $switchedOff['active'], 'A client that could use no grant is switched off, not opened to all of them.');
    }

    public function testTheMembersWhoAllowedAClientFollowIt(): void
    {
        [$passwordClient] = $this->seedFormerClients();

        $this->runMigration('up');

        $this->assertEquals(
            [[(string) $this->userId, $passwordClient . '_abc']],
            array_map('array_values', $this->connection->fetchAllAssociative('SELECT user_id, client_identifier FROM users_oauth2_clients'))
        );
    }

    public function testTheTablesOfTheFormerBundleAreLeftAsTheyWere(): void
    {
        $this->seedFormerClients();
        $before = $this->contentOfTheFormerTables();
        $this->assertNotEmpty($before['client']);
        $this->assertNotEmpty($before['users_clients']);
        $this->assertNotEmpty($before['access_token']);

        $this->runMigration('up');

        $this->assertSame($before, $this->contentOfTheFormerTables());
        $this->assertSame('topsecret', $this->connection->fetchOne('SELECT secret FROM client WHERE random_id = ?', ['abc']), 'The former table is not touched, secret included.');
    }

    public function testTheFormerVersionStillAnswersItsQueriesOnTheMigratedDatabase(): void
    {
        [$passwordClient] = $this->seedFormerClients();
        $this->runMigration('up');

        // What the former version asks: the client of a request, the token of a bearer, the services a member allowed
        $client = $this->connection->fetchAssociative('SELECT c.id, c.random_id, c.secret, c.allowed_grant_types FROM client c WHERE c.id = ? AND c.random_id = ?', [$passwordClient, 'abc']);
        $this->assertSame('topsecret', $client['secret']);
        $this->assertContains('password', unserialize($client['allowed_grant_types'], ['allowed_classes' => false]));

        $this->assertSame(
            (string) $this->userId,
            (string) $this->connection->fetchOne('SELECT t.user_id FROM access_token t INNER JOIN client c ON c.id = t.client_id WHERE t.token = ?', ['former-access-token'])
        );
        $this->assertSame(
            (string) $passwordClient,
            (string) $this->connection->fetchOne('SELECT uc.client_id FROM users_clients uc WHERE uc.user_id = ?', [$this->userId])
        );
        $this->assertSame('former-refresh-token', $this->connection->fetchOne('SELECT token FROM refresh_token WHERE client_id = ?', [$passwordClient]));
        $this->assertSame('former-auth-code', $this->connection->fetchOne('SELECT token FROM auth_code WHERE client_id = ?', [$passwordClient]));
    }

    public function testUndoingTheMigrationLeavesTheFormerTablesAsTheyWere(): void
    {
        $this->seedFormerClients();
        $this->runMigration('up');
        $before = $this->contentOfTheFormerTables();

        $this->runMigration('down');

        foreach (self::NEW_TABLES as $table) {
            $this->assertFalse($this->tableExists($table), $table . ' is removed.');
        }
        $this->assertSame($before, $this->contentOfTheFormerTables());
    }

    /**
     * Fills the former tables like the former version did.
     *
     * @return array{int, int} the ids of the client with grants and of the one without
     */
    private function seedFormerClients(): array
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        $user = UserBuilder::aUser()->build();
        $em->persist($user);
        $em->flush();
        $this->userId = $user->getId();

        $this->connection->insert('client', [
            'random_id' => 'abc',
            'redirect_uris' => serialize(['http://client.test/callback']),
            'secret' => 'topsecret',
            'allowed_grant_types' => serialize(['password', 'refresh_token', 'token', 'urn:ietf:params:oauth:grant-type:extension']),
            'allowed_scopes' => 'oauth_login',
        ]);
        $withGrants = (int) $this->connection->lastInsertId();
        $this->connection->insert('client', [
            'random_id' => 'nogrant',
            'redirect_uris' => serialize([]),
            'secret' => 'othersecret',
            'allowed_grant_types' => serialize([]),
        ]);
        $withoutGrant = (int) $this->connection->lastInsertId();

        $this->connection->insert('users_clients', ['user_id' => $this->userId, 'client_id' => $withGrants]);
        $this->connection->insert('access_token', ['client_id' => $withGrants, 'user_id' => $this->userId, 'token' => 'former-access-token', 'expires_at' => time() + 3600, 'scope' => 'oauth_login']);
        $this->connection->insert('refresh_token', ['client_id' => $withGrants, 'user_id' => $this->userId, 'token' => 'former-refresh-token', 'expires_at' => time() + 3600, 'scope' => 'oauth_login']);
        $this->connection->insert('auth_code', ['client_id' => $withGrants, 'user_id' => $this->userId, 'token' => 'former-auth-code', 'redirect_uri' => 'http://client.test/callback', 'expires_at' => time() + 60, 'scope' => 'oauth_login']);

        return [$withGrants, $withoutGrant];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function contentOfTheFormerTables(): array
    {
        $content = [];
        foreach (self::FORMER_TABLES as $table) {
            $content[$table] = $this->connection->fetchAllAssociative('SELECT * FROM ' . $table . ' ORDER BY 1, 2');
        }

        return $content;
    }

    private function removeWhatTheMigrationMade(): void
    {
        if ($this->tableExists('oauth2_client')) {
            $this->runMigration('down');
        }
    }

    private function runMigration(string $direction): void
    {
        $migration = new Version20261221100000($this->connection, new NullLogger());
        $migration->{$direction}(new Schema());
        foreach ($migration->getSql() as $query) {
            $this->connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }
    }

    private function tableExists(string $name): bool
    {
        return false !== $this->connection->fetchOne('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$name]);
    }
}
