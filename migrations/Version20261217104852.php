<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217104852 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Utilisateurs connectés par SSO Microsoft';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE app_security_user (id BINARY(16) NOT NULL, azure_id VARCHAR(64) NOT NULL, email VARCHAR(180) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, roles JSON NOT NULL, last_login_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_C8FF67247C7EC4E7 (azure_id), UNIQUE INDEX UNIQ_C8FF6724E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE app_security_user');
    }
}
