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
 * Migration for issue #25 Minor update to v0.3.0 (Add mTLS verify SCEP server ssl certificate flag)
 */
final class Version20261201135511 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE device_mtls_authentication ADD certificate_crl_url_verify_server_ssl_certificate TINYINT(1) NOT NULL');
    }
}
