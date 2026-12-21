<?php

declare(strict_types=1);

namespace app\Migrations;

use App\EventListener\SetFirstPasswordListener;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Gives the role "password to set" to the users who never logged in.
 *
 * Works on the table (roles is a serialized array, as at the time of this
 * migration) rather than on the User entity, whose mapping has moved on since.
 */
final class Version20190402014558_add_role_to_never_logged_user extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        foreach ($this->neverLoggedUsers() as [$id, $roles]) {
            if (!in_array(SetFirstPasswordListener::ROLE_PASSWORD_TO_SET, $roles, true)) {
                $roles[] = SetFirstPasswordListener::ROLE_PASSWORD_TO_SET;
                $this->addSql('UPDATE fos_user SET roles = ? WHERE id = ?', [serialize($roles), $id]);
            }
        }
    }

    public function down(Schema $schema): void
    {
        foreach ($this->neverLoggedUsers() as [$id, $roles]) {
            if (in_array(SetFirstPasswordListener::ROLE_PASSWORD_TO_SET, $roles, true)) {
                $roles = array_values(array_diff($roles, [SetFirstPasswordListener::ROLE_PASSWORD_TO_SET]));
                $this->addSql('UPDATE fos_user SET roles = ? WHERE id = ?', [serialize($roles), $id]);
            }
        }
    }

    /**
     * @return iterable<int, array{0: int|string, 1: array<int, string>}>
     */
    private function neverLoggedUsers(): iterable
    {
        foreach ($this->connection->fetchAllAssociative('SELECT id, roles FROM fos_user WHERE last_login IS NULL') as $row) {
            $roles = unserialize((string) $row['roles'], ['allowed_classes' => false]);

            yield [$row['id'], is_array($roles) ? $roles : []];
        }
    }
}
