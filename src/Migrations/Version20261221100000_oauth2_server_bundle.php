<?php

declare(strict_types=1);

namespace app\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;

/**
 * From friendsofsymfony/oauth-server-bundle to league/oauth2-server-bundle.
 *
 * The clients are carried over: their public id (client_id) stays what it was
 * ("<id>_<random id>"), so do the tools that use it; the secret is stored
 * hashed from now on (the server checks it with password_verify()); the
 * allowed grants and scopes, the redirection URIs, the service and the
 * members who allowed the client follow.
 *
 * The tokens, refresh tokens and authorization codes already issued are NOT
 * carried over (they are of another format): every tool and every member
 * connects once more.
 */
final class Version20261221100000 extends AbstractMigration
{
    private const OLD_GRANT_NAMES = ['token' => 'implicit'];
    private const KNOWN_GRANTS = ['authorization_code', 'client_credentials', 'password', 'refresh_token', 'implicit'];

    public function getDescription(): string
    {
        return 'Replace the tables of FOSOAuthServerBundle by those of league/oauth2-server-bundle, keeping the clients';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('CREATE TABLE oauth2_client (identifier VARCHAR(80) NOT NULL, service_id INT DEFAULT NULL, name VARCHAR(128) NOT NULL, secret VARCHAR(128) DEFAULT NULL, redirect_uris TEXT DEFAULT NULL COMMENT \'(DC2Type:oauth2_redirect_uri)\', grants TEXT DEFAULT NULL COMMENT \'(DC2Type:oauth2_grant)\', scopes TEXT DEFAULT NULL COMMENT \'(DC2Type:oauth2_scope)\', active TINYINT(1) NOT NULL, allow_plain_text_pkce TINYINT(1) DEFAULT 0 NOT NULL, INDEX IDX_669FF9C9ED5CA9E6 (service_id), PRIMARY KEY(identifier)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB ROW_FORMAT = DYNAMIC');
        $this->addSql('CREATE TABLE oauth2_authorization_code (identifier CHAR(80) NOT NULL, client VARCHAR(80) NOT NULL, expiry DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', user_identifier VARCHAR(128) DEFAULT NULL, scopes TEXT DEFAULT NULL COMMENT \'(DC2Type:oauth2_scope)\', revoked TINYINT(1) NOT NULL, INDEX IDX_509FEF5FC7440455 (client), PRIMARY KEY(identifier)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB ROW_FORMAT = DYNAMIC');
        $this->addSql('CREATE TABLE oauth2_refresh_token (identifier CHAR(80) NOT NULL, access_token CHAR(80) DEFAULT NULL, expiry DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', revoked TINYINT(1) NOT NULL, INDEX IDX_4DD90732B6A2DD68 (access_token), PRIMARY KEY(identifier)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB ROW_FORMAT = DYNAMIC');
        $this->addSql('CREATE TABLE oauth2_access_token (identifier CHAR(80) NOT NULL, client VARCHAR(80) NOT NULL, expiry DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', user_identifier VARCHAR(128) DEFAULT NULL, scopes TEXT DEFAULT NULL COMMENT \'(DC2Type:oauth2_scope)\', revoked TINYINT(1) NOT NULL, INDEX IDX_454D9673C7440455 (client), PRIMARY KEY(identifier)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB ROW_FORMAT = DYNAMIC');
        $this->addSql('ALTER TABLE oauth2_client ADD CONSTRAINT FK_669FF9C9ED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
        $this->addSql('ALTER TABLE oauth2_authorization_code ADD CONSTRAINT FK_509FEF5FC7440455 FOREIGN KEY (client) REFERENCES oauth2_client (identifier) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE oauth2_refresh_token ADD CONSTRAINT FK_4DD90732B6A2DD68 FOREIGN KEY (access_token) REFERENCES oauth2_access_token (identifier) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE oauth2_access_token ADD CONSTRAINT FK_454D9673C7440455 FOREIGN KEY (client) REFERENCES oauth2_client (identifier) ON DELETE CASCADE');

        // The clients (read now, while the old table is still there)
        $clients = $this->connection->fetchAllAssociative(
            'SELECT c.id, c.random_id, c.service_id, c.redirect_uris, c.secret, c.allowed_grant_types, c.allowed_scopes, s.name AS service_name
             FROM client c LEFT JOIN service s ON s.id = c.service_id'
        );
        foreach ($clients as $client) {
            $identifier = $client['id'] . '_' . $client['random_id'];
            $grants = $this->newGrants($this->unserializeList($client['allowed_grant_types']));
            $scopes = array_values(array_filter(explode(',', (string) $client['allowed_scopes']))) ?: ['oauth_login'];
            $this->addSql(
                'INSERT INTO oauth2_client (identifier, service_id, name, secret, redirect_uris, grants, scopes, active, allow_plain_text_pkce) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)',
                [
                    $identifier,
                    $client['service_id'],
                    mb_substr((string) ($client['service_name'] ?? $identifier), 0, 128),
                    '' === (string) $client['secret'] ? null : password_hash((string) $client['secret'], PASSWORD_BCRYPT),
                    implode(' ', $this->unserializeList($client['redirect_uris'])),
                    // The server lets a client without grant use any of them, while the former one refused
                    // them all: such a client is switched off rather than opened
                    implode(' ', $grants) ?: null,
                    implode(' ', $scopes),
                    [] === $grants ? 0 : 1,
                ]
            );
        }

        // The members who allowed a client are identified by the new public id
        $this->addSql('ALTER TABLE users_clients DROP FOREIGN KEY FK_F0C85ABE19EB6921');
        $this->addSql('DROP INDEX IDX_F0C85ABE19EB6921 ON users_clients');
        $this->addSql('ALTER TABLE users_clients DROP PRIMARY KEY');
        $this->addSql('ALTER TABLE users_clients ADD client_identifier VARCHAR(80) DEFAULT NULL');
        $this->addSql('UPDATE users_clients uc INNER JOIN client c ON c.id = uc.client_id SET uc.client_identifier = CONCAT(c.id, \'_\', c.random_id)');
        $this->addSql('DELETE FROM users_clients WHERE client_identifier IS NULL');
        $this->addSql('ALTER TABLE users_clients DROP client_id, CHANGE client_identifier client_identifier VARCHAR(80) NOT NULL');
        $this->addSql('ALTER TABLE users_clients ADD PRIMARY KEY (user_id, client_identifier)');
        $this->addSql('CREATE INDEX IDX_F0C85ABEE77ABE2B ON users_clients (client_identifier)');
        $this->addSql('ALTER TABLE users_clients ADD CONSTRAINT FK_F0C85ABEE77ABE2B FOREIGN KEY (client_identifier) REFERENCES oauth2_client (identifier) ON DELETE CASCADE');

        $this->addSql('DROP TABLE access_token');
        $this->addSql('DROP TABLE refresh_token');
        $this->addSql('DROP TABLE auth_code');
        $this->addSql('DROP TABLE client');
    }

    /**
     * Gives the former tables back, with the clients. What cannot come back:
     * the tokens, and the secrets, which are only stored hashed now (a client
     * gets its hash as secret: set a new one in the administration).
     */
    public function down(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('CREATE TABLE client (id INT AUTO_INCREMENT NOT NULL, service_id INT DEFAULT NULL, random_id VARCHAR(255) NOT NULL, redirect_uris LONGTEXT NOT NULL COMMENT \'(DC2Type:array)\', secret VARCHAR(255) NOT NULL, allowed_grant_types LONGTEXT NOT NULL COMMENT \'(DC2Type:array)\', allowed_scopes LONGTEXT DEFAULT NULL COMMENT \'(DC2Type:simple_array)\', INDEX IDX_C7440455ED5CA9E6 (service_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE client ADD CONSTRAINT FK_C7440455ED5CA9E6 FOREIGN KEY (service_id) REFERENCES service (id)');
        $this->addSql('CREATE TABLE access_token (id INT AUTO_INCREMENT NOT NULL, client_id INT NOT NULL, user_id INT DEFAULT NULL, token VARCHAR(191) NOT NULL, expires_at INT DEFAULT NULL, scope VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_B6A2DD685F37A13B (token), INDEX IDX_B6A2DD6819EB6921 (client_id), INDEX IDX_B6A2DD68A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE refresh_token (id INT AUTO_INCREMENT NOT NULL, client_id INT NOT NULL, user_id INT DEFAULT NULL, token VARCHAR(191) NOT NULL, expires_at INT DEFAULT NULL, scope VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_C74F21955F37A13B (token), INDEX IDX_C74F219519EB6921 (client_id), INDEX IDX_C74F2195A76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE auth_code (id INT AUTO_INCREMENT NOT NULL, client_id INT NOT NULL, user_id INT DEFAULT NULL, token VARCHAR(191) NOT NULL, redirect_uri LONGTEXT NOT NULL, expires_at INT DEFAULT NULL, scope VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_5933D02C5F37A13B (token), INDEX IDX_5933D02C19EB6921 (client_id), INDEX IDX_5933D02CA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE access_token ADD CONSTRAINT FK_B6A2DD6819EB6921 FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE access_token ADD CONSTRAINT FK_B6A2DD68A76ED395 FOREIGN KEY (user_id) REFERENCES fos_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE refresh_token ADD CONSTRAINT FK_C74F219519EB6921 FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE refresh_token ADD CONSTRAINT FK_C74F2195A76ED395 FOREIGN KEY (user_id) REFERENCES fos_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE auth_code ADD CONSTRAINT FK_5933D02C19EB6921 FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE auth_code ADD CONSTRAINT FK_5933D02CA76ED395 FOREIGN KEY (user_id) REFERENCES fos_user (id) ON DELETE CASCADE');

        // The public id was "<id>_<random id>": a client made since then has none of
        // this shape, its whole identifier becomes its random id.
        $clients = $this->connection->fetchAllAssociative('SELECT identifier, service_id, secret, redirect_uris, grants, scopes FROM oauth2_client');
        foreach ($clients as $client) {
            $grants = array_map(static fn(string $grant): string => 'implicit' === $grant ? 'token' : $grant, array_values(array_filter(explode(' ', (string) $client['grants']))));
            // a client of the former server keeps its public id; the others get a new number
            $former = 1 === preg_match('/^(\d+)_(.+)$/', $client['identifier'], $matches);
            $this->addSql(
                'INSERT INTO client (id, service_id, random_id, redirect_uris, secret, allowed_grant_types, allowed_scopes) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $former ? (int) $matches[1] : null,
                    $client['service_id'],
                    $former ? $matches[2] : $client['identifier'],
                    serialize(array_values(array_filter(explode(' ', (string) $client['redirect_uris'])))),
                    (string) $client['secret'],
                    serialize($grants),
                    str_replace(' ', ',', (string) $client['scopes']) ?: null,
                ]
            );
        }

        $this->addSql('ALTER TABLE users_clients DROP FOREIGN KEY FK_F0C85ABEE77ABE2B');
        $this->addSql('DROP INDEX IDX_F0C85ABEE77ABE2B ON users_clients');
        $this->addSql('ALTER TABLE users_clients DROP PRIMARY KEY');
        $this->addSql('ALTER TABLE users_clients ADD client_id INT DEFAULT NULL');
        $this->addSql('UPDATE users_clients uc INNER JOIN client c ON c.random_id = uc.client_identifier OR CONCAT(c.id, \'_\', c.random_id) = uc.client_identifier SET uc.client_id = c.id');
        $this->addSql('DELETE FROM users_clients WHERE client_id IS NULL');
        $this->addSql('ALTER TABLE users_clients DROP client_identifier, CHANGE client_id client_id INT NOT NULL');
        $this->addSql('ALTER TABLE users_clients ADD PRIMARY KEY (user_id, client_id)');
        $this->addSql('CREATE INDEX IDX_F0C85ABE19EB6921 ON users_clients (client_id)');
        $this->addSql('ALTER TABLE users_clients ADD CONSTRAINT FK_F0C85ABE19EB6921 FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE CASCADE');

        $this->addSql('DROP TABLE oauth2_authorization_code');
        $this->addSql('DROP TABLE oauth2_refresh_token');
        $this->addSql('DROP TABLE oauth2_access_token');
        $this->addSql('DROP TABLE oauth2_client');
    }

    /**
     * @return string[]
     */
    private function unserializeList(?string $serialized): array
    {
        if (null === $serialized || '' === $serialized) {
            return [];
        }
        $list = @unserialize($serialized, ['allowed_classes' => false]);

        return is_array($list) ? array_values(array_filter(array_map('strval', $list))) : [];
    }

    /**
     * @param string[] $grants the grants of the former server
     *
     * @return string[] those the new one knows ("token" is "implicit"; the extension grants are dropped)
     */
    private function newGrants(array $grants): array
    {
        $new = array_map(static fn(string $grant): string => self::OLD_GRANT_NAMES[$grant] ?? $grant, $grants);

        return array_values(array_unique(array_intersect($new, self::KNOWN_GRANTS)));
    }
}
