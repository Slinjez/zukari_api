<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260614090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create Zukari users table for email/mobile/Google JWT authentication.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE users (
            id INT AUTO_INCREMENT NOT NULL,
            email VARCHAR(120) NOT NULL,
            phone VARCHAR(40) DEFAULT NULL,
            name VARCHAR(160) NOT NULL,
            roles JSON NOT NULL,
            password VARCHAR(255) DEFAULT NULL,
            diabetes_type VARCHAR(40) DEFAULT 'type_1' NOT NULL,
            provider VARCHAR(40) DEFAULT 'local' NOT NULL,
            google_id VARCHAR(120) DEFAULT NULL,
            is_email_verified TINYINT(1) DEFAULT 0 NOT NULL,
            created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            last_login_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)',
            UNIQUE INDEX UNIQ_USERS_EMAIL (email),
            UNIQUE INDEX UNIQ_USERS_PHONE (phone),
            UNIQUE INDEX UNIQ_USERS_GOOGLE_ID (google_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE users');
    }
}
