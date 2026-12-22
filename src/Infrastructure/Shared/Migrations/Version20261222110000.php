<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add nutrition plan validation status.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE nutrition_plans ADD validated BOOLEAN NOT NULL DEFAULT FALSE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE nutrition_plans DROP validated');
    }
}
