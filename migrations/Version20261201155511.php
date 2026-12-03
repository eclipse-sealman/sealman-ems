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
 * Migration for issue #25 Minor update to v0.3.0 (Set system user as createdBy and updatedBy where they are not set)
 */
final class Version20261201155511 extends AbstractMigration
{
    /**
     * Tables with created_by_id column.
     */
    private const CREATED_BY_TABLES = [
        'audit_log',
        'audit_log_change',
        'certificate',
        'certificate_type',
        'config',
        'configuration',
        'device',
        'device_command',
        'device_endpoint_device',
        'device_mtls_authentication',
        'device_secret',
        'device_type_custom_data_mapping',
        'device_type_hardware',
        'device_type_secret',
        'firmware',
        'firmware_hardware_file',
        'import_file',
        'secret_log',
        'template',
        'template_version',
        'template_version_endpoint_device',
        'user',
        'user_device_type',
        'vpn_connection',
        'vpn_log',
    ];

    /**
     * Tables with updated_by_id column.
     */
    private const UPDATED_BY_TABLES = [
        'certificate',
        'certificate_type',
        'config',
        'configuration',
        'device',
        'device_command',
        'device_endpoint_device',
        'device_mtls_authentication',
        'device_secret',
        'device_type_custom_data_mapping',
        'device_type_hardware',
        'device_type_secret',
        'firmware',
        'firmware_hardware_file',
        'import_file',
        'secret_log',
        'template',
        'template_version',
        'template_version_endpoint_device',
        'user',
        'user_device_type',
        'vpn_connection',
        'vpn_log',
    ];

    public function up(Schema $schema): void
    {
        $systemUserId = $this->connection->fetchOne('SELECT id FROM user WHERE role_system = 1 ORDER BY id ASC LIMIT 1');

        // Fresh installation - system user is created later by fixtures, there is no data to update
        $this->skipIf(false === $systemUserId, 'System user not found. Nothing to update.');

        foreach (self::CREATED_BY_TABLES as $table) {
            $this->addSql(sprintf('UPDATE `%s` SET created_by_id = :systemUserId WHERE created_by_id IS NULL', $table), ['systemUserId' => $systemUserId]);
        }

        foreach (self::UPDATED_BY_TABLES as $table) {
            $this->addSql(sprintf('UPDATE `%s` SET updated_by_id = :systemUserId WHERE updated_by_id IS NULL', $table), ['systemUserId' => $systemUserId]);
        }
    }
}
