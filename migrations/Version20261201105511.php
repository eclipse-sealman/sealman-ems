<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * ! Migration file MUST **NOT** BE dependent on application code.
 *
 * @see development/Doctrine migrations.md for more details and example queries
 *
 * Migration from version 0.2.1
 * Migration for issue #25 Minor update to v0.3.0 (Secrets renewal with previous secret value handling)
 */
final class Version20261201105511 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE device_secret ADD fallback_secret_value LONGTEXT DEFAULT NULL');
    }
}
