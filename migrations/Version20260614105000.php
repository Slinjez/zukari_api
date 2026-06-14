<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260614105000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add Zukari glucose, insulin, food logs and import batch tables.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE glucose_logs (
            id INT AUTO_INCREMENT NOT NULL,
            user_id INT NOT NULL,
            client_uuid VARCHAR(64) DEFAULT NULL,
            value_mmol NUMERIC(5, 2) NOT NULL,
            raw_value NUMERIC(7, 2) NOT NULL,
            unit VARCHAR(12) DEFAULT 'mmol/L' NOT NULL,
            reading_type VARCHAR(40) DEFAULT 'random' NOT NULL,
            notes LONGTEXT DEFAULT NULL,
            source VARCHAR(40) DEFAULT 'manual' NOT NULL,
            extra_data JSON DEFAULT NULL,
            measured_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            INDEX IDX_6D725057A76ED395 (user_id),
            INDEX idx_glucose_user_measured_at (user_id, measured_at),
            INDEX idx_glucose_user_reading_type (user_id, reading_type),
            UNIQUE INDEX uniq_glucose_user_client_uuid (user_id, client_uuid),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");

        $this->addSql("CREATE TABLE insulin_logs (
            id INT AUTO_INCREMENT NOT NULL,
            user_id INT NOT NULL,
            client_uuid VARCHAR(64) DEFAULT NULL,
            insulin_name VARCHAR(80) DEFAULT NULL,
            insulin_type VARCHAR(40) DEFAULT 'rapid' NOT NULL,
            units NUMERIC(6, 2) NOT NULL,
            notes LONGTEXT DEFAULT NULL,
            source VARCHAR(40) DEFAULT 'manual' NOT NULL,
            extra_data JSON DEFAULT NULL,
            taken_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            INDEX IDX_E253483EA76ED395 (user_id),
            INDEX idx_insulin_user_taken_at (user_id, taken_at),
            INDEX idx_insulin_user_type (user_id, insulin_type),
            UNIQUE INDEX uniq_insulin_user_client_uuid (user_id, client_uuid),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");

        $this->addSql("CREATE TABLE food_logs (
            id INT AUTO_INCREMENT NOT NULL,
            user_id INT NOT NULL,
            client_uuid VARCHAR(64) DEFAULT NULL,
            meal_type VARCHAR(40) DEFAULT 'meal' NOT NULL,
            description LONGTEXT NOT NULL,
            carbs_grams NUMERIC(7, 2) DEFAULT NULL,
            calories INT DEFAULT NULL,
            photo_url VARCHAR(255) DEFAULT NULL,
            notes LONGTEXT DEFAULT NULL,
            source VARCHAR(40) DEFAULT 'manual' NOT NULL,
            extra_data JSON DEFAULT NULL,
            logged_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            updated_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            INDEX IDX_D29A3FBCA76ED395 (user_id),
            INDEX idx_food_user_logged_at (user_id, logged_at),
            INDEX idx_food_user_meal_type (user_id, meal_type),
            UNIQUE INDEX uniq_food_user_client_uuid (user_id, client_uuid),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");

        $this->addSql("CREATE TABLE import_batches (
            id INT AUTO_INCREMENT NOT NULL,
            user_id INT NOT NULL,
            import_type VARCHAR(40) DEFAULT 'combined' NOT NULL,
            source VARCHAR(40) DEFAULT 'mobile_sync' NOT NULL,
            status VARCHAR(20) DEFAULT 'pending' NOT NULL,
            total_records INT DEFAULT 0 NOT NULL,
            imported_records INT DEFAULT 0 NOT NULL,
            skipped_records INT DEFAULT 0 NOT NULL,
            failed_records INT DEFAULT 0 NOT NULL,
            error_summary LONGTEXT DEFAULT NULL,
            created_at DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            completed_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)',
            INDEX IDX_9C8F0DF3A76ED395 (user_id),
            INDEX idx_import_batch_user_created (user_id, created_at),
            INDEX idx_import_batch_status (status),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");

        $this->addSql('ALTER TABLE glucose_logs ADD CONSTRAINT FK_6D725057A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE insulin_logs ADD CONSTRAINT FK_E253483EA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE food_logs ADD CONSTRAINT FK_D29A3FBCA76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE import_batches ADD CONSTRAINT FK_9C8F0DF3A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE glucose_logs DROP FOREIGN KEY FK_6D725057A76ED395');
        $this->addSql('ALTER TABLE insulin_logs DROP FOREIGN KEY FK_E253483EA76ED395');
        $this->addSql('ALTER TABLE food_logs DROP FOREIGN KEY FK_D29A3FBCA76ED395');
        $this->addSql('ALTER TABLE import_batches DROP FOREIGN KEY FK_9C8F0DF3A76ED395');
        $this->addSql('DROP TABLE glucose_logs');
        $this->addSql('DROP TABLE insulin_logs');
        $this->addSql('DROP TABLE food_logs');
        $this->addSql('DROP TABLE import_batches');
    }
}
