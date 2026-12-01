<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Written by hand: Doctrine cannot detect renames and would drop and re-create
 * the column (losing data). CHANGE/RENAME keep the existing values.
 */
final class Version20261201120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename entry.occurred_at to started_at and add optional ended_at';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE entry CHANGE occurred_at started_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE entry RENAME INDEX idx_entry_occurred_at TO idx_entry_started_at');
        $this->addSql('ALTER TABLE entry ADD ended_at DATETIME DEFAULT NULL AFTER started_at');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE entry DROP ended_at');
        $this->addSql('ALTER TABLE entry RENAME INDEX idx_entry_started_at TO idx_entry_occurred_at');
        $this->addSql('ALTER TABLE entry CHANGE started_at occurred_at DATETIME NOT NULL');
    }
}