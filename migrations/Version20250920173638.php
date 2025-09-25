<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250920173638 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE job_logs (id INT AUTO_INCREMENT NOT NULL, job_id INT NOT NULL, status VARCHAR(20) NOT NULL, started_at DATETIME NOT NULL, finished_at DATETIME DEFAULT NULL, exit_code INT DEFAULT NULL, output LONGTEXT DEFAULT NULL, error_output LONGTEXT DEFAULT NULL, executed_command LONGTEXT DEFAULT NULL, INDEX IDX_7743B01DBE04EA9 (job_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE jobs (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, command VARCHAR(500) NOT NULL, parameters LONGTEXT DEFAULT NULL, output_directory VARCHAR(255) DEFAULT NULL, file_pattern VARCHAR(255) DEFAULT NULL, max_execution_time INT DEFAULT NULL, is_active TINYINT(1) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE result_files (id INT AUTO_INCREMENT NOT NULL, job_id INT NOT NULL, filename VARCHAR(255) NOT NULL, file_path VARCHAR(500) NOT NULL, file_size INT DEFAULT NULL, metadata LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, INDEX IDX_97C117D5BE04EA9 (job_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE job_logs ADD CONSTRAINT FK_7743B01DBE04EA9 FOREIGN KEY (job_id) REFERENCES jobs (id)');
        $this->addSql('ALTER TABLE result_files ADD CONSTRAINT FK_97C117D5BE04EA9 FOREIGN KEY (job_id) REFERENCES jobs (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE job_logs DROP FOREIGN KEY FK_7743B01DBE04EA9');
        $this->addSql('ALTER TABLE result_files DROP FOREIGN KEY FK_97C117D5BE04EA9');
        $this->addSql('DROP TABLE job_logs');
        $this->addSql('DROP TABLE jobs');
        $this->addSql('DROP TABLE result_files');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
