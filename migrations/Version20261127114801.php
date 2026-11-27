<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261127114801 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE entry (id INT AUTO_INCREMENT NOT NULL, occurred_at DATETIME NOT NULL, created_at DATETIME NOT NULL, INDEX idx_entry_occurred_at (occurred_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE pain (id INT AUTO_INCREMENT NOT NULL, region VARCHAR(20) NOT NULL, intensity SMALLINT NOT NULL, entry_id INT NOT NULL, INDEX idx_pain_region (region), UNIQUE INDEX uniq_pain_entry_region (entry_id, region), INDEX IDX_1D5B4226BA364942 (entry_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE pain ADD CONSTRAINT FK_1D5B4226BA364942 FOREIGN KEY (entry_id) REFERENCES entry (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE pain DROP FOREIGN KEY FK_1D5B4226BA364942');
        $this->addSql('DROP TABLE entry');
        $this->addSql('DROP TABLE pain');
    }
}
