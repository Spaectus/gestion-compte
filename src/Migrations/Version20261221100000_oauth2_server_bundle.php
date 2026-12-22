<?php

declare(strict_types=1);

namespace app\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;

/**
 * From friendsofsymfony/oauth-server-bundle to league/oauth2-server-bundle,
 * without removing anything: the tables of the former bundle (client,
 * access_token, refresh_token, auth_code, users_clients) stay as they are, so
 * the former version of the application keeps working on the same database
 * and can be put back if the new one has to be given up. A later migration
 * drops them once the new version is settled.
 *
 * The clients are copied: their public id (client_id) stays what it was
 * ("<id>_<random id>"), so do the tools that use it; the secret is stored
 * hashed from now on (the server checks it with password_verify()); the
 * allowed grants and scopes, the redirection URIs, the service and the
 * members who allowed the client follow (in users_oauth2_clients).
 *
 * The copy is made once: a client created or changed afterwards in one of the
 * two versions is not seen by the other. The tokens, refresh tokens and
 * authorization codes already issued are NOT carried over (they are of
 * another format): every tool and every member connects once more.
 */
final class Version20261221100000 extends AbstractMigration
{
    private const OLD_GRANT_NAMES = ['token' => 'implicit'];
    private const KNOWN_GRANTS = ['authorization_code', 'client_credentials', 'password', 'refresh_token', 'implicit'];

    public function getDescription(): string
    {
        return 'Add the tables of league/oauth2-server-bundle next to those of FOSOAuthServerBundle, copying the clients';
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

        // The members who allowed a client, identified by the new public id (the former table is left alone)
        $this->addSql('CREATE TABLE users_oauth2_clients (user_id INT NOT NULL, client_identifier VARCHAR(80) NOT NULL, INDEX IDX_8768B353A76ED395 (user_id), INDEX IDX_8768B353E77ABE2B (client_identifier), PRIMARY KEY(user_id, client_identifier)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB ROW_FORMAT = DYNAMIC');
        $this->addSql('ALTER TABLE users_oauth2_clients ADD CONSTRAINT FK_8768B353A76ED395 FOREIGN KEY (user_id) REFERENCES fos_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE users_oauth2_clients ADD CONSTRAINT FK_8768B353E77ABE2B FOREIGN KEY (client_identifier) REFERENCES oauth2_client (identifier) ON DELETE CASCADE');
        $this->addSql('INSERT INTO users_oauth2_clients (user_id, client_identifier) SELECT uc.user_id, CONCAT(c.id, \'_\', c.random_id) FROM users_clients uc INNER JOIN client c ON c.id = uc.client_id');
    }

    /**
     * Removes what up() created. The former tables were never touched, so the
     * former version finds its clients as they were. What is lost: the clients
     * created, and the changes made to the clients, with the new version.
     */
    public function down(Schema $schema): void
    {
        $this->abortIf(!$this->connection->getDatabasePlatform() instanceof AbstractMySQLPlatform, 'Migration can only be executed safely on \'mysql\'.');

        $this->addSql('DROP TABLE users_oauth2_clients');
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
