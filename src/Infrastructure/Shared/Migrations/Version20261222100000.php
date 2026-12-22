<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261222100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ensure one nutrition plan per runner race.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE UNIQUE INDEX uniq_nutrition_plan_runner_race ON nutrition_plans (runner_race_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_nutrition_plan_runner_race');
    }
}
