<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Allow races and aid stations without a cutoff time.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE checkpoints ALTER cutoff_offset_in_minutes DROP NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE checkpoints ALTER cutoff_offset_in_minutes SET NOT NULL');
    }
}
