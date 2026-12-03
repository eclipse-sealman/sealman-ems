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
 * Migration for issue #25 Minor update to v0.3.0 (Add handling of fallback certificates)
 */
final class Version20261201145511 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE certificate ADD fallback_enabled TINYINT NOT NULL, ADD fallback_certificate LONGTEXT DEFAULT NULL, ADD fallback_private_key LONGTEXT DEFAULT NULL, ADD fallback_certificate_ca LONGTEXT DEFAULT NULL, ADD fallback_certificate_generated TINYINT NOT NULL');
    }
}
